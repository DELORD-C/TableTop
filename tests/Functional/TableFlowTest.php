<?php

namespace App\Tests\Functional;

use App\Entity\ChangeRequest;
use App\Entity\Encounter;
use App\Entity\Player;

/** Turn handoff, MJ validation of maxima and hidden rolls: the places where a regression costs a game night. */
class TableFlowTest extends TableTestCase
{
    public function testPlayerEndsOnlyTheirOwnTurn(): void
    {
        $this->alice->setSpeed(50);
        $this->bob->setSpeed(10);
        $this->em->flush();

        $mjToken = $this->as($this->mj);
        $this->post('/api/encounter/start', ['name' => 'Test'], $mjToken);
        $encounter = $this->em->getRepository(Encounter::class)->findOneBy([]);
        $this->post('/api/encounter/' . $encounter->getId() . '/next', [], $mjToken);
        $current = $this->reload($encounter)->getCurrent();
        self::assertSame($this->alice->getId(), $current->getPlayer()->getId());

        $bobToken = $this->as($this->bob);
        self::assertFalse($this->post('/api/encounter/' . $encounter->getId() . '/end-turn', ['expected' => $current->getId()], $bobToken));

        $aliceToken = $this->as($this->alice);
        self::assertTrue($this->post('/api/encounter/' . $encounter->getId() . '/end-turn', ['expected' => $current->getId()], $aliceToken));
        self::assertSame($this->bob->getId(), $this->reload($encounter)->getCurrent()->getPlayer()->getId());

        // a second click with the old expected value must not skip Bob
        self::assertFalse($this->post('/api/encounter/' . $encounter->getId() . '/end-turn', ['expected' => $current->getId()], $aliceToken));
    }

    /** Maxima and stats follow the rules (App\Service\Progression): the player can't touch them, a bonus / malus still waits for the MJ */
    public function testStatsAreTheMjsAndBonusesWaitForTheMj(): void
    {
        $this->as($this->alice);
        $crawler = $this->client->request('GET', '/character');
        $form = $crawler->filter('form.character-form')->form();
        self::assertTrue($form['player_edit[PVM]']->isDisabled());
        $values = $form->getPhpValues();
        $values['player_edit']['PVM'] = 20; // sent anyway
        $values['player_edit']['PV'] = 7;
        $values['player_edit']['strengthMod'] = 5;
        $this->client->request('POST', '/character', $values);
        self::assertResponseIsSuccessful();

        $alice = $this->reload($this->alice);
        self::assertSame([10, 7, 0], [$alice->getPVM(), $alice->getPV(), $alice->getStrengthMod()]);
        $requests = $this->em->getRepository(ChangeRequest::class)->findAll();
        self::assertSame([['strengthMod', 5]], array_map(fn (ChangeRequest $r) => [$r->getField(), $r->getValue()], $requests));

        $this->client->request('POST', '/mj/requests/' . $requests[0]->getId() . '/approve');
        self::assertResponseStatusCodeSame(403); // players can't approve

        $mjToken = $this->as($this->mj);
        $this->post('/mj/requests/' . $requests[0]->getId() . '/approve', [], $mjToken);
        self::assertSame(5, $this->reload($this->alice)->getStrengthMod());
    }

    /** The profession travels as its number in WowIcons::JOBS and waits for the MJ like a bonus */
    public function testProfessionWaitsForTheMj(): void
    {
        $this->as($this->alice);
        $values = $this->client->request('GET', '/character')->filter('form.character-form')->form()->getPhpValues();
        $values['player_edit']['jobId'] = 8; // Forge
        $this->client->request('POST', '/character', $values);
        self::assertResponseIsSuccessful();

        self::assertNull($this->reload($this->alice)->getJob());
        $request = $this->em->getRepository(ChangeRequest::class)->findOneBy(['field' => 'jobId']);
        self::assertSame(['aucun', 'Forge'], [$request->show($request->getCurrent()), $request->show($request->getValue())]);

        $this->post('/mj/requests/' . $request->getId() . '/approve', [], $this->as($this->mj));
        self::assertSame('Forge', $this->reload($this->alice)->getJob());
    }

    public function testHiddenRollsStayWithTheMj(): void
    {
        $mjToken = $this->as($this->mj);
        $roll = $this->post('/api/roll', ['formula' => '1d20', 'label' => 'Embuscade', 'hidden' => 1], $mjToken);
        self::assertTrue($roll['hidden']);

        $aliceToken = $this->as($this->alice);
        $crawler = $this->client->request('GET', '/inventory');
        self::assertCount(0, $crawler->filter('[data-live="rolls"] [data-roll]'));
        self::assertFalse($this->post('/api/roll', ['formula' => '1d20', 'hidden' => 1], $aliceToken)['hidden']);
    }

    public function testStatTestUsesTheSheetAndItsModifier(): void
    {
        $this->alice->setPerception(40)->setPerceptionMod(15);
        $this->em->flush();
        $token = $this->as($this->alice);
        $roll = $this->post('/api/roll', ['formula' => '1d100', 'stat' => 'perception', 'target' => 99], $token);
        self::assertSame(55, $roll['target']); // the client's target is ignored
        self::assertSame('Perception +15', $roll['label']);
        self::assertNotNull($roll['outcome'] ?? ($roll['total'] > 5 && $roll['total'] < 96 ? 'x' : null));

        $this->post('/api/roll', ['formula' => '1d100', 'stat' => 'speed'], $token);
        self::assertResponseStatusCodeSame(422);
    }

    public function testMaximaFollowTheRulesEvenForTheMj(): void
    {
        $token = $this->as($this->mj);
        $crawler = $this->client->request('GET', '/mj/player/edit/' . $this->alice->getId());
        self::assertResponseIsSuccessful();
        self::assertCount(0, $crawler->filter('[data-stat]')); // tests roll for the logged-in user: player side only

        $form = $crawler->filter('form.character-form')->form();
        self::assertTrue($form['player_edit[PVM]']->isDisabled());
        $values = $form->getPhpValues();
        $values['player_edit']['PVM'] = 42; // forced past the disabled input: ignored
        $this->client->request('POST', $form->getUri(), $values);
        self::assertResponseIsSuccessful();
        $this->em->clear();
        self::assertSame(10, $this->em->find(\App\Entity\Player::class, $this->alice->getId())->getPVM());

        $this->as($this->alice);
        self::assertCount(4, $this->client->request('GET', '/character')->filter('[data-stat]'));
    }

    public function testThePointDeDestinIsSpentOnceAndOnlyTheMjGivesItBack(): void
    {
        $this->alice->setPD(1);
        $this->em->flush();
        $id = $this->alice->getId();
        $token = $this->as($this->alice);
        $this->post('/api/player/' . $id . '/destiny/use', [], $token);
        self::assertResponseIsSuccessful();
        $this->post('/api/player/' . $id . '/destiny/use', [], $token);
        self::assertResponseStatusCodeSame(400);
        $this->post('/api/player/' . $id . '/destiny/give', [], $token);
        self::assertResponseStatusCodeSame(403);
        self::assertFalse($this->reload($this->alice)->hasDestiny());

        $this->post('/api/player/' . $id . '/destiny/give', [], $this->as($this->mj));
        self::assertTrue($this->reload($this->alice)->hasDestiny());
    }

    public function testMjRollsAPnjStatTestFromTheFight(): void
    {
        $wolf = (new \App\Entity\PNJ())->setName('Loup')->setPVM(5)->setPV(5)->setSpeed(1)->setGame($this->game);
        self::assertSame(50, $wolf->getStrength()); // default for a new PNJ
        $wolf->setPerception(100);
        $this->em->persist($wolf);
        $this->em->flush();

        $mjToken = $this->as($this->mj);
        $this->post('/api/encounter/start', ['name' => 'Test'], $mjToken);
        $encounter = $this->em->getRepository(Encounter::class)->findOneBy([]);
        $this->post('/api/encounter/' . $encounter->getId() . '/pnj/' . $wolf->getId(), ['count' => 1], $mjToken);
        $loup = $this->reload($encounter)->getCombatants()->filter(fn ($c) => $c->getPnj())->first();

        $text = $this->post('/api/combatant/' . $loup->getId() . '/test', ['stat' => 'perception'], $mjToken);
        self::assertMatchesRegularExpression('/^Loup.* teste Perception : \d+\/100, réussi$/', $text);
        self::assertStringContainsString('teste Perception', implode("\n", array_column($this->reload($encounter)->getLog(), 'text')));

        $this->post('/api/combatant/' . $loup->getId() . '/test', ['stat' => 'speed'], $mjToken);
        self::assertResponseStatusCodeSame(400);
        $this->post('/api/combatant/' . $loup->getId() . '/test', ['stat' => 'strength'], $this->as($this->alice));
        self::assertResponseStatusCodeSame(403);
    }
}
