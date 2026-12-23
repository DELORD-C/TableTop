<?php

namespace App\Tests\Functional;

use App\Entity\Combatant;
use App\Entity\Encounter;
use App\Entity\Player;
use App\Entity\PNJ;

/** The fight screen's API, from the MJ starting an encounter to its end. Turn order rules: tests/Service/EncounterManagerTest. */
class EncounterApiTest extends TableTestCase
{
    private string $token;
    private Encounter $encounter;
    private PNJ $wolf;

    protected function setUp(): void
    {
        parent::setUp();
        $this->wolf = (new PNJ())->setName('Loup')->setPVM(8)->setPV(8)->setSpeed(30)->setGame($this->game);
        $this->em->persist($this->wolf);
        $this->em->flush();

        $this->token = $this->as($this->mj);
        self::assertTrue($this->post('/api/encounter/start', ['name' => 'Embuscade'], $this->token));
        $this->encounter = $this->em->getRepository(Encounter::class)->findOneBy([]);
    }

    private function url(string $path): string
    {
        return '/api/encounter/' . $this->encounter->getId() . $path;
    }

    /** @return Combatant[] */
    private function combatants(): array
    {
        return $this->reload($this->encounter)->getCombatants()->toArray();
    }

    private function of(?Player $player): Combatant
    {
        return array_values(array_filter($this->combatants(), fn (Combatant $c) => $c->getPlayer()?->getId() === $player?->getId()))[0];
    }

    public function testOneFightAtATime(): void
    {
        self::assertSame('Embuscade', $this->encounter->getName());
        $this->post('/api/encounter/start', [], $this->token);
        self::assertResponseStatusCodeSame(400);

        $this->post($this->url('/end'), [], $this->token);
        self::assertNotNull($this->reload($this->encounter)->getEndedAt());
        self::assertSame('chill', $this->reload($this->game)->getAmbiance()); // the music follows the fight
        self::assertTrue($this->post('/api/encounter/start', [], $this->token)); // a new one can start
        self::assertSame('combat', $this->reload($this->game)->getAmbiance());
        self::assertStringStartsWith('Combat du ', $this->em->getRepository(Encounter::class)->findOneBy([], ['id' => \SortDirection::Descending])->getName());
    }

    public function testDeadPlayersStayOutOfFightsAndChat(): void
    {
        $this->post($this->url('/end'), [], $this->token);
        $this->post('/mj/player/dead/' . $this->bob->getId(), ['_token' => $this->token], $this->token);
        self::assertTrue($this->reload($this->bob)->isDead());

        $this->post('/api/encounter/start', [], $this->token);
        $this->encounter = $this->em->getRepository(Encounter::class)->findOneBy([], ['id' => \SortDirection::Descending]);
        $this->post($this->url('/players'), ['player' => $this->bob->getId()], $this->token);
        self::assertSame([$this->alice->getId()], array_values(array_filter(array_map(fn (Combatant $c) => $c->getPlayer()?->getId(), $this->combatants()))));

        $bobToken = $this->as($this->bob);
        self::assertSelectorExists('body.is-dead');
        $this->post('/api/chat/send', ['channel' => 0, 'body' => 'Je reviendrai'], $bobToken);
        self::assertResponseStatusCodeSame(403);

        $this->as($this->mj);
        self::assertCount(1, $this->client->request('GET', '/mj/dashboard')->filter('.player-card')); // Alice only
        $this->post('/mj/player/dead/' . $this->bob->getId(), ['_token' => $this->token], $this->token); // resurrected
        self::assertFalse($this->reload($this->bob)->isDead());
    }

    public function testMjFillsTheFightAndPlaysTheTurns(): void
    {
        $this->post($this->url('/players'), [], $this->token);
        $this->post($this->url('/pnj/' . $this->wolf->getId()), ['count' => 2], $this->token);
        $combatants = $this->combatants();
        self::assertCount(4, $combatants); // Alice, Bob and two wolves, not the MJ
        self::assertSame(0, \count(array_filter($combatants, fn (Combatant $c) => $c->getPlayer()?->getId() === $this->mj->getId())));

        $this->post($this->url('/players'), ['player' => $this->alice->getId()], $this->token);
        self::assertCount(4, $this->combatants()); // already in

        // initiative before the first round sorts the order
        $bob = $this->of($this->bob);
        $this->post('/api/combatant/' . $bob->getId() . '/initiative', ['value' => 99], $this->token);
        $first = $this->reload($this->encounter)->getCombatants()->first();
        self::assertSame($bob->getId(), $first->getId());

        $this->post($this->url('/next'), [], $this->token);
        $encounter = $this->reload($this->encounter);
        self::assertSame(1, $encounter->getRound());
        self::assertSame($bob->getId(), $encounter->getCurrent()->getId());
        self::assertTrue($this->post($this->url('/next'), ['expected' => $bob->getId()], $this->token));
        self::assertNotSame($bob->getId(), $this->reload($this->encounter)->getCurrent()->getId());
        $this->post($this->url('/previous'), [], $this->token);
        self::assertSame($bob->getId(), $this->reload($this->encounter)->getCurrent()->getId());

        // manual order
        $ids = array_reverse(array_map(fn (Combatant $c) => $c->getId(), $this->reload($this->encounter)->getCombatants()->toArray()));
        $this->post($this->url('/order'), ['ids' => implode(',', $ids)], $this->token);
        self::assertSame($ids, array_map(fn (Combatant $c) => $c->getId(), $this->reload($this->encounter)->getCombatants()->toArray()));
    }

    public function testHitPointsConditionsAndVisibility(): void
    {
        $this->post($this->url('/players'), [], $this->token);
        $this->post($this->url('/pnj/' . $this->wolf->getId()), ['count' => 1], $this->token);
        $wolf = $this->of(null);
        $alice = $this->of($this->alice);
        $bob = $this->of($this->bob);

        // MJ: damage and heal buttons, clamped between 0 and the max, logged
        self::assertSame(5, $this->post('/api/combatant/' . $wolf->getId() . '/hp', ['amount' => 3, 'sign' => -1], $this->token));
        self::assertSame(0, $this->post('/api/combatant/' . $wolf->getId() . '/hp', ['delta' => -50], $this->token));
        $last = fn () => $this->reload($this->encounter)->getLog()[0];
        self::assertSame('Loup : -8 PV (0/8)', $last()['text']); // back-to-back changes are summed into one line
        self::assertSame('Loup : -8 PV (À terre)', $last()['public']);
        self::assertSame(8, $this->post('/api/combatant/' . $wolf->getId() . '/hp', ['amount' => 99, 'sign' => 1], $this->token));
        self::assertSame('Début du combat', $last()['text']); // net 0 (the real +8, not the 99 asked): line gone
        $this->post('/api/combatant/' . $wolf->getId() . '/hp', ['delta' => -3], $this->token);

        // a player changes their own HP only; it lands on their sheet
        $aliceToken = $this->as($this->alice);
        self::assertSame(6, $this->post('/api/combatant/' . $alice->getId() . '/hp', ['delta' => -4], $aliceToken));
        self::assertSame(6, $this->reload($this->alice)->getPV());
        $this->post('/api/combatant/' . $bob->getId() . '/hp', ['delta' => -4], $aliceToken);
        self::assertResponseStatusCodeSame(403);
        // anyone puts a state of the game on a combatant they see, only the MJ takes one off
        $this->post('/api/combatant/' . $wolf->getId() . '/condition', ['state' => 'poison', 'rounds' => 3], $aliceToken);
        self::assertSame([['Empoisonné', 3]], array_map(fn ($c) => [$c['name'], $c['rounds']], $this->reload($wolf)->getConditions()));
        $this->post('/api/combatant/' . $wolf->getId() . '/condition', ['state' => 'nope'], $aliceToken);
        self::assertResponseStatusCodeSame(400);
        $this->post('/api/combatant/' . $wolf->getId() . '/condition/0/remove', [], $aliceToken);
        self::assertResponseStatusCodeSame(403);

        $this->token = $this->as($this->mj);
        $this->post('/api/combatant/' . $wolf->getId() . '/condition', ['name' => '  '], $this->token);
        self::assertResponseStatusCodeSame(400);
        $this->post('/api/combatant/' . $wolf->getId() . '/condition', ['name' => 'Empoisonné', 'rounds' => 2], $this->token);
        $this->post('/api/combatant/' . $wolf->getId() . '/condition', ['name' => 'À terre', 'rounds' => ''], $this->token);
        self::assertSame(['Empoisonné', 'Empoisonné', 'À terre'], array_column($this->reload($wolf)->getConditions(), 'name'));
        $this->post('/api/combatant/' . $wolf->getId() . '/condition/0/remove', [], $this->token);
        $this->post('/api/combatant/' . $wolf->getId() . '/condition/0/remove', [], $this->token);
        self::assertSame(['À terre'], array_column($this->reload($wolf)->getConditions(), 'name'));

        $this->post('/api/combatant/' . $wolf->getId() . '/hidden', [], $this->token);
        self::assertTrue($this->reload($wolf)->isHidden());
        $this->as($this->alice);
        self::assertStringNotContainsString('Loup', $this->client->request('GET', '/')->filter('[data-live=fight-order]')->text());

        // log: players read the PNJ's health state, not its HP, and nothing about a hidden combatant
        $this->token = $this->as($this->mj);
        $this->post('/api/combatant/' . $wolf->getId() . '/condition', ['name' => 'Invisible'], $this->token);
        $public = implode("\n", array_column($this->reload($this->encounter)->getPublicLog(), 'text'));
        self::assertStringContainsString('Loup : -3 PV (Blessé)', $public);
        self::assertStringNotContainsString('5/8', $public);
        self::assertStringNotContainsString('Invisible', $public);
        self::assertStringContainsString('Loup : Invisible', implode("\n", array_column($this->reload($this->encounter)->getLog(), 'text')));

        $this->as($this->alice);
        $history = $this->client->request('GET', '/fights')->filter('main')->text();
        self::assertStringContainsString('Embuscade', $history);
        self::assertStringNotContainsString('Invisible', $history);

        $this->token = $this->as($this->mj);
        $this->post('/api/combatant/' . $wolf->getId() . '/remove', [], $this->token);
        self::assertCount(2, $this->combatants());
    }

    public function testMjSetsUpStatesThatEndWithTheFight(): void
    {
        $this->client->request('POST', '/mj/rules/condition', ['_token' => $this->token, 'key' => '', 'name' => 'Maudit', 'icon' => 'magic',
            'color' => '#AA00FF', 'rounds' => 4, 'stats' => ['strength' => -5, 'intel' => ''], 'turn' => ['PV' => -1], 'slow' => 1]);
        self::assertResponseRedirects('/mj/rules/conditions');
        $states = $this->reload($this->game)->getConditions();
        $key = array_key_last($states);
        self::assertArrayNotHasKey('rounds', $states[$key]); // the length is given when the state is put on someone
        self::assertSame(['Maudit', 'magic', '#aa00ff', ['strength' => -5], ['PV' => -1], true], [$states[$key]['name'], $states[$key]['icon'], $states[$key]['color'], $states[$key]['stats'], $states[$key]['turn'], $states[$key]['slow']]);
        $this->client->request('GET', '/mj/rules/conditions');
        self::assertResponseIsSuccessful();

        $this->post($this->url('/players'), [], $this->token);
        $alice = $this->of($this->alice);
        $strength = $this->reload($this->alice)->getStrength();
        $this->post('/api/combatant/' . $alice->getId() . '/condition', ['state' => $key], $this->token);
        self::assertSame($strength - 5, $this->reload($this->alice)->getStrength());
        $this->as($this->alice);
        self::assertStringContainsString('Maudit', $this->client->request('GET', '/')->filter('[data-live=fight-order]')->text());

        $this->token = $this->as($this->mj);
        $this->post($this->url('/end'), [], $this->token);
        self::assertSame($strength, $this->reload($this->alice)->getStrength());

        $this->client->request('POST', '/mj/rules/condition', ['_token' => $this->token, 'key' => $key, 'delete' => 1]);
        self::assertArrayNotHasKey($key, $this->reload($this->game)->getConditions());
    }

    public function testPlayersCannotRunTheFight(): void
    {
        $token = $this->as($this->alice);
        foreach (['/players', '/next', '/previous', '/sort', '/end', '/delete'] as $path) {
            $this->post($this->url($path), [], $token);
            self::assertResponseStatusCodeSame(403, $path);
        }
        $this->post('/api/encounter/start', [], $token);
        self::assertResponseStatusCodeSame(403);
    }

    public function testMjDeletesAFightWithItsJournal(): void
    {
        $this->post($this->url('/players'), [], $this->token);
        $this->post($this->url('/next'), [], $this->token); // sets a current combatant
        self::assertTrue($this->post($this->url('/delete'), [], $this->token));
        $this->em->clear();
        self::assertNull($this->em->getRepository(Encounter::class)->findOneBy([]));
        self::assertSame(0, $this->em->getRepository(Combatant::class)->count([]));
        self::assertSame('chill', $this->reload($this->game)->getAmbiance()); // deleting the running fight stops its music
    }

    public function testPushSubscriptionsNeedHttpsAndAreKeptPerDevice(): void
    {
        $this->post('/api/push/subscribe', ['endpoint' => 'http://push.example/abc'], $this->token);
        self::assertResponseStatusCodeSame(400);

        $device = ['endpoint' => 'https://push.example/abc', 'p256dh' => 'key', 'auth' => 'secret'];
        self::assertTrue($this->post('/api/push/subscribe', $device, $this->token));
        self::assertTrue($this->post('/api/push/subscribe', $device, $this->as($this->alice))); // same phone, other account
        $subscriptions = $this->em->getRepository(\App\Entity\PushSubscription::class)->findAll();
        self::assertCount(1, $subscriptions);
        self::assertSame($this->alice->getId(), $subscriptions[0]->getPlayer()->getId());
    }
}
