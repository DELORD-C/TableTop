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
        $this->game->setRules(new Rules(...RulesTest::sample()));
        $this->em->flush();
    }

    public function testRaceClassLevelsAndChoices(): void
    {
        $id = $this->alice->getId();
        $this->as($this->mj);

        // creation: race and class bases plus the class level 1, on top of what the MJ gave (10 PV / 1 PC); the race asks to choose
        $this->client->request('POST', '/mj/player/edit/' . $id, ['player_edit' => $this->sheet(['race' => 'Orc', 'class' => 'Guerrier'])]);
        self::assertResponseIsSuccessful();
        $alice = $this->reload($this->alice);
        self::assertSame([28, 28, 2], [$alice->getPVM(), $alice->getPV(), $alice->getPCM()]);
        self::assertSame(['charge'], $this->refs($alice));
        self::assertSame(['race:Orc:1:choose'], array_keys($alice->getOpenSlots()));

        // the player picks the second choice of the race: applied at once, only once
        $token = $this->as($alice);
        $this->post('/api/player/' . $id . '/pick', ['slot' => 'race:Orc:1:choose', 'option' => 1], $token);
        self::assertSame(5, $this->reload($this->alice)->getPerception());
        $this->post('/api/player/' . $id . '/pick', ['slot' => 'race:Orc:1:choose', 'option' => 0], $token);
        self::assertResponseStatusCodeSame(400);

        // maxima and stats are the MJ's and the rules': the sheet doesn't take them from the player
        $crawler = $this->client->request('GET', '/character');
        self::assertSame('disabled', $crawler->filter('[name="player_edit[PVM]"]')->attr('disabled'));

        // levels 2 and 3: a choice between two bundles, points to share
        $mjToken = $this->as($this->mj);
        $this->post('/mj/level-up', [], $mjToken);
        $this->post('/mj/level-up', [], $mjToken);
        $token = $this->as($this->reload($this->alice));
        $crawler = $this->client->request('GET', '/character');
        self::assertCount(2, $crawler->filter('.level-slots form'));
        self::assertSelectorTextContains('.level-slots', 'Brute');
        self::assertSelectorExists('.level-slots input[name=social]');
        $this->post('/api/player/' . $id . '/pick', ['slot' => 'class:Guerrier:2:choose', 'option' => 1], $token);
        $this->post('/api/player/' . $id . '/pick', ['slot' => 'class:Guerrier:3:points', 'strength' => 2, 'intel' => 2], $token);
        self::assertResponseStatusCodeSame(400); // 4 points out of 3
        $this->post('/api/player/' . $id . '/pick', ['slot' => 'class:Guerrier:3:points', 'strength' => 2, 'social' => 1], $token);
        $alice = $this->reload($this->alice);
        self::assertSame([28, 25, 32, 1], [$alice->getPVM(), $alice->getSpeed(), $alice->getStrength(), $alice->getSocial()]);

        // level 4: the spec joins with an ability to create, which waits for the MJ
        $this->post('/mj/level-up', [], $this->as($this->mj));
        $this->client->request('POST', '/mj/player/edit/' . $id, ['player_edit' => $this->sheet(['race' => 'Orc', 'class' => 'Guerrier', 'spec' => 'Armes'], $this->reload($this->alice))]);
        $alice = $this->reload($this->alice);
        self::assertSame(28 + 2 + 3, $alice->getPVM()); // spec base + its level 4
        self::assertContains('execution', $this->refs($alice));
        $token = $this->as($alice);
        $this->post('/api/player/' . $id . '/pick', ['slot' => 'spec:Guerrier/Armes:4:create', 'type' => 'active', 'title' => 'Tourbillon'], $token);
        self::assertSame(Ability::ADD, $this->em->getRepository(Ability::class)->findOneBy(['title' => 'Tourbillon'])->getPending());
        self::assertSame([], $this->reload($this->alice)->getOpenSlots());

        // leaving the class undoes what it gave and what was picked in it; the race stays
        $this->as($this->mj);
        $this->client->request('POST', '/mj/player/edit/' . $id, ['player_edit' => $this->sheet(['race' => 'Orc'], $this->reload($this->alice))]);
        $alice = $this->reload($this->alice);
        self::assertSame([14, 0, 30, 0, 5], [$alice->getPVM(), $alice->getSpeed(), $alice->getStrength(), $alice->getSocial(), $alice->getPerception()]);
        self::assertSame([], $this->refs($alice));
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
