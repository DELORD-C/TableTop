<?php

namespace App\Controller;

use App\Entity\Game;
use App\Entity\Player;
use App\Entity\PNJ;
use App\Entity\Music;
use App\Repository\MusicRepository;
use App\Security\GameVoter;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsCsrfTokenValid;
use Symfony\Component\Security\Http\Attribute\IsGranted;

/**
 * Reads are GET, every mutation is POST with the X-CSRF-Token header (see assets/js/api.js).
 * Objects are checked against the user's game by GameVoter.
 */
#[Route('/api')]
#[IsGranted('IS_AUTHENTICATED_REMEMBERED')]
#[IsCsrfTokenValid('api', tokenKey: 'X-CSRF-Token', methods: ['POST'], tokenSource: IsCsrfTokenValid::SOURCE_HEADER)]
class ApiController extends AbstractController
{
    private const STATS = ['PV', 'PC', 'PM'];

    /** Polled by assets/js/live.js: a different version means something changed in the game. */
    #[Route('/version', methods: ['GET'])]
    public function version(EntityManagerInterface $em): JsonResponse
    {
        // presence for the MJ dashboard; raw SQL so it doesn't bump the game version.
        // PHP time, not NOW(): the DB runs in UTC and PHP in Europe/Paris, Player::isOnline() reads it back in PHP
        $em->getConnection()->executeStatement(
            'UPDATE player SET last_seen_at = ? WHERE id = ? AND (last_seen_at IS NULL OR last_seen_at < ?)',
            [date('Y-m-d H:i:s'), $this->getUser()->getId(), date('Y-m-d H:i:s', time() - 20)],
        );
        // level / rests: a higher one than seen before plays the level up / rest animation (assets/js/levelup.js)
        return $this->json(['version' => $this->game()->getVersion(), 'level' => $this->game()->getLevel(), 'rests' => $this->game()->getRests()]);
    }

    #[Route('/player/{player}', methods: ['GET'])]
    #[IsGranted(GameVoter::VIEW, 'player')]
    public function getPlayer(Player $player): JsonResponse
    {
        return $this->json($player);
    }

    #[Route('/pnj/{pnj}', methods: ['GET'])]
    #[IsGranted('ROLE_MJ')]
    #[IsGranted(GameVoter::VIEW, 'pnj')]
    public function getPNJ(PNJ $pnj): JsonResponse
    {
        return $this->json($pnj);
    }

    #[Route('/stat/{type}/{id}/{stat}/{delta}', requirements: ['type' => 'player|pnj', 'delta' => '-?\d+'], methods: ['POST'])]
    public function updateStat(string $type, int $id, string $stat, int $delta, EntityManagerInterface $em): JsonResponse
    {
        if (!\in_array($stat, self::STATS, true) || ('pnj' === $type && 'PV' !== $stat)) {
            throw $this->createNotFoundException();
        }
        $entity = $em->find('pnj' === $type ? PNJ::class : Player::class, $id) ?? throw $this->createNotFoundException();
        $this->denyAccessUnlessGranted(GameVoter::EDIT, $entity);

        $max = $entity->{'get' . $stat . 'M'}() ?? 0;
        $value = max(0, min($max, ($entity->{'get' . $stat}() ?? 0) + $delta));
        $entity->{'set' . $stat}($value);
        $em->flush();

        return $this->json($value);
    }

    /** "use": the player (or the MJ) spends the point de destin, the page plays the animation (assets/js/levelup.js). "give": the MJ gives it back. */
    #[Route('/player/{player}/destiny/{action}', requirements: ['action' => 'use|give'], methods: ['POST'])]
    #[IsGranted(GameVoter::EDIT, 'player')]
    public function destiny(Player $player, string $action, EntityManagerInterface $em): JsonResponse
    {
        if ('give' === $action) {
            $this->denyAccessUnlessGranted('ROLE_MJ');
        } elseif (!$player->hasDestiny()) {
            throw new BadRequestHttpException('Point de destin déjà utilisé');
        }
        $player->setPD('give' === $action ? 1 : 0);
        $em->flush();

        return $this->json($player->getPD());
    }

    #[Route('/playlists', methods: ['GET'])]
    #[IsGranted('ROLE_MJ')]
    public function playlists(MusicRepository $rep): JsonResponse
    {
        $musics = $rep->findAll();
        $lists = [];
        foreach (array_keys(Music::STYLES) as $style) {
            $lists[$style] = array_values(array_filter($musics, fn (Music $m) => $m->hasStyle($style)));
            Music::SPECIAL === $style
                ? usort($lists[$style], fn (Music $a, Music $b) => strnatcasecmp($a->getName(), $b->getName()))
                : shuffle($lists[$style]);
        }
        return $this->json($lists);
    }

    private function game(): Game
    {
        return $this->getUser()->getGame();
    }

    private function text(Request $request, string $key): string
    {
        $value = trim($request->getPayload()->getString($key));
        if ('' === $value) {
            throw new BadRequestHttpException('Empty ' . $key);
        }
        return mb_substr($value, 0, 255);
    }
}
