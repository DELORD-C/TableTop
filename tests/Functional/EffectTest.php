<?php

namespace App\Tests\Functional;

use App\DataClass\Rules;
use App\Entity\Ability;
use App\Entity\ActiveEffect;
use App\Tests\Service\RulesTest;

class EffectTest extends TableTestCase
{
    public function testEffectsWaitForTheMjThenGiveStatsAndAbilities(): void
    {
        $this->game->setRules(new Rules(...RulesTest::sample()));
        $this->alice->setPV(4)->setStrength(30);
        $this->em->flush();
        $id = $this->alice->getId();
        $alice = fn () => $this->reload($this->alice);
        $refs = fn () => array_map(fn (Ability $a) => $a->getRef(), $alice()->getAllAbilities());

        // a player's effect waits, nothing moves
        $token = $this->as($this->alice);
        $this->post("/api/player/$id/effect", ['title' => 'Bénédiction', 'stats' => ['PVM' => 5, 'strength' => -10, 'mana' => 3], 'grant' => ['charge', 'nope']], $token);
        self::assertResponseIsSuccessful();
        $effect = $this->em->getRepository(ActiveEffect::class)->findOneBy(['title' => 'Bénédiction']);
        self::assertSame([ActiveEffect::ADD, ['stats' => ['PVM' => 5, 'strength' => -10], 'grant' => ['charge']]], [$effect->getPending(), $effect->getGains()]);
        self::assertSame([10, 30], [$alice()->getPVM(), $alice()->getStrength()]);
        $crawler = $this->client->request('GET', '/character');
        self::assertStringContainsString('+5 PV max, -10 Force', $crawler->filter('.sheet-effects')->text());

        // accepted: stats and the ability come
        $this->post('/mj/requests/effect/' . $effect->getId() . '/approve', [], $this->as($this->mj));
        self::assertSame([15, 9, 20], [$alice()->getPVM(), $alice()->getPV(), $alice()->getStrength()]);
        self::assertSame(['charge'], $refs());

        // the removal waits too, refused it stays, accepted everything goes back
        $token = $this->as($this->alice);
        $this->post('/api/effect/' . $effect->getId() . '/delete', [], $token);
        $this->post('/mj/requests/effect/' . $effect->getId() . '/reject', [], $this->as($this->mj));
        self::assertNull($this->reload($effect)->getPending());
        $this->post('/api/effect/' . $effect->getId() . '/delete', [], $this->as($this->alice));
        $this->post('/mj/requests/effect/' . $effect->getId() . '/approve', [], $this->as($this->mj));
        self::assertSame([10, 9, 30], [$alice()->getPVM(), $alice()->getPV(), $alice()->getStrength()]);
        self::assertSame([], $refs());
        self::assertCount(3, $this->em->getRepository(ActiveEffect::class)->findAll()); // the base ones

        // the MJ's apply at once
        $speed = $alice()->getSpeed();
        $this->post("/api/player/$id/effect", ['title' => 'Rage', 'stats' => ['speed' => 5]], $this->as($this->mj));
        self::assertSame($speed + 5, $alice()->getSpeed());
    }

    /** Damage dice and fixed damage move with the active effects, up or down */
    public function testEffectsChangeDamage(): void
    {
        $id = $this->alice->getId();
        $damage = fn () => $this->reload($this->alice)->getDamage()['formula'];

        $this->post("/api/player/$id/effect", ['title' => 'Fureur', 'stats' => ['dmgDice' => 2, 'dmgFixed' => 3]], $this->as($this->alice));
        self::assertSame('1d6+0', $damage()); // waits for the MJ
        $fury = $this->em->getRepository(ActiveEffect::class)->findOneBy(['title' => 'Fureur']);
        $this->post('/mj/requests/effect/' . $fury->getId() . '/approve', [], $this->as($this->mj));
        self::assertSame('3d6+3', $damage());

        $this->post("/api/player/$id/effect", ['title' => 'Faiblesse', 'stats' => ['dmgFixed' => -5]], $this->as($this->mj));
        self::assertSame('3d6-2', $damage());
        $this->as($this->alice); // /character is the sheet of whoever is logged in
        $crawler = $this->client->request('GET', '/character');
        self::assertStringContainsString('-5 Dégâts fixes', $crawler->filter('.sheet-effects')->text());

        // no dice left: only the fixed part is rolled
        $this->post("/api/player/$id/effect", ['title' => 'Désarmé', 'stats' => ['dmgDice' => -9]], $this->as($this->mj));
        self::assertSame('-2', $damage());
    }

    /** An effect with a number of rests ends on the last one, the others stay */
    public function testEffectsRunOutAfterTheirRests(): void
    {
        $this->alice->setStrength(30);
        $this->em->flush();
        $mj = $this->as($this->mj);
        $id = $this->alice->getId();
        $this->post("/api/player/$id/effect", ['title' => 'Poison', 'stats' => ['strength' => -10], 'rests' => 2], $mj);
        $this->post("/api/player/$id/effect", ['title' => 'Malédiction', 'stats' => ['strength' => -5], 'rests' => ''], $mj); // the form sends the empty field
        self::assertSame(15, $this->reload($this->alice)->getStrength());

        $this->post('/mj/rest', [], $mj);
        self::assertSame(1, $this->em->getRepository(ActiveEffect::class)->findOneBy(['title' => 'Poison'])->getRests());
        $this->post('/mj/rest', [], $mj);
        self::assertSame(25, $this->reload($this->alice)->getStrength());
        self::assertSame(['Base', 'Malédiction'], array_map(fn (ActiveEffect $e) => $e->getTitle(), $this->em->getRepository(ActiveEffect::class)->findBy(['player' => $id])));
    }

    /** The MJ's group effect lands on every character, the players can't remove it, the MJ removes every copy at once */
    public function testGroupEffectsGoToEveryCharacter(): void
    {
        $this->alice->setStrength(30);
        $this->bob->setStrength(40);
        $this->em->flush();
        $repo = fn () => $this->em->getRepository(ActiveEffect::class);
        $strength = fn () => [$this->reload($this->alice)->getStrength(), $this->reload($this->bob)->getStrength()];

        $this->post('/api/effect/group', ['title' => 'Bénédiction', 'stats' => ['strength' => 5]], $this->as($this->alice));
        self::assertResponseStatusCodeSame(403);
        $mj = $this->as($this->mj);
        $this->post('/api/effect/group', ['title' => 'Bénédiction', 'stats' => ['strength' => 5]], $mj);
        self::assertSame([35, 45], $strength());
        self::assertCount(2, $repo()->findBy(['title' => 'Bénédiction'])); // not on the MJ
        $crawler = $this->client->request('GET', '/mj/dashboard');
        self::assertStringContainsString('Bénédiction', $crawler->filter('[data-live="group-effects"]')->text());

        // a player created afterwards gets it too
        $crawler = $this->client->request('GET', '/mj/player/create');
        $this->client->submit($crawler->filter('form[name=player]')->form(['player[username]' => 'carol', 'player[name]' => 'Carol']));
        $carol = $this->em->getRepository(\App\Entity\Player::class)->findOneBy(['username' => 'carol']);
        self::assertSame([5, 1], [$carol->getStrength(), \count(array_filter($carol->getEffects(), fn (ActiveEffect $e) => $e->getGroupKey()))]);

        $copy = $repo()->findOneBy(['title' => 'Bénédiction', 'player' => $this->alice->getId()]);
        $this->as($this->alice);
        $crawler = $this->client->request('GET', '/character');
        self::assertCount(1, $crawler->filter('.sheet-effects .is-group'));
        self::assertCount(0, $crawler->filter('.sheet-effects .is-group [data-action]'));
        $this->post('/api/effect/' . $copy->getId() . '/delete', [], $this->as($this->alice));
        self::assertResponseStatusCodeSame(403);

        $this->post('/api/effect/' . $copy->getId() . '/delete', [], $this->as($this->mj));
        self::assertSame([30, 40], $strength());
        self::assertSame([], $repo()->findBy(['title' => 'Bénédiction'])); // Carol's copy too
    }
}
