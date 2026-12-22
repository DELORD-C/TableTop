<?php

namespace App\Controller;

use App\Entity\Game;
use App\Entity\Pin;
use App\Entity\Player;
use App\Entity\PNJ;
use App\Form\PinType;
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

    /** Polled by assets/js/live.js: a different number means something changed in the game. */
    #[Route('/version', methods: ['GET'])]
    public function version(): JsonResponse
    {
        return $this->json($this->game()->getVersion());
    }

    #[Route('/game', methods: ['GET'])]
    public function getGame(): JsonResponse
    {
        return $this->json(['notes' => $this->game()->getNotes()]);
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

    #[Route('/pin/new', methods: ['POST'])]
    public function newPin(EntityManagerInterface $em): JsonResponse
    {
        $pin = new Pin();
        $pin->setGame($this->game());
        $em->persist($pin);
        $em->flush();
        return $this->json($pin);
    }

    #[Route('/pin/update/{pin}', methods: ['POST'])]
    #[IsGranted(GameVoter::EDIT, 'pin')]
    public function updatePin(Pin $pin, Request $request, EntityManagerInterface $em): JsonResponse
    {
        $form = $this->createForm(PinType::class, $pin);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $em->flush();
            return $this->json(true);
        }

        return $this->json(false);
    }

    #[Route('/pin/updatePosition/{pin}/{x}/{y}', methods: ['POST'])]
    #[IsGranted(GameVoter::EDIT, 'pin')]
    public function updatePinPosition(Pin $pin, float $x, float $y, EntityManagerInterface $em): JsonResponse
    {
        $pin->setX($x);
        $pin->setY($y);
        $em->flush();
        return $this->json(true);
    }

    #[Route('/pin/delete/{pin}', methods: ['POST'])]
    #[IsGranted(GameVoter::EDIT, 'pin')]
    public function deletePin(Pin $pin, EntityManagerInterface $em): JsonResponse
    {
        $em->remove($pin);
        $em->flush();
        return $this->json(true);
    }

    #[Route('/pin/{pin}', methods: ['GET'])]
    #[IsGranted(GameVoter::VIEW, 'pin')]
    public function pin(Pin $pin): JsonResponse
    {
        return $this->json($pin);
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
