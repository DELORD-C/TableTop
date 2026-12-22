<?php

namespace App\Twig;

use App\Repository\AbilityRepository;
use App\Repository\ChangeRequestRepository;
use App\Repository\DrawRepository;
use App\Repository\RollRepository;
use Symfony\Bundle\SecurityBundle\Security;
use Twig\Extension\AbstractExtension;
use Twig\TwigFunction;

/**
 * Game data shown in the layout on every page:
 * pending_requests() for the MJ menu badge, latest_rolls() for the dice history panel,
 * pending_draws() for the loots waiting for a player's choice.
 */
class GameExtension extends AbstractExtension
{
    public function __construct(
        private readonly ChangeRequestRepository $requests,
        private readonly RollRepository $rolls,
        private readonly AbilityRepository $abilities,
        private readonly DrawRepository $draws,
        private readonly Security $security,
    ) {}

    public function getFunctions(): array
    {
        return [
            new TwigFunction('pending_requests', fn () => [
                ...$this->requests->findForGame($this->security->getUser()->getGame()),
                ...$this->abilities->findPending($this->security->getUser()->getGame()),
            ]),
            new TwigFunction('pending_draws', fn () => $this->draws->findPending($this->security->getUser()->getGame())),
            new TwigFunction('latest_rolls', fn () => $this->rolls->findLatest($this->security->getUser()->getGame(), $this->security->isGranted('ROLE_MJ'))),
        ];
    }
}
