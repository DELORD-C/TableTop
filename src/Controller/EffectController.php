<?php

namespace App\Controller;

use App\Entity\ActiveEffect;
use App\Entity\Player;
use App\Security\GameVoter;
use App\Service\ChangeRequests;
use App\Service\Progression;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsCsrfTokenValid;
use Symfony\Component\Security\Http\Attribute\IsGranted;

/**
 * Active effects of the sheet (templates/includes/_effects.html.twig). The MJ's apply at once, a player's add / remove
 * waits for the MJ (resolved in MJ\RequestController).
 */
#[Route('/api')]
#[IsGranted('IS_AUTHENTICATED_REMEMBERED')]
#[IsCsrfTokenValid('api', tokenKey: 'X-CSRF-Token', methods: ['POST'], tokenSource: IsCsrfTokenValid::SOURCE_HEADER)]
class EffectController extends AbstractController
{
    public function __construct(private readonly EntityManagerInterface $em, private readonly ChangeRequests $changes, private readonly Progression $progression) {}

    /** "title", "description", "icon", "stats" (stat => gain, Rules::STATS), "grant" (catalog keys), "rests" (long rests before it ends, optional) */
    #[Route('/player/{player}/effect', methods: ['POST'])]
    #[IsGranted(GameVoter::EDIT, 'player')]
    public function create(Player $player, Request $request): JsonResponse
    {
        $payload = $request->getPayload();
        if ('' === trim($payload->getString('title'))) {
            throw new BadRequestHttpException('Title required');
        }
        $effect = new ActiveEffect($player, $payload->getString('title'), $payload->getString('description'), $payload->getString('icon'),
            $payload->has('stats') ? $payload->all('stats') : [], $payload->has('grant') ? $payload->all('grant') : [],
            (int) $payload->getString('rests') ?: null); // not getInt: left empty, it is sent as "", a 400
        $this->em->persist($effect);
        if ($this->mj()) {
            $this->progression->withEffects($player, fn () => $player->addEffect($effect));
        } else {
            $player->addEffect($effect->setPending(ActiveEffect::ADD));
            $this->changes->notify($player->getGame(), 'Nouvel effet « ' . $effect->getTitle() . ' »');
        }
        $this->em->flush();
        return $this->json(true);
    }

    #[Route('/effect/{effect}/delete', methods: ['POST'])]
    #[IsGranted(GameVoter::EDIT, 'effect')]
    public function delete(ActiveEffect $effect): JsonResponse
    {
        if ($this->mj() || ActiveEffect::ADD === $effect->getPending()) {
            $this->remove($effect);
        } elseif (null === $effect->getPending()) {
            $effect->setPending(ActiveEffect::REMOVE);
            $this->changes->notify($effect->getGame(), 'Fin de l\'effet « ' . $effect->getTitle() . ' »');
        }
        $this->em->flush();
        return $this->json(true);
    }

    /** The player takes back their pending add or removal */
    #[Route('/effect/{effect}/cancel', methods: ['POST'])]
    #[IsGranted(GameVoter::EDIT, 'effect')]
    public function cancel(ActiveEffect $effect): JsonResponse
    {
        ActiveEffect::ADD === $effect->getPending() ? $this->remove($effect) : $effect->setPending(null);
        $this->em->flush();
        return $this->json(true);
    }

    private function remove(ActiveEffect $effect): void
    {
        $this->progression->withEffects($effect->getPlayer(), fn () => $effect->getPlayer()->removeEffect($effect));
        $this->em->remove($effect);
    }

    /** The MJ, or anyone while the MJ accepts every request (Game::autoApprove) */
    private function mj(): bool
    {
        return $this->isGranted('ROLE_MJ') || $this->getUser()?->getGame()?->isAutoApprove();
    }
}
