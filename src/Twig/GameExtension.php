<?php

namespace App\Twig;

use App\Repository\AbilityRepository;
use App\Repository\ChangeRequestRepository;
use App\Repository\DrawRepository;
use App\Repository\RollRepository;
use App\Service\Progression;
use Symfony\Bundle\SecurityBundle\Security;
use Twig\Extension\AbstractExtension;
use Twig\TwigFunction;

/**
 * Game data shown in the layout on every page:
 * pending_requests() for the MJ menu badge, player_requests(player) for the changes a player waits for, latest_rolls() for the dice history panel,
 * pending_draws() for the loots waiting for a player's choice,
 * creation_shares(player) for the base share of Force / Intelligence / Social the MJ can change,
 * chat_contacts() for the chat panel: everyone of the game but me, MJ first.
 */
class GameExtension extends AbstractExtension
{
    public function __construct(
        private readonly ChangeRequestRepository $requests,
        private readonly RollRepository $rolls,
        private readonly AbilityRepository $abilities,
        private readonly DrawRepository $draws,
        private readonly Security $security,
        private readonly Progression $progression,
    ) {}

    public function getFunctions(): array
    {
        return [
            new TwigFunction('pending_requests', fn () => [
                ...$this->requests->findForGame($this->security->getUser()->getGame()),
                ...$this->abilities->findPending($this->security->getUser()->getGame()),
                ...$this->security->getUser()->getGame()->getPendingEffects(),
                ...$this->security->getUser()->getGame()->getPlayers()->filter(fn ($p) => null !== $p->getPendingCreation()),
            ]),
            new TwigFunction('player_requests', $this->requests->findForPlayer(...)),
            new TwigFunction('pending_draws', fn () => $this->draws->findPending($this->security->getUser()->getGame())),
            new TwigFunction('chat_contacts', function () {
                $me = $this->security->getUser();
                $players = array_filter($me->getGame()->getPlayers()->toArray(), fn ($p) => $p !== $me);
                $isMj = fn ($p) => \in_array('ROLE_MJ', $p->getRoles(), true);
                usort($players, fn ($a, $b) => [!$isMj($a), $a->getUsername()] <=> [!$isMj($b), $b->getUsername()]);
                return array_map(fn ($p) => [
                    'id' => $p->getId(),
                    'name' => $isMj($p) ? 'MJ' : $p->getUsername(),
                    'mj' => $isMj($p),
                    'avatar' => $p->getPortrait(),
                ], $players);
            }),
            new TwigFunction('creation_shares', $this->progression->creationShares(...)),
            new TwigFunction('latest_rolls', fn () => $this->rolls->findLatest($this->security->getUser()->getGame(), $this->security->isGranted('ROLE_MJ'))),
        ];
    }
}
