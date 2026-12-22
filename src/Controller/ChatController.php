<?php

namespace App\Controller;

use App\Entity\Message;
use App\Entity\Player;
use App\Service\PushNotifier;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Cache\CacheItemPoolInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsCsrfTokenValid;
use Symfony\Component\Security\Http\Attribute\IsGranted;

/**
 * Chat (assets/js/chat.js). A conversation ("channel") is seen from the reader's side:
 * 0 = the players' group (never the MJ), otherwise the other player's id.
 * Polled on its own every few seconds instead of through game.version, so a message never refreshes the pages.
 */
#[Route('/api/chat')]
#[IsGranted('IS_AUTHENTICATED_REMEMBERED')]
#[IsCsrfTokenValid('api', tokenKey: 'X-CSRF-Token', methods: ['POST'], tokenSource: IsCsrfTokenValid::SOURCE_HEADER)]
class ChatController extends AbstractController
{
    private const MAX_LENGTH = 2000;
    private const TYPING_TTL = 5;

    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly CacheItemPoolInterface $cache,
    ) {}

    /** Messages after ?after=, read markers, who is typing to me and who is online. */
    #[Route('', methods: ['GET'])]
    public function poll(Request $request): JsonResponse
    {
        $me = $this->me();
        $db = $this->em->getConnection();
        $gameId = $me->getGame()->getId();
        $player = (int) !$this->isMj($me);

        // ponytail: the first load only gets the last 300 messages, add paging if a game ever needs older ones
        $rows = $db->fetchAllAssociative(
            'SELECT id, sender_id, recipient_id, body, created_at FROM message
             WHERE game_id = ? AND id > ? AND (sender_id = ? OR recipient_id = ? OR (recipient_id IS NULL AND ? = 1))
             ORDER BY id DESC LIMIT 300',
            [$gameId, $request->query->getInt('after'), $me->getId(), $me->getId(), $player],
        );
        $messages = array_map(fn (array $r) => [
            'id' => (int) $r['id'],
            'from' => (int) $r['sender_id'],
            'to' => (int) $r['recipient_id'],
            'body' => $r['body'],
            'at' => (new \DateTimeImmutable($r['created_at']))->format(\DATE_ATOM),
        ], array_reverse($rows));

        // mine (unread badges), the others' on our DM ("Vu") and on the group ("Vu par")
        $reads = array_map(fn (array $r) => array_map('intval', array_values($r)), $db->fetchAllAssociative(
            'SELECT r.player_id, r.channel, r.last_read FROM chat_read r JOIN player p ON p.id = r.player_id
             WHERE p.game_id = ? AND (r.player_id = ? OR r.channel = ? OR (r.channel = 0 AND ? = 1))',
            [$gameId, $me->getId(), $me->getId(), $player],
        ));

        $typing = [];
        foreach ($this->typing($gameId)->get() ?? [] as $sender => [$channel, $until]) {
            if ($until > time() && $sender !== $me->getId() && ($channel === $me->getId() || (0 === $channel && $player))) {
                $typing[] = ['from' => $sender, 'channel' => $channel ? $sender : 0];
            }
        }

        $online = array_map('intval', $db->fetchFirstColumn(
            'SELECT id FROM player WHERE game_id = ? AND last_seen_at > NOW() - INTERVAL 60 SECOND',
            [$gameId],
        ));

        return $this->json(['messages' => $messages, 'reads' => $reads, 'typing' => $typing, 'online' => $online]);
    }

    #[Route('/send', methods: ['POST'])]
    public function send(Request $request, PushNotifier $notifier): JsonResponse
    {
        $me = $this->me();
        $recipient = $this->recipient($me, $request->getPayload()->getInt('channel'));
        $body = mb_substr(trim($request->getPayload()->getString('body')), 0, self::MAX_LENGTH);
        if ('' === $body) {
            throw new BadRequestHttpException('Empty message');
        }

        $message = new Message($me, $recipient, $body);
        $this->em->persist($message);
        $this->em->flush();
        $this->markRead($me, $recipient?->getId() ?? 0, $message->getId());
        $this->setTyping($me, null);

        // ponytail: pushes inline like the rest of the app, move to Messenger if a group gets slow to send
        $preview = mb_strlen($body) > 140 ? mb_substr($body, 0, 140) . '…' : $body;
        $targets = $recipient ? [$recipient] : $me->getGame()->getPlayers()->filter(fn (Player $p) => $p !== $me && !$this->isMj($p));
        foreach ($targets as $target) {
            $channel = $recipient ? $me->getId() : 0;
            $notifier->notify($target, $this->name($me) . ($recipient ? '' : ' · Groupe'), $preview, '/#chat=' . $channel, 'chat-' . $channel);
        }

        return $this->json(['id' => $message->getId(), 'at' => $message->getCreatedAt()->format(\DATE_ATOM)]);
    }

    #[Route('/read', methods: ['POST'])]
    public function read(Request $request): JsonResponse
    {
        $me = $this->me();
        $channel = $request->getPayload()->getInt('channel');
        $this->recipient($me, $channel);
        $this->markRead($me, $channel, $request->getPayload()->getInt('id'));

        return $this->json(true);
    }

    #[Route('/typing', methods: ['POST'])]
    public function typingNow(Request $request): JsonResponse
    {
        $me = $this->me();
        $channel = $request->getPayload()->getInt('channel');
        $this->recipient($me, $channel);
        $this->setTyping($me, $channel);

        return $this->json(true);
    }

    /** The player a channel writes to (null = group), checked against the sender's game. */
    private function recipient(Player $me, int $channel): ?Player
    {
        if (0 === $channel) {
            if ($this->isMj($me)) {
                throw $this->createAccessDeniedException('The MJ is not in the players\' group');
            }
            return null;
        }
        $player = $this->em->find(Player::class, $channel);
        if (!$player || $player === $me || $player->getGame() !== $me->getGame()) {
            throw $this->createNotFoundException();
        }
        return $player;
    }

    private function markRead(Player $me, int $channel, int $id): void
    {
        $this->em->getConnection()->executeStatement(
            'INSERT INTO chat_read (player_id, channel, last_read) VALUES (?, ?, ?)
             ON DUPLICATE KEY UPDATE last_read = GREATEST(last_read, VALUES(last_read))',
            [$me->getId(), $channel, $id],
        );
    }

    /** ponytail: one cache entry per game rewritten on each keystroke burst, last write wins; fine for a table of players */
    private function setTyping(Player $me, ?int $channel): void
    {
        $item = $this->typing($me->getGame()->getId());
        $typing = array_filter($item->get() ?? [], fn (array $t) => $t[1] > time());
        if (null === $channel) {
            unset($typing[$me->getId()]);
        } else {
            $typing[$me->getId()] = [$channel, time() + self::TYPING_TTL];
        }
        $this->cache->save($item->set($typing)->expiresAfter(self::TYPING_TTL * 2));
    }

    private function typing(int $gameId): \Psr\Cache\CacheItemInterface
    {
        return $this->cache->getItem('chat_typing_' . $gameId);
    }

    private function me(): Player
    {
        return $this->getUser();
    }

    private function isMj(Player $player): bool
    {
        return \in_array('ROLE_MJ', $player->getRoles(), true);
    }

    private function name(Player $player): string
    {
        return $this->isMj($player) ? 'MJ' : ($player->getName() ?: $player->getUsername());
    }
}
