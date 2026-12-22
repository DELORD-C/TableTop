<?php

namespace App\Tests\Service;

use App\Entity\Combatant;
use App\Entity\Encounter;
use App\Entity\Game;
use App\Entity\Player;
use App\Entity\PNJ;
use App\Service\EncounterManager;
use PHPUnit\Framework\TestCase;

class EncounterManagerTest extends TestCase
{
    private EncounterManager $manager;
    private Encounter $encounter;

    protected function setUp(): void
    {
        $this->manager = new EncounterManager();
        $game = new Game();
        $game->addPlayer((new Player())->setUsername('Sin')->setSpeed(30));
        $game->addPlayer((new Player())->setUsername('Marco')->setSpeed(50));
        $game->addPlayer((new Player())->setUsername('MJ')->setRoles(['ROLE_MJ']));
        $this->encounter = $this->manager->start($game, 'Embuscade');
        $this->manager->addPnj($this->encounter, (new PNJ())->setName('Gobelin')->setSpeed(30)->setPVM(5), 2);
        // ids are normally given by Doctrine
        foreach ($this->encounter->getCombatants() as $i => $combatant) {
            (new \ReflectionProperty(Combatant::class, 'id'))->setValue($combatant, $i + 1);
        }
    }

    private function names(): array
    {
        $combatants = $this->encounter->getCombatants()->toArray();
        usort($combatants, fn ($a, $b) => $a->getPosition() <=> $b->getPosition());
        return array_map(fn (Combatant $c) => $c->getName(), $combatants);
    }

    private function next(): string
    {
        $this->assertTrue($this->manager->next($this->encounter, $this->encounter->getCurrent()?->getId()));
        return $this->encounter->getCurrent()->getName();
    }

    public function testInitiativeOrderPutsPlayersFirstOnTies(): void
    {
        $this->assertSame(['Marco', 'Sin', 'Gobelin 1', 'Gobelin 2'], $this->names());
    }

    public function testTurnsSkipDefeatedPnjsAndCountRounds(): void
    {
        $this->assertSame('Marco', $this->next());
        $this->assertSame(1, $this->encounter->getRound());

        $gobelin1 = $this->encounter->getCombatants()->filter(fn ($c) => 'Gobelin 1' === $c->getName())->first();
        $gobelin1->changeHp(-99);

        $this->assertSame('Sin', $this->next());
        $this->assertSame('Gobelin 2', $this->next());
        $this->assertSame('Marco', $this->next());
        $this->assertSame(2, $this->encounter->getRound());

        $this->manager->previous($this->encounter);
        $this->assertSame('Gobelin 2', $this->encounter->getCurrent()->getName());
        $this->assertSame(1, $this->encounter->getRound());
    }

    public function testStaleNextIsIgnored(): void
    {
        $this->next();
        $stale = $this->encounter->getCurrent()->getId();
        $this->next();
        $this->assertFalse($this->manager->next($this->encounter, $stale));
        $this->assertSame('Sin', $this->encounter->getCurrent()->getName());
    }

    public function testConditionsExpireAtTheEndOfTheirOwnersTurn(): void
    {
        $this->next(); // Marco
        $this->encounter->getCurrent()->addCondition('Étourdi', 1);
        $this->encounter->getCurrent()->addCondition('Maudit', null);
        $this->next(); // Marco's turn ends
        $marco = $this->encounter->getCombatants()->filter(fn ($c) => 'Marco' === $c->getName())->first();
        $this->assertSame([['name' => 'Maudit', 'rounds' => null]], $marco->getConditions());
    }

    public function testHealthStateShownToPlayers(): void
    {
        $gobelin = $this->encounter->getCombatants()->filter(fn ($c) => 'Gobelin 1' === $c->getName())->first();
        $this->assertSame('Indemne', $gobelin->getHealthState());
        $gobelin->changeHp(-2);
        $this->assertSame('Blessé', $gobelin->getHealthState());
        $gobelin->changeHp(-1);
        $this->assertSame('En sang', $gobelin->getHealthState());
        $gobelin->changeHp(-10);
        $this->assertSame('À terre', $gobelin->getHealthState());
        $this->assertSame(0, $gobelin->getHp());
    }
}
