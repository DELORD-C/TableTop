<?php

namespace App\Entity;

/**
 * Entities that belong to a game: used for access checks (GameVoter)
 * and to bump the game version when they change (GameVersionListener).
 */
interface GameAwareInterface
{
    public function getGame(): ?Game;
}
