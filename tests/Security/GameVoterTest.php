<?php

namespace App\Tests\Security;

use App\Entity\Game;
use App\Entity\Inventory;
use App\Entity\Inventory\Category;
use App\Entity\Player;
use App\Entity\PNJ;
use App\Security\GameVoter;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Security\Core\Authentication\Token\UsernamePasswordToken;
use Symfony\Component\Security\Core\Authorization\Voter\VoterInterface;

class GameVoterTest extends TestCase
{
    private function player(Game $game, bool $mj = false): Player
    {
        $player = (new Player())->setGame($game)->setUsername(uniqid())->setRoles($mj ? ['ROLE_MJ'] : []);
        return $player;
    }

    private function vote(Player $user, mixed $subject, string $attribute): int
    {
        return (new GameVoter())->vote(new UsernamePasswordToken($user, 'main', $user->getRoles()), $subject, [$attribute]);
    }

    public function testAccessIsScopedToTheGame(): void
    {
        $game = new Game();
        $other = new Game();
        $mj = $this->player($game, true);
        $player = $this->player($game);
        $teammate = $this->player($game);
        $pnj = (new PNJ())->setGame($game);
        $category = (new Category('Divers'))->setInventory((new Inventory())->setGame($game));

        // MJ edits everything in their game, nothing in another one
        $this->assertSame(VoterInterface::ACCESS_GRANTED, $this->vote($mj, $pnj, GameVoter::EDIT));
        $this->assertSame(VoterInterface::ACCESS_DENIED, $this->vote($this->player($other, true), $pnj, GameVoter::VIEW));

        // A player sees their game, edits their own sheet and the shared inventory only
        $this->assertSame(VoterInterface::ACCESS_GRANTED, $this->vote($player, $teammate, GameVoter::VIEW));
        $this->assertSame(VoterInterface::ACCESS_GRANTED, $this->vote($player, $player, GameVoter::EDIT));
        $this->assertSame(VoterInterface::ACCESS_GRANTED, $this->vote($player, $category, GameVoter::EDIT));
        $this->assertSame(VoterInterface::ACCESS_DENIED, $this->vote($player, $teammate, GameVoter::EDIT));
        $this->assertSame(VoterInterface::ACCESS_DENIED, $this->vote($player, $pnj, GameVoter::EDIT));
        $this->assertSame(VoterInterface::ACCESS_DENIED, $this->vote($player, $game, GameVoter::EDIT));
    }
}
