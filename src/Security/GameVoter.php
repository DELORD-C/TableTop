<?php

namespace App\Security;

use App\Entity\Ability;
use App\Entity\ActiveEffect;
use App\Entity\Game;
use App\Entity\GameAwareInterface;
use App\Entity\Inventory\Category;
use App\Entity\Inventory\Item;
use App\Entity\Pin;
use App\Entity\Player;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Authorization\Voter\Vote;
use Symfony\Component\Security\Core\Authorization\Voter\Voter;

/**
 * Every game object is only reachable by members of its game.
 * VIEW: any member. EDIT: the MJ, or the player on their own sheet.
 * Shared objects (group bag, categories, visible pins) are editable by every member; a character's items only by its player.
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
            || (($subject instanceof Ability || $subject instanceof ActiveEffect) && $subject->getPlayer() === $user)
            || $subject instanceof Category
            || ($subject instanceof Item && \in_array($subject->getOwner(), [null, $user], true))
            || ($subject instanceof Pin && !$subject->isHidden());
    }

    private function gameOf(mixed $subject): ?Game
    {
        return match (true) {
            $subject instanceof Game => $subject,
            $subject instanceof GameAwareInterface => $subject->getGame(),
            default => null,
        };
    }
}
