<?php

namespace App\Tests\Functional;

use App\DataClass\Rules;
use App\Entity\Ability;
use App\Entity\Player;
use App\Tests\Service\RulesTest;

class ProgressionTest extends TableTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Rules::use(RulesTest::sample());
    }

    protected function tearDown(): void
    {
        Rules::use(null);
        parent::tearDown();
    }

    public function testRaceClassLevelsAndChoices(): void
    {
        $id = $this->alice->getId();
        $mjToken = $this->as($this->mj);

        // creation: race + class give their level 1 on top of the base 10 PV / 1 PC
        $this->client->request('POST', '/mj/player/edit/' . $id, ['player_edit' => $this->sheet(['race' => 'Orc', 'class' => 'Guerrier'])]);
        self::assertResponseIsSuccessful();
        $alice = $this->reload($this->alice);
        self::assertSame([18, 18, 2], [$alice->getPVM(), $alice->getPV(), $alice->getPCM()]);
        self::assertSame(['charge', 'rage'], $this->refs($alice));
        self::assertSame(['race:Orc:1:choose'], array_keys($alice->getOpenSlots()));

        // the player picks the stat option of the race: applied at once
        $token = $this->as($alice);
        $this->post('/api/player/' . $id . '/pick', ['slot' => 'race:Orc:1:choose', 'option' => 1], $token);
        self::assertSame(15, $this->reload($this->alice)->getPerception());
        $this->post('/api/player/' . $id . '/pick', ['slot' => 'race:Orc:1:choose', 'option' => 0], $token);
        self::assertResponseStatusCodeSame(400); // made already

        // levels 2 to 4: automatic gains, a choice, points to share, the spec from 4 with an ability to create
        $mjToken = $this->as($this->mj);
        foreach ([2, 3] as $level) {
            $this->post('/mj/level-up', [], $mjToken);
        }
        $token = $this->as($this->reload($this->alice));
        $crawler = $this->client->request('GET', '/character');
        self::assertCount(2, $crawler->filter('.level-slots form'));
        self::assertSelectorTextContains('.level-slots', '+3 PV max, +5 Initiative');
        self::assertSelectorExists('.level-slots input[name=social]');
        $this->post('/api/player/' . $id . '/pick', ['slot' => 'class:Guerrier:2:choose', 'option' => 2], $token);
        $this->post('/api/player/' . $id . '/pick', ['slot' => 'class:Guerrier:3:points', 'strength' => 2, 'intel' => 2], $token);
        self::assertResponseStatusCodeSame(400); // 4 points out of 3
        $this->post('/api/player/' . $id . '/pick', ['slot' => 'class:Guerrier:3:points', 'strength' => 2, 'social' => 1], $token);
        $alice = $this->reload($this->alice);
        self::assertSame([18 + 3 + 2, 15, 12, 11], [$alice->getPVM(), $alice->getSpeed(), $alice->getStrength(), $alice->getSocial()]);

        $this->post('/mj/level-up', [], $this->as($this->mj));
        $this->client->request('POST', '/mj/player/edit/' . $id, ['player_edit' => $this->sheet(['race' => 'Orc', 'class' => 'Guerrier', 'spec' => 'Armes'], $this->reload($this->alice))]);
        $alice = $this->reload($this->alice);
        self::assertSame(26, $alice->getPVM());
        self::assertContains('execution', $this->refs($alice));

        $token = $this->as($alice);
        $this->post('/api/player/' . $id . '/pick', ['slot' => 'spec:Guerrier/Armes:4:create', 'type' => 'active', 'title' => 'Tourbillon'], $token);
        $created = $this->em->getRepository(Ability::class)->findOneBy(['title' => 'Tourbillon']);
        self::assertSame(Ability::ADD, $created->getPending()); // waits for the MJ
        self::assertSame([], $this->reload($this->alice)->getOpenSlots());

        // leaving the class undoes what it gave and what was picked in it; the race stays
        $this->as($this->mj);
        $this->client->request('POST', '/mj/player/edit/' . $id, ['player_edit' => $this->sheet(['race' => 'Orc'], $this->reload($this->alice))]);
        $alice = $this->reload($this->alice);
        self::assertSame([12, 10, 10, 10, 15], [$alice->getPVM(), $alice->getSpeed(), $alice->getStrength(), $alice->getSocial(), $alice->getPerception()]);
        self::assertSame(['rage'], $this->refs($alice));
        self::assertSame(['race:Orc:1:choose'], array_keys($alice->getPicks()));
    }

    /** The sheet form as the autosave sends it */
    private function sheet(array $values, ?Player $player = null): array
    {
        $player ??= $this->alice;
        $crawler = $this->client->request('GET', '/mj/player/edit/' . $player->getId());
        $form = $crawler->filter('form.character-form')->form();
        $data = $form->getPhpValues()['player_edit'];
        unset($data['spec']);
        return array_merge($data, ['race' => '', 'class' => ''], $values);
    }

    private function refs(Player $player): array
    {
        $refs = array_filter(array_map(fn (Ability $a) => $a->getRef(), $player->getAllAbilities()));
        sort($refs);
        return $refs;
    }
}
