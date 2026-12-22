<?php

namespace App\Controller;

use App\Entity\Game;
use App\Entity\Player;
use App\Entity\PNJ;
use App\Repository\MusicRepository;
use App\Security\GameVoter;
use App\Entity\ChangeRequest;
use App\Service\ChangeRequests;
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

    /** Polled by assets/js/live.js: a different number means something changed in the game. */
    #[Route('/version', methods: ['GET'])]
    public function version(EntityManagerInterface $em): JsonResponse
    {
        // presence for the MJ dashboard; raw SQL so it doesn't bump the game version
        $em->getConnection()->executeStatement(
            'UPDATE player SET last_seen_at = NOW() WHERE id = ? AND (last_seen_at IS NULL OR last_seen_at < NOW() - INTERVAL 20 SECOND)',
            [$this->getUser()->getId()],
        );
        return $this->json($this->game()->getVersion());
    }

    #[Route('/player/{player}', methods: ['GET'])]
    #[IsGranted(GameVoter::VIEW, 'player')]
    public function getPlayer(Player $player): JsonResponse
    {
        return $this->json($player);
    }

    /** Bonus / malus of a test stat: "stat" (Player::TEST_STATS) and "value" or "delta". A player's change waits for the MJ. */
    #[Route('/player/{player}/mod', methods: ['POST'])]
    #[IsGranted(GameVoter::EDIT, 'player')]
    public function updateMod(Player $player, Request $request, EntityManagerInterface $em, ChangeRequests $changes): JsonResponse
    {
        $stat = $request->getPayload()->getString('stat');
        if (!isset(Player::TEST_STATS[$stat])) {
            throw new BadRequestHttpException('Unknown stat');
        }
        $field = $stat . 'Mod';
        $payload = $request->getPayload();
        $value = $payload->has('value') ? $payload->getInt('value') : $changes->expected($player, $field) + $payload->getInt('delta');
        $changes->change($player, $field, max(-100, min(100, $value)));
        $em->flush();
        return $this->json($this->isGranted('ROLE_MJ') ? true : sprintf('Demande envoyée au MJ : %s %+d', ChangeRequest::FIELDS[$field], $value));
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

    #[Route('/playlists', methods: ['GET'])]
    #[IsGranted('ROLE_MJ')]
    public function playlists(MusicRepository $rep): JsonResponse
    {
        $lists = [];
        foreach (['chill' => 0, 'suspense' => 1, 'combat' => 2] as $name => $list) {
            $lists[$name] = $rep->findBy(['list' => $list]);
            shuffle($lists[$name]);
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
