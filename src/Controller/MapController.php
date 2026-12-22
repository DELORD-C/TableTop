<?php

namespace App\Controller;

use App\Entity\Game;
use App\Entity\Map;
use App\Entity\MapToken;
use App\Entity\Pin;
use App\Entity\Player;
use App\Entity\PNJ;
use App\Form\MapType;
use App\Security\GameVoter;
use App\Service\FileUploader;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsCsrfTokenValid;
use Symfony\Component\Security\Http\Attribute\IsGranted;

/**
 * Maps of a game (templates/map.html.twig, assets/js/map.js). Players only see the active map,
 * without hidden pins and tokens. Pins: anyone at the table. Tokens: the MJ, or a player for their own.
 */
#[IsGranted('IS_AUTHENTICATED_REMEMBERED')]
class MapController extends AbstractController
{
    public function __construct(private readonly EntityManagerInterface $em) {}

    #[Route('/map', name: 'app_game_map', methods: ['GET'])]
    public function show(Request $request): Response
    {
        $game = $this->game();
        $mj = $this->isGranted('ROLE_MJ');
        $map = $game->getActiveMap();
        if ($mj && $request->query->has('map')) {
            $map = $game->getMaps()->findFirst(fn ($k, Map $m) => $m->getId() === $request->query->getInt('map')) ?? $map;
        }

        $placed = [];
        foreach ($map?->getTokens() ?? [] as $token) {
            if ($token->getPlayer()) {
                $placed[$token->getPlayer()->getId()] = true;
            }
        }

        return $this->render('map.html.twig', [
            'map' => $map,
            'pins' => $map ? $map->getPins()->filter(fn (Pin $p) => $mj || !$p->isHidden()) : [],
            'tokens' => $map ? $map->getTokens()->filter(fn (MapToken $t) => $mj || !$t->isHidden()) : [],
            'unplaced' => $game->getPlayers()->filter(fn (Player $p) => !isset($placed[$p->getId()]) && !\in_array('ROLE_MJ', $p->getRoles(), true)),
            'pnjs' => $mj ? $this->em->getRepository(PNJ::class)->findBy(['game' => $game], ['name' => \SortDirection::Ascending]) : [],
            'upload' => $mj ? $this->createForm(MapType::class, null, ['action' => $this->generateUrl('app_map_upload')]) : null,
        ]);
    }

    #[Route('/mj/map/upload', name: 'app_map_upload', methods: ['POST'])]
    public function upload(Request $request, FileUploader $uploader): Response
    {
        $form = $this->createForm(MapType::class);
        $form->handleRequest($request);
        if (!$form->isSubmitted() || !$form->isValid()) {
            $this->addFlash('danger', 'Image invalide : ' . $form->getErrors(true));
            return $this->redirectToRoute('app_game_map');
        }

        $game = $this->game();
        $map = new Map($game, trim((string) $form->get('name')->getData()) ?: 'Carte ' . ($game->getMaps()->count() + 1), $uploader->upload($form->get('map')->getData()));
        $this->em->persist($map);
        $game->getActiveMap() ?? $game->setActiveMap($map);
        $this->em->flush();

        return $this->redirectToRoute('app_game_map', ['map' => $map->getId()]);
    }

    #[IsCsrfTokenValid('api', tokenKey: 'X-CSRF-Token', methods: ['POST'], tokenSource: IsCsrfTokenValid::SOURCE_HEADER)]
    #[Route('/api/map/{map}/activate', methods: ['POST'])]
    #[IsGranted('ROLE_MJ')]
    #[IsGranted(GameVoter::EDIT, 'map')]
    public function activate(Map $map): JsonResponse
    {
        $this->game()->setActiveMap($map);
        return $this->done();
    }

    #[IsCsrfTokenValid('api', tokenKey: 'X-CSRF-Token', methods: ['POST'], tokenSource: IsCsrfTokenValid::SOURCE_HEADER)]
    #[Route('/api/map/{map}/rename', methods: ['POST'])]
    #[IsGranted('ROLE_MJ')]
    #[IsGranted(GameVoter::EDIT, 'map')]
    public function rename(Map $map, Request $request): JsonResponse
    {
        $map->setName(mb_substr(trim($request->getPayload()->getString('name')), 0, 100) ?: $map->getName());
        return $this->done();
    }

    #[IsCsrfTokenValid('api', tokenKey: 'X-CSRF-Token', methods: ['POST'], tokenSource: IsCsrfTokenValid::SOURCE_HEADER)]
    #[Route('/api/map/{map}/delete', methods: ['POST'])]
    #[IsGranted('ROLE_MJ')]
    #[IsGranted(GameVoter::EDIT, 'map')]
    public function delete(Map $map, FileUploader $uploader): JsonResponse
    {
        $uploader->remove($map->getImage());
        $this->em->remove($map);
        return $this->done();
    }

    #[IsCsrfTokenValid('api', tokenKey: 'X-CSRF-Token', methods: ['POST'], tokenSource: IsCsrfTokenValid::SOURCE_HEADER)]
    #[Route('/api/map/{map}/pin', methods: ['POST'])]
    #[IsGranted(GameVoter::VIEW, 'map')]
    public function addPin(Map $map, Request $request): JsonResponse
    {
        $this->denyUnlessVisible($map);
        $pin = (new Pin())->setMap($map);
        $this->place($pin, $request);
        $this->em->persist($pin);
        return $this->done();
    }

    #[IsCsrfTokenValid('api', tokenKey: 'X-CSRF-Token', methods: ['POST'], tokenSource: IsCsrfTokenValid::SOURCE_HEADER)]
    #[Route('/api/pin/{pin}/update', methods: ['POST'])]
    #[IsGranted(GameVoter::EDIT, 'pin')]
    public function updatePin(Pin $pin, Request $request): JsonResponse
    {
        $payload = $request->getPayload();
        if ($payload->has('name')) {
            $pin->setName(mb_substr(trim($payload->getString('name')), 0, 255) ?: null);
        }
        if ($payload->has('note')) {
            $pin->setNote(mb_substr(trim($payload->getString('note')), 0, 1000) ?: null);
        }
        if ($payload->has('color')) {
            $pin->setColor(preg_match('/^#[0-9a-f]{6}$/i', $payload->getString('color')) ? $payload->getString('color') : null);
        }
        if ($this->isGranted('ROLE_MJ')) {
            $pin->setHidden($payload->getBoolean('hidden'));
        }
        return $this->done();
    }

    #[IsCsrfTokenValid('api', tokenKey: 'X-CSRF-Token', methods: ['POST'], tokenSource: IsCsrfTokenValid::SOURCE_HEADER)]
    #[Route('/api/pin/{pin}/move', methods: ['POST'])]
    #[IsGranted(GameVoter::EDIT, 'pin')]
    public function movePin(Pin $pin, Request $request): JsonResponse
    {
        $this->place($pin, $request);
        return $this->done();
    }

    #[IsCsrfTokenValid('api', tokenKey: 'X-CSRF-Token', methods: ['POST'], tokenSource: IsCsrfTokenValid::SOURCE_HEADER)]
    #[Route('/api/pin/{pin}/delete', methods: ['POST'])]
    #[IsGranted(GameVoter::EDIT, 'pin')]
    public function deletePin(Pin $pin): JsonResponse
    {
        $this->em->remove($pin);
        return $this->done();
    }

    /** "player": id (a player may only place themself) or "pnj": id (MJ, placed hidden) */
    #[IsCsrfTokenValid('api', tokenKey: 'X-CSRF-Token', methods: ['POST'], tokenSource: IsCsrfTokenValid::SOURCE_HEADER)]
    #[Route('/api/map/{map}/token', methods: ['POST'])]
    #[IsGranted(GameVoter::VIEW, 'map')]
    public function addToken(Map $map, Request $request): JsonResponse
    {
        $this->denyUnlessVisible($map);
        $payload = $request->getPayload();
        $mj = $this->isGranted('ROLE_MJ');

        if ($payload->has('pnj') && $mj) {
            $pnj = $this->em->find(PNJ::class, $payload->getInt('pnj'));
            $this->denyAccessUnlessGranted(GameVoter::VIEW, $pnj);
            $number = $map->getTokens()->filter(fn (MapToken $t) => $t->getPnj() === $pnj)->count() + 1;
            $token = MapToken::forPnj($map, $pnj, $pnj->getName() . ' ' . $number);
        } else {
            $player = $this->em->find(Player::class, $payload->getInt('player'));
            if (!$player || $player->getGame() !== $this->game() || (!$mj && $player !== $this->getUser())) {
                throw $this->createAccessDeniedException();
            }
            if ($map->getTokens()->exists(fn ($k, MapToken $t) => $t->getPlayer() === $player)) {
                return $this->done(false);
            }
            $token = MapToken::forPlayer($map, $player);
        }

        $token->moveTo($payload->has('x') ? (float) $payload->get('x') : 50, $payload->has('y') ? (float) $payload->get('y') : 50);
        $this->em->persist($token);
        return $this->done();
    }

    #[IsCsrfTokenValid('api', tokenKey: 'X-CSRF-Token', methods: ['POST'], tokenSource: IsCsrfTokenValid::SOURCE_HEADER)]
    #[Route('/api/map-token/{token}/move', methods: ['POST'])]
    #[IsGranted(GameVoter::VIEW, 'token')]
    public function moveToken(MapToken $token, Request $request): JsonResponse
    {
        if (!$this->isGranted('ROLE_MJ') && $token->getPlayer() !== $this->getUser()) {
            throw $this->createAccessDeniedException();
        }
        $token->moveTo((float) $request->getPayload()->get('x'), (float) $request->getPayload()->get('y'));
        return $this->done();
    }

    #[IsCsrfTokenValid('api', tokenKey: 'X-CSRF-Token', methods: ['POST'], tokenSource: IsCsrfTokenValid::SOURCE_HEADER)]
    #[Route('/api/map-token/{token}/hidden', methods: ['POST'])]
    #[IsGranted('ROLE_MJ')]
    #[IsGranted(GameVoter::EDIT, 'token')]
    public function toggleToken(MapToken $token): JsonResponse
    {
        $token->setHidden(!$token->isHidden());
        return $this->done();
    }

    #[IsCsrfTokenValid('api', tokenKey: 'X-CSRF-Token', methods: ['POST'], tokenSource: IsCsrfTokenValid::SOURCE_HEADER)]
    #[Route('/api/map-token/{token}/delete', methods: ['POST'])]
    #[IsGranted(GameVoter::VIEW, 'token')]
    public function deleteToken(MapToken $token): JsonResponse
    {
        if (!$this->isGranted('ROLE_MJ') && $token->getPlayer() !== $this->getUser()) {
            throw $this->createAccessDeniedException();
        }
        $this->em->remove($token);
        return $this->done();
    }

    /** Players only act on the active map */
    private function denyUnlessVisible(Map $map): void
    {
        if (!$this->isGranted('ROLE_MJ') && $this->game()->getActiveMap() !== $map) {
            throw $this->createAccessDeniedException();
        }
    }

    private function place(Pin $pin, Request $request): void
    {
        $pin->setX(max(0, min(100, (float) $request->getPayload()->get('x', 50))));
        $pin->setY(max(0, min(100, (float) $request->getPayload()->get('y', 50))));
    }

    private function done(mixed $result = true): JsonResponse
    {
        $this->em->flush();
        return $this->json($result);
    }

    private function game(): Game
    {
        return $this->getUser()->getGame();
    }
}
