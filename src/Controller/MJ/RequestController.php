<?php

namespace App\Controller\MJ;

use App\Entity\Ability;
use App\Entity\ActiveEffect;
use App\Entity\ChangeRequest;
use App\Entity\Player;
use App\Repository\AbilityRepository;
use App\Repository\ChangeRequestRepository;
use App\Security\GameVoter;
use App\Service\Progression;
use App\Service\PushNotifier;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsCsrfTokenValid;
use Symfony\Component\Security\Http\Attribute\IsGranted;

/** Pending changes asked by players (App\Service\ChangeRequests): sheet fields, gold, items. */
#[Route('/mj/requests')]
#[IsGranted('ROLE_MJ')]
#[IsCsrfTokenValid('api', tokenKey: 'X-CSRF-Token', methods: ['POST'], tokenSource: IsCsrfTokenValid::SOURCE_HEADER)]
class RequestController extends AbstractController
{
    #[Route('', name: 'app_mj_requests')]
    public function list(ChangeRequestRepository $requests, AbilityRepository $abilities): Response
    {
        return $this->render('mj/requests.html.twig', [
            'requests' => $requests->findForGame($this->getUser()->getGame()),
            'abilities' => $abilities->findPending($this->getUser()->getGame()),
            'creations' => $this->creations(),
            'effects' => $this->getUser()->getGame()->getPendingEffects(),
        ]);
    }

    /** Switch on: every pending request is accepted now, and the next ones as soon as they come */
    #[Route('/auto', methods: ['POST'])]
    public function auto(ChangeRequestRepository $requests, AbilityRepository $abilities, EntityManagerInterface $em, Progression $progression): JsonResponse
    {
        $game = $this->getUser()->getGame();
        $game->setAutoApprove(!$game->isAutoApprove());
        if ($game->isAutoApprove()) {
            foreach ($requests->findForGame($game) as $request) {
                $request->apply();
                $em->remove($request);
            }
            foreach ($abilities->findPending($game) as $ability) {
                $ability->approve() ? $progression->toCatalog($ability) : $em->remove($ability);
            }
            foreach ($this->creations() as $player) {
                $progression->resolveCreation($player, true);
            }
            foreach ($game->getPendingEffects() as $effect) {
                $this->resolveEffect($effect, true, $em, $progression);
            }
        }
        $em->flush();
        return $this->json(true);
    }

    /** Creation points shared by a new character (App\Service\Progression::pick) */
    #[Route('/creation/{player}/{outcome}', requirements: ['outcome' => 'approve|reject'], methods: ['POST'])]
    #[IsGranted(GameVoter::EDIT, 'player')]
    public function creation(Player $player, string $outcome, EntityManagerInterface $em, Progression $progression, PushNotifier $notifier): JsonResponse
    {
        if ($player->getPendingCreation()) {
            $progression->resolveCreation($player, 'approve' === $outcome);
            $em->flush();
            $notifier->notify($player, 'Création ' . ('approve' === $outcome ? 'acceptée' : 'refusée'), 'Répartition des points de création', '/character');
        }
        return $this->json(true);
    }

    /** @return Player[] characters of the game whose creation points wait for the MJ */
    private function creations(): array
    {
        return array_values($this->getUser()->getGame()->getPlayers()->filter(fn (Player $p) => null !== $p->getPendingCreation())->toArray());
    }

    /** Ability line added / edited / removed by a player (App\Controller\AbilityController) */
    #[Route('/ability/{ability}/{outcome}', requirements: ['outcome' => 'approve|reject'], methods: ['POST'])]
    #[IsGranted(GameVoter::EDIT, 'ability')]
    public function ability(Ability $ability, string $outcome, EntityManagerInterface $em, PushNotifier $notifier, Progression $progression): JsonResponse
    {
        $what = [Ability::ADD => 'Ajout', Ability::EDIT => 'Modification', Ability::REMOVE => 'Retrait'][$ability->getPending()] ?? null;
        if (null === $what) {
            return $this->json(true); // already resolved
        }
        $title = $ability->getTitle();
        $keep = 'approve' === $outcome ? $ability->approve() : $ability->reject();
        $keep ? 'approve' === $outcome && $progression->toCatalog($ability) : $em->remove($ability);
        $em->flush();
        $notifier->notify($ability->getPlayer(), $what . ('approve' === $outcome ? ' accepté' : ' refusé'), '« ' . $title . ' »', '/character');
        return $this->json(true);
    }

    /** Active effect added or removed by a player (App\Controller\EffectController) */
    #[Route('/effect/{effect}/{outcome}', requirements: ['outcome' => 'approve|reject'], methods: ['POST'])]
    #[IsGranted(GameVoter::EDIT, 'effect')]
    public function effect(ActiveEffect $effect, string $outcome, EntityManagerInterface $em, PushNotifier $notifier, Progression $progression): JsonResponse
    {
        $what = [ActiveEffect::ADD => 'Effet', ActiveEffect::REMOVE => 'Fin de l\'effet'][$effect->getPending()] ?? null;
        if (null === $what) {
            return $this->json(true); // already resolved
        }
        $this->resolveEffect($effect, 'approve' === $outcome, $em, $progression);
        $em->flush();
        $notifier->notify($effect->getPlayer(), $what . ('approve' === $outcome ? ' accepté' : ' refusé'), '« ' . $effect->getTitle() . ' »', '/character');
        return $this->json(true);
    }

    /** An accepted add or a refused removal keeps the effect (active), the others delete it; stats and abilities follow */
    private function resolveEffect(ActiveEffect $effect, bool $accept, EntityManagerInterface $em, Progression $progression): void
    {
        $player = $effect->getPlayer();
        if ($accept === (ActiveEffect::ADD === $effect->getPending())) {
            $progression->withEffects($player, fn () => $effect->setPending(null));
        } else {
            $progression->withEffects($player, fn () => $player->removeEffect($effect));
            $em->remove($effect);
        }
    }

    #[Route('/{changeRequest}/approve', methods: ['POST'])]
    #[IsGranted(GameVoter::EDIT, 'changeRequest')]
    public function approve(ChangeRequest $changeRequest, EntityManagerInterface $em, PushNotifier $notifier): JsonResponse
    {
        $changeRequest->apply();
        return $this->resolve($changeRequest, 'acceptée', $em, $notifier);
    }

    #[Route('/{changeRequest}/reject', methods: ['POST'])]
    #[IsGranted(GameVoter::EDIT, 'changeRequest')]
    public function reject(ChangeRequest $changeRequest, EntityManagerInterface $em, PushNotifier $notifier): JsonResponse
    {
        if ($changeRequest->getItem()?->isPending()) {
            $em->remove($changeRequest->getItem()); // new item refused
        }
        return $this->resolve($changeRequest, 'refusée', $em, $notifier);
    }

    private function resolve(ChangeRequest $changeRequest, string $outcome, EntityManagerInterface $em, PushNotifier $notifier): JsonResponse
    {
        $em->remove($changeRequest);
        $em->flush();
        $notifier->notify(
            $changeRequest->getPlayer(),
            'Demande ' . $outcome,
            sprintf('%s : %d', $changeRequest->getLabel(), $changeRequest->getValue()),
            $changeRequest->getLink()
        );
        return $this->json(true);
    }
}
