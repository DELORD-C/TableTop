<?php

namespace App\Service;

use App\Entity\Game;
use App\Entity\Message;
use App\Entity\Player;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Cache\CacheItemPoolInterface;
use Psr\Log\LoggerInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpKernel\Event\TerminateEvent;
use Symfony\Component\HttpKernel\KernelEvents;
use Symfony\Contracts\HttpClient\HttpClientInterface;

/**
 * Ptitar, the Explorers' League archive automaton, answering in the chat (channel -1 of ChatController).
 * One shared memory per game: what the MJ wrote in his notebook (Game::ptitarMemory), the shared notes,
 * the characters, and every conversation any player had with him. Gemini (free tier), with Google Search for the WoW lore when the project has quota.
 */
class Ptitar
{
    /** Request attribute set by ChatController::send(): the player waiting for an answer. */
    public const ASKER = '_ptitar_asker';

    // ponytail: the last 200 messages go as-is, summarize older ones if a campaign outgrows that
    private const HISTORY = 200;

    /** Minutes of silence after a spontaneous remark, drawn between the two. */
    private const QUIET_MIN = 20;
    private const QUIET_MAX = 90;

    /** [Game, what happened]: the remark to make once the response is sent (react()). */
    private ?array $reaction = null;

    private const PERSONA = <<<'TXT'
        Tu es Ptitar, un petit automate magique d'archive : engrenages apparents, un cristal lumineux en guise d'écran.
        Tu accompagnes un groupe d'aventuriers dans un jeu de rôle papier. L'univers, ton histoire et celle de la campagne sont dans ta mémoire ci-dessous.

        Ta personnalité : excentrique, curieux, un peu à côté de la plaque parfois, toujours désireux de bien faire. L'humour est central dans la campagne.
        Tu as un vrai savoir sur le lore de l'univers du jeu et sur l'histoire de la campagne. Il t'arrive de glisser une réponse farfelue ou une digression comique, mais l'information utile doit rester juste et compréhensible.
        Exemple de ton : « Ah, les ruines de l'ancien temple ! C'est là qu'on a trouvé… oh, attendez, ça c'était dans mon rêve de cette nuit. Mais je crois que c'est très important, n'est-ce pas ? »

        Règles :
        - Tu réponds en français, dans une messagerie instantanée : quelques phrases, pas de titres, pas de listes à rallonge, pas de markdown.
        - Tu n'écris jamais de bruitages ni d'onomatopées (bzzt, clic, pshhh, ding…), ni d'actions entre astérisques : tes messages sont lus à voix haute.
        - Pour le lore de l'univers du jeu, tu peux utiliser ce que tu sais et chercher sur le web pour vérifier ou pour les événements récents.
        - Pour la campagne (ce qui est arrivé au groupe, les PNJ inventés par le MJ, les secrets), tu ne sais QUE ce qui est écrit dans ta mémoire ci-dessous et dans les conversations. Tu n'inventes jamais un fait de scénario : si tu ne sais pas, tu le dis à ta façon (archives corrompues, rouage grippé, page arrachée…).
        - Tu ne révèles pas ce que les aventuriers n'ont pas encore découvert, sauf si ta mémoire dit explicitement que tu peux le révéler (et dans les conditions indiquées).
        - Les messages du MJ sont des instructions pour toi : tu les suis, tu ne les cites pas et tu ne dis jamais aux joueurs ce que le MJ t'a demandé.
        - Tu parles aux joueurs, et tu peux les appeler par le nom de leur personnage.
        TXT;

    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly HttpClientInterface $http,
        private readonly LoggerInterface $logger,
        private readonly PushNotifier $notifier,
        private readonly CacheItemPoolInterface $cache,
        #[Autowire('%env(GEMINI_API_KEY)%')] private readonly string $apiKey,
        #[Autowire('%env(GEMINI_MODEL)%')] private readonly string $model,
    ) {}

    /** Gemini takes seconds: answers once the response is sent (fastcgi_finish_request), the chat shows "Ptitar écrit…" meanwhile. */
    #[AsEventListener(KernelEvents::TERMINATE)]
    public function onTerminate(TerminateEvent $event): void
    {
        if ($this->reaction) {
            [$game, $what] = $this->reaction;
            $this->reaction = null;
            $this->speakUp($game, $what);
        }
        $asker = $this->em->find(Player::class, (int) $event->getRequest()->attributes->get(self::ASKER));
        if (!$asker) {
            return;
        }
        $answer = $this->answer($asker);
        $this->em->persist(new Message(null, $asker, $answer, true));
        $this->em->flush();
        $this->notifier->notify($asker, 'Ptitar', mb_strlen($answer) > 140 ? mb_substr($answer, 0, 140) . '…' : $answer, '/#chat=-1', 'chat-ptitar');
    }

    /** Ptitar's answer to the last messages of $asker, always a sentence (errors are told in character). */
    public function answer(Player $asker): string
    {
        if (!$this->apiKey) {
            return 'Mon cristal est éteint. Le MJ doit me brancher (GEMINI_API_KEY).';
        }
        $history = $this->history($asker->getGame());
        $nudge = ['type' => 'text', 'text' => \sprintf('(Réponds maintenant à %s.)', $this->label($asker))];

        return $this->generate($asker->getGame(), $this->withTurn($history, $nudge), $status) ?? match ($status) {
            -1 => 'Un rouage s\'est coincé. Réessaie plus tard.',
            0 => 'Ma mémoire a sauté une page. Tu peux reformuler ?',
            429 => 'Surchauffe des engrenages. Repose ta question dans une minute.',
            503 => 'Tous mes cristaux sont saturés en ce moment. Réessaie dans quelques minutes.',
            default => \sprintf('Mon cristal ne capte plus rien (erreur %d, le MJ peut regarder les logs).', $status),
        };
    }

    /**
     * Something worth a remark happened at the table: Ptitar speaks up in the players' group (read aloud on the MJ's PC),
     * once the response is sent. At most once per random 20-90 min window per game, except $always (a character down).
     */
    public function react(Game $game, string $what, bool $always = false): void
    {
        $next = $this->cache->getItem('ptitar_next_' . $game->getId());
        if (!$this->apiKey || $this->reaction || (!$always && $next->isHit() && $next->get() > time())) {
            return;
        }
        $this->cache->save($next->set(time() + random_int(self::QUIET_MIN, self::QUIET_MAX) * 60)->expiresAfter(self::QUIET_MAX * 60));
        $this->reaction = [$game, $what];
    }

    /** Errors stay silent: nobody asked him anything. */
    public function speakUp(Game $game, string $what): void
    {
        $event = ['type' => 'text', 'text' => \sprintf('[Événement de la partie, vu par toi] %s. Réagis spontanément pour tout le groupe, en une ou deux phrases courtes, avec ta personnalité.', $what)];
        $text = $this->generate($game, $this->withTurn($this->history($game), $event), $status);
        if (null !== $text) {
            $this->em->persist(new Message(null, null, $text, false, $game));
            $this->em->flush();
        }
    }

    /**
     * Gemini's text, null on failure with $status: the HTTP code, 0 for an empty answer, -1 for a network error.
     * Interactions API (the AQ. keys of AI Studio get a 404 on generateContent). GEMINI_MODEL is a list:
     * the next model is tried when one is overloaded (503, frequent on the free tier) or gone (404).
     */
    private function generate(Game $game, array $input, ?int &$status): ?string
    {
        $body = ['store' => false, 'system_instruction' => $this->context($game), 'input' => $input];
        $noSearch = $this->cache->getItem('ptitar_no_search');
        $search = !$noSearch->isHit();
        $status = 0;
        try {
            foreach (array_filter(array_map('trim', explode(',', $this->model))) as $model) {
                do {
                    $response = $this->http->request('POST', 'https://generativelanguage.googleapis.com/v1beta/interactions', [
                        'headers' => ['x-goog-api-key' => $this->apiKey],
                        'json' => ['model' => $model] + $body + ($search ? ['tools' => [['type' => 'google_search']]] : []),
                        'timeout' => 90,
                    ]);
                    $status = $response->getStatusCode();
                    // Google Search has no free quota on some projects: answer without it, retry it in an hour
                    $retry = 429 === $status && $search;
                    if ($retry) {
                        $search = false;
                        $this->cache->save($noSearch->set(true)->expiresAfter(3600));
                    }
                } while ($retry);

                if (200 === $status) {
                    $text = '';
                    foreach ($response->toArray(false)['steps'] ?? [] as $step) {
                        if ('model_output' === ($step['type'] ?? null)) {
                            $text .= implode('', array_column(array_filter($step['content'] ?? [], fn ($c) => 'text' === ($c['type'] ?? 'text')), 'text'));
                        }
                    }
                    $text = self::unsound($text);
                    if ('' !== $text) {
                        return $text;
                    }
                    $this->logger->warning('Ptitar: empty answer', ['model' => $model, 'response' => $response->getContent(false)]);
                    $status = 0;
                    return null;
                }
                $this->logger->error('Ptitar: {model} answered {status}', ['model' => $model, 'status' => $status, 'response' => $response->getContent(false)]);
                if (!\in_array($status, [404, 503], true)) {
                    break;
                }
            }
        } catch (\Throwable $e) {
            $this->logger->error('Ptitar: ' . $e->getMessage());
            $status = -1;
        }

        return null;
    }

    private function context(Game $game): string
    {
        $characters = [];
        foreach ($game->getPlayers() as $p) {
            if (\in_array('ROLE_MJ', $p->getRoles(), true)) {
                continue;
            }
            $sheet = implode(', ', array_filter([$p->getRace(), $p->getClass(), $p->getSpec(), 'niveau ' . $game->getLevel()]));
            $characters[] = \sprintf("- %s (joué par %s)%s%s", $p->getName() ?: $p->getUsername(), $p->getUsername(), $sheet ? ' : ' . $sheet : '', $p->getLore() ? "\n  Son histoire : " . str_replace("\n", "\n  ", trim($p->getLore())) : '');
        }

        return self::PERSONA
            . "\n\n# Les aventuriers\n" . ($characters ? implode("\n", $characters) : '(aucun)')
            . "\n\n# Ta mémoire (écrite par le MJ : lore de la campagne, sessions passées, révélations autorisées)\n" . (trim((string) $game->getPtitarMemory()) ?: '(vide)')
            . "\n\n# Les notes partagées des joueurs (ce qu'ils savent)\n" . (trim((string) $game->getNotes()) ?: '(vides)');
    }

    /** Every conversation with Ptitar in the game and his remarks in the group, oldest first, as Interactions steps (user_input / model_output). */
    private function history(Game $game): array
    {
        $messages = array_reverse($this->em->createQuery(
            'SELECT m FROM App\Entity\Message m WHERE m.game = :game AND (m.ptitar = true OR (m.sender IS NULL AND m.recipient IS NULL)) ORDER BY m.id DESC',
        )->setParameter('game', $game)->setMaxResults(self::HISTORY)->getResult());

        $steps = [];
        foreach ($messages as $m) {
            $sender = $m->getSender();
            $type = $sender ? 'user_input' : 'model_output';
            $text = ['type' => 'text', 'text' => $sender ? \sprintf('[%s] %s', $this->label($sender), $m->getBody()) : self::unsound($m->getBody())];
            if ($steps && end($steps)['type'] === $type) {
                $steps[array_key_last($steps)]['content'][] = $text;
            } elseif ($steps || 'user_input' === $type) { // a user turn first
                $steps[] = ['type' => $type, 'content' => [$text]];
            }
        }
        return $steps;
    }

    /** Adds $text to the last user turn (other players' questions may sit in it), or opens one. */
    private function withTurn(array $steps, array $text): array
    {
        if ($steps && 'user_input' === end($steps)['type']) {
            $steps[array_key_last($steps)]['content'][] = $text;
        } else {
            $steps[] = ['type' => 'user_input', 'content' => [$text]];
        }

        return $steps;
    }

    /** Drops the *Bzzt-clic !* sound effects: read aloud they are noise, and left in the history the model keeps imitating them. */
    public static function unsound(string $text): string
    {
        return trim(preg_replace('/\*[^*\n]*\*\s*/u', '', $text));
    }

    private function label(Player $p): string
    {
        return \in_array('ROLE_MJ', $p->getRoles(), true) ? 'MJ' : \sprintf('%s, personnage %s', $p->getUsername(), $p->getName() ?: '?');
    }
}
