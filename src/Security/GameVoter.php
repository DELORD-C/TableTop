<?php

namespace App\Security;

use App\Entity\Game;
use App\Entity\Inventory\Category;
use App\Entity\Inventory\Item;
use App\Entity\Pin;
use App\Entity\Player;
use App\Entity\PNJ;
use App\Entity\Sound;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Authorization\Voter\Vote;
use Symfony\Component\Security\Core\Authorization\Voter\Voter;

/**
 * Every game object is only reachable by members of its game.
 * VIEW: any member. EDIT: the MJ, or the player on their own sheet.
 * Shared objects (inventory, pins) are editable by every member.
 */
class GameVoter extends Voter
{
    public const VIEW = 'GAME_VIEW';
    public const EDIT = 'GAME_EDIT';

    protected function supports(string $attribute, mixed $subject): bool
    {
        return \in_array($attribute, [self::VIEW, self::EDIT], true) && null !== $this->gameOf($subject);
    }

    protected function voteOnAttribute(string $attribute, mixed $subject, TokenInterface $token, ?Vote $vote = null): bool
    {
        $user = $token->getUser();
        if (!$user instanceof Player || $user->getGame() !== $this->gameOf($subject)) {
            return false;
        }

        if (self::VIEW === $attribute || \in_array('ROLE_MJ', $user->getRoles(), true)) {
            return true;
        }

        return $subject === $user
            || $subject instanceof Category
            || $subject instanceof Item
            || $subject instanceof Pin;
    }

    private function gameOf(mixed $subject): ?Game
    {
        return match (true) {
            $subject instanceof Game => $subject,
            $subject instanceof Player, $subject instanceof PNJ, $subject instanceof Pin, $subject instanceof Sound => $subject->getGame(),
            $subject instanceof Category => $subject->getInventory()?->getGame(),
            $subject instanceof Item => $subject->getCategory()?->getInventory()?->getGame(),
            default => null,
        };
    }
}
