<?php

namespace App\Tests\Service;

use App\Entity\ActiveEffect;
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
        $this->assertSame(['Maudit'], array_column($marco->getConditions(), 'name'));
        $this->assertNull($marco->getConditions()[0]['rounds']);
    }

    private function named(string $name): Combatant
    {
        return $this->encounter->getCombatants()->filter(fn ($c) => $name === $c->getName())->first();
    }

    public function testStatesActAtTheStartOfTheirTargetsTurn(): void
    {
        $this->named('Gobelin 1')->addCondition(['name' => 'Empoisonné', 'turn' => ['PV' => -2]], 2);
        $this->named('Gobelin 2')->addCondition(['name' => 'Gelé', 'skip' => true], 1);

        $this->next(); // Marco
        $this->next(); // Sin
        $this->assertSame('Gobelin 1', $this->next());
        $this->assertSame(3, $this->named('Gobelin 1')->getHp());
        // Gobelin 2 is frozen: its turn goes by, the state ends with it
        $this->assertSame('Marco', $this->next());
        $this->assertSame(2, $this->encounter->getRound());
        $this->assertSame([], $this->named('Gobelin 2')->getConditions());
        $this->assertStringContainsString('Gobelin 2 passe son tour', implode("\n", array_column($this->encounter->getLog(), 'text')));

        // the poison takes the last PV: its turn is skipped too
        $this->named('Gobelin 1')->changeHp(-2);
        $this->next(); // Sin
        $this->assertSame('Gobelin 2', $this->next());
        $this->assertTrue($this->named('Gobelin 1')->isDefeated());
    }

    public function testEveryoneSkippingDoesNotLoopForever(): void
    {
        foreach ($this->encounter->getCombatants() as $combatant) {
            $combatant->addCondition(['name' => 'Pétrifié', 'skip' => true]);
        }
        $this->next();
        $this->assertNotNull($this->encounter->getCurrent());
    }

    public function testStatesChangeTheSheetWhileTheyLast(): void
    {
        $marco = $this->named('Marco');
        $marco->getPlayer()->addEffect(new ActiveEffect($marco->getPlayer(), 'Base', stats: ['PVM' => 20]));
        $marco->getPlayer()->setStrength(40)->setPV(20)->setPMM(10)->setPM(3);
        $marco->addCondition(['name' => 'Affaibli', 'stats' => ['strength' => -10, 'PVM' => -5], 'turn' => ['PM' => -5]]);
        $this->assertSame(30, $marco->getPlayer()->getStrength());
        $this->assertSame(15, $marco->getPlayer()->getPV());
        $this->next();
        $this->assertSame(0, $marco->getPlayer()->getPM()); // never below 0
        $marco->clearConditions();
        $this->assertSame(40, $marco->getPlayer()->getStrength());
        $this->assertSame(20, $marco->getPlayer()->getPVM());

        $gobelin = $this->named('Gobelin 1');
        $gobelin->addCondition(['name' => 'Aveuglé', 'stats' => ['perception' => -20]]);
        $this->assertSame(($gobelin->getPnj()->getPerception() ?? 0) - 20, $gobelin->getTests()['perception']['target']);
        $this->assertSame(['Aveuglé', 'Perception -20'], [$gobelin->getConditions()[0]['name'], $gobelin->getConditions()[0]['lines'][0]]);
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
