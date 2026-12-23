<?php

namespace App\Controller;

use App\Entity\Ability;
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
 * Ability repeater of the sheet (templates/includes/_abilities.html.twig). The MJ's changes apply at once,
 * a player's add / edit / remove waits for the MJ (Ability::propose, resolved in MJ\RequestController).
 */
#[Route('/api')]
#[IsGranted('IS_AUTHENTICATED_REMEMBERED')]
#[IsCsrfTokenValid('api', tokenKey: 'X-CSRF-Token', methods: ['POST'], tokenSource: IsCsrfTokenValid::SOURCE_HEADER)]
class AbilityController extends AbstractController
{
    public function __construct(private readonly EntityManagerInterface $em, private readonly ChangeRequests $changes, private readonly Progression $progression) {}

    #[Route('/player/{player}/ability', methods: ['POST'])]
    #[IsGranted(GameVoter::EDIT, 'player')]
    public function create(Player $player, Request $request): JsonResponse
    {
        $payload = $request->getPayload();
        $title = trim($payload->getString('title'));
        if ('' === $title || !isset(Ability::TYPES[$payload->getString('type')])) {
            throw new BadRequestHttpException('Title and type required');
        }
        $ability = new Ability($player, $payload->getString('type'), $title, $payload->getString('description'), $payload->has('effects') ? $payload->all('effects') : [], $payload->getString('icon'));
        $player->addAbility($ability);
        $this->em->persist($ability);
        if ($this->mj()) {
            $this->progression->toCatalog($ability);
        } else {
            $ability->markAdded();
            $this->changes->notify($player->getGame(), 'Nouvelle capacité « ' . $ability->getTitle() . ' »');
        }
        $this->em->flush();
        return $this->json(true);
    }

    /** A level choice of the rules (App\Service\Progression::pick): "slot" plus what it needs */
    #[Route('/player/{player}/pick', methods: ['POST'])]
    #[IsGranted(GameVoter::EDIT, 'player')]
    public function pick(Player $player, Request $request): JsonResponse
    {
        $data = $request->getPayload()->all();
        $text = $this->progression->pick($player, (string) ($data['slot'] ?? ''), $data, $this->mj(), $this->isGranted('ROLE_MJ'));
        $this->isGranted('ROLE_MJ') || $this->changes->notify($player->getGame(), $text);
        $this->em->flush();
        return $this->json(true);
    }

    /** "title", "description", "effects" (Ability::EFFECTS), "icon" (WowIcons::ABILITIES), each optional: what is not sent stays */
    #[Route('/ability/{ability}/update', methods: ['POST'])]
    #[IsGranted(GameVoter::EDIT, 'ability')]
    public function update(Ability $ability, Request $request): JsonResponse
    {
        $payload = $request->getPayload();
        $title = $payload->has('title') ? $payload->getString('title') : $ability->getShownTitle();
        $description = $payload->has('description') ? $payload->getString('description') : $ability->getShownDescription();
        if ('' === trim($title)) {
            throw new BadRequestHttpException('Title required');
        }
        $effects = $payload->has('effects') ? $payload->all('effects') : null;
        $icon = $payload->has('icon') ? $payload->getString('icon') : $ability->getShownIcon();
        if ($this->mj()) {
            $ability->setText($title, $description, $effects)->setIcon($icon);
            $ability->getPending() || $this->progression->toCatalog($ability);
        } elseif ($ability->propose(Ability::EDIT, $title, $description, $effects, $icon)) {
            $this->changes->notify($ability->getGame(), 'Capacité modifiée « ' . $ability->getTitle() . ' »');
        }
        $this->em->flush();
        return $this->json(true);
    }

    #[Route('/ability/{ability}/delete', methods: ['POST'])]
    #[IsGranted(GameVoter::EDIT, 'ability')]
    public function delete(Ability $ability): JsonResponse
    {
        if (null !== $ability->getRef()) {
            throw new BadRequestHttpException('An ability given by the levels stays'); // it goes with its level choice (Progression)
        }
        if ($this->mj() || Ability::ADD === $ability->getPending()) {
            $this->em->remove($ability);
        } elseif ($ability->propose(Ability::REMOVE)) {
            $this->changes->notify($ability->getGame(), 'Retrait de la capacité « ' . $ability->getTitle() . ' »');
        }
        $this->em->flush();
        return $this->json(true);
    }

    /** The player takes back their pending change */
    #[Route('/ability/{ability}/cancel', methods: ['POST'])]
    #[IsGranted(GameVoter::EDIT, 'ability')]
    public function cancel(Ability $ability): JsonResponse
    {
        $ability->reject() ? null : $this->em->remove($ability);
        $this->em->flush();
        return $this->json(true);
    }

    /** The MJ, or anyone while the MJ accepts every request (Game::autoApprove) */
    private function mj(): bool
    {
        return $this->isGranted('ROLE_MJ') || $this->getUser()?->getGame()?->isAutoApprove();
    }
}
