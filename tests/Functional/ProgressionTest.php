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

        // creation: race and class bases plus the class level 1, on top of what the MJ gave (10 PV / 1 PC), with the race's ability
        $this->client->request('POST', '/mj/player/edit/' . $id, ['player_edit' => $this->sheet(['race' => 'Orc', 'class' => 'Guerrier'])]);
        self::assertResponseIsSuccessful();
        $alice = $this->reload($this->alice);
        self::assertSame([28, 28, 2], [$alice->getPVM(), $alice->getPV(), $alice->getPCM()]);
        self::assertSame(['charge', 'rage'], $this->refs($alice));
        self::assertSame(['creation'], array_keys($alice->getOpenSlots()));
        $token = $this->as($alice);

        // maxima and stats are the MJ's and the rules': the sheet doesn't take them from the player
        $crawler = $this->client->request('GET', '/character');
        self::assertCount(0, $crawler->filter('[name="player_edit[PVM]"]'));
        self::assertSelectorTextSame('[data-live=pv-max]', '28');

        // race, class and spec are the MJ's: shown as icons, sent anyway they don't move
        self::assertCount(0, $crawler->filter('[name="player_edit[class]"]'));
        self::assertCount(1, $crawler->filter('.wow-chip img[src="/wow/classicon_warrior.jpg"]'));
        $values = $crawler->filter('form.character-form')->form()->getPhpValues();
        $values['player_edit']['class'] = '';
        $values['player_edit']['race'] = '';
        $this->client->request('POST', '/character', $values);
        self::assertResponseIsSuccessful();
        self::assertSame(['Orc', 'Guerrier'], [$this->reload($this->alice)->getRace(), $this->reload($this->alice)->getClass()]);

        // levels 2 and 3: a choice between two bundles, applied at once and only once, points to share
        $mjToken = $this->as($this->mj);
        $this->post('/mj/level-up', [], $mjToken);
        $this->post('/mj/level-up', [], $mjToken);
        $token = $this->as($this->reload($this->alice));
        $crawler = $this->client->request('GET', '/character');
        self::assertCount(3, $crawler->filter('.level-slots form')); // with the creation points
        self::assertSelectorTextContains('.level-slots', 'Brute');
        self::assertSelectorExists('.level-slots input[name=social]');
        $this->post('/api/player/' . $id . '/pick', ['slot' => 'class:Guerrier:2:choose', 'option' => 1], $token);
        $this->post('/api/player/' . $id . '/pick', ['slot' => 'class:Guerrier:2:choose', 'option' => 0], $token);
        self::assertResponseStatusCodeSame(400);
        $this->post('/api/player/' . $id . '/pick', ['slot' => 'class:Guerrier:3:points', 'strength' => 2, 'intel' => 2], $token);
        self::assertResponseStatusCodeSame(400); // 4 points out of 3
        $this->post('/api/player/' . $id . '/pick', ['slot' => 'class:Guerrier:3:points', 'strength' => 2, 'social' => 1], $token);
        $alice = $this->reload($this->alice);
        self::assertSame([28, 25, 32, 1], [$alice->getPVM(), $alice->getSpeed(), $alice->getStrength(), $alice->getSocial()]);

        // level 4: the player picks the spec once, it joins with an ability to create, which waits for the MJ
        $this->post('/mj/level-up', [], $this->as($this->mj));
        $token = $this->as($this->reload($this->alice));
        $this->client->request('GET', '/inventory');
        self::assertAnySelectorTextContains('.choices-banner', 'Spécialisation à choisir');
        $this->post('/api/player/' . $id . '/pick', ['slot' => 'spec', 'spec' => 'Givre'], $token);
        self::assertResponseStatusCodeSame(400); // not a warrior spec
        $this->post('/api/player/' . $id . '/pick', ['slot' => 'spec', 'spec' => 'Armes'], $token);
        $this->post('/api/player/' . $id . '/pick', ['slot' => 'spec', 'spec' => 'Fureur'], $token);
        self::assertResponseStatusCodeSame(400); // once, then it's the MJ's
        $alice = $this->reload($this->alice);
        self::assertSame('Armes', $alice->getSpec());
        self::assertSame(28 + 2 + 3, $alice->getPVM()); // spec base + its level 4
        self::assertContains('execution', $this->refs($alice));
        $token = $this->as($alice);
        $this->post('/api/player/' . $id . '/pick', ['slot' => 'spec:Guerrier/Armes:4:create', 'type' => 'active', 'title' => 'Tourbillon'], $token);
        self::assertSame(Ability::ADD, $this->em->getRepository(Ability::class)->findOneBy(['title' => 'Tourbillon'])->getPending());
        self::assertSame(['creation'], array_keys($this->reload($this->alice)->getOpenSlots()));

        // leaving the class undoes what it gave and what was picked in it; the race stays
        $this->as($this->mj);
        $this->client->request('POST', '/mj/player/edit/' . $id, ['player_edit' => $this->sheet(['race' => 'Orc'], $this->reload($this->alice))]);
        $alice = $this->reload($this->alice);
        self::assertSame([14, 0, 30, 0], [$alice->getPVM(), $alice->getSpeed(), $alice->getStrength(), $alice->getSocial()]);
        self::assertSame(['rage'], $this->refs($alice));
        self::assertSame(['creation'], array_keys($alice->getPicks()));
    }

    public function testCreationPointsWaitForTheMjWhoCanChangeThem(): void
    {
        $id = $this->alice->getId();
        $token = $this->as($this->alice);
        $this->client->request('GET', '/inventory');
        self::assertAnySelectorTextContains('.choices-banner', '1 choix à faire');
        self::assertSelectorTextContains('[data-live=choices-badge]', '1');
        $this->client->request('GET', '/character');
        self::assertSelectorExists('form input[name=slot][value=creation]');
        foreach ([['total' => 80, 'strength' => 50, 'intel' => 30], ['total' => 60, 'strength' => 55, 'intel' => 5], ['total' => 60, 'strength' => 30]] as $wrong) {
            $this->post('/api/player/' . $id . '/pick', ['slot' => 'creation'] + $wrong, $token);
            self::assertResponseStatusCodeSame(400); // out of 30-70, over 50 in a stat, not the total
        }

        // a request: nothing on the sheet until the MJ accepts
        $this->post('/api/player/' . $id . '/pick', ['slot' => 'creation', 'total' => 60, 'strength' => 40, 'intel' => 15, 'social' => 5], $token);
        self::assertSame(0, $this->reload($this->alice)->getStrength());
        $this->client->request('GET', '/inventory');
        self::assertAnySelectorTextNotContains('.choices-banner', 'choix à faire'); // the MJ's turn now (race, class and job still to pick)
        $mjToken = $this->as($this->mj);
        self::assertSelectorTextContains('[data-live=requests-badge]', '1');
        $this->client->request('GET', '/mj/requests');
        self::assertSelectorTextContains('.requests', 'points de création');
        $this->post('/mj/requests/creation/' . $id . '/approve', [], $mjToken);
        $alice = $this->reload($this->alice);
        self::assertSame([40, 15, 5], [$alice->getStrength(), $alice->getIntel(), $alice->getSocial()]);

        // the player is done, the MJ can still change the share
        $token = $this->as($alice);
        $this->post('/api/player/' . $id . '/pick', ['slot' => 'creation', 'total' => 60, 'strength' => 20, 'intel' => 20, 'social' => 20], $token);
        self::assertResponseStatusCodeSame(400);
        $mjToken = $this->as($this->mj);
        $this->post('/api/player/' . $id . '/pick', ['slot' => 'creation', 'total' => 65, 'strength' => 30, 'intel' => 30, 'social' => 5], $mjToken);
        $alice = $this->reload($this->alice);
        self::assertSame([30, 30, 5], [$alice->getStrength(), $alice->getIntel(), $alice->getSocial()]);

        // refused: shared again
        $bobToken = $this->as($this->bob);
        $this->post('/api/player/' . $this->bob->getId() . '/pick', ['slot' => 'creation', 'total' => 30, 'strength' => 30], $bobToken);
        $this->post('/mj/requests/creation/' . $this->bob->getId() . '/reject', [], $this->as($this->mj));
        $bob = $this->reload($this->bob);
        self::assertSame(0, $bob->getStrength());
        self::assertSame(['creation'], array_keys($bob->getOpenSlots()));
    }

    public function testMjChangesTheBaseShareOfACharacterMadeBeforeTheCreationPoints(): void
    {
        $alice = $this->reload($this->alice);
        $alice->removePick('creation');
        $alice->setStrength(55)->setIntel(30);
        $this->em->flush();

        $mjToken = $this->as($this->mj);
        $this->client->request('GET', '/mj/player/edit/' . $alice->getId());
        self::assertSame('55', $this->client->getCrawler()->filter('input[name=strength]')->attr('value')); // what the stats hold
        $this->post('/api/player/' . $alice->getId() . '/pick', ['slot' => 'creation', 'strength' => 60, 'intel' => 30, 'social' => 40], $mjToken);
        self::assertResponseIsSuccessful(); // no limit for the MJ
        $alice = $this->reload($this->alice);
        self::assertSame([60, 30, 40], [$alice->getStrength(), $alice->getIntel(), $alice->getSocial()]);
    }

    /** A new character joining a group already at SPEC_LEVEL picks its race, then its class, then its spec, each once */
    public function testPlayerPicksRaceClassAndSpecOnce(): void
    {
        while ($this->game->getLevel() < Rules::SPEC_LEVEL) {
            $this->game->levelUp();
        }
        $this->em->flush();
        $this->as($this->alice);
        $send = function (array $values): void {
            $form = $this->client->request('GET', '/character')->filter('form.character-form')->form();
            $this->client->request('POST', '/character', ['player_edit' => array_merge($form->getPhpValues()['player_edit'], $values)]);
            self::assertResponseIsSuccessful();
        };
        $send(['race' => 'Orc']);
        $send(['race' => 'Humain', 'class' => 'Guerrier']);
        $send(['class' => 'Mage', 'spec' => 'Armes']);
        $send(['spec' => 'Fureur']);
        $alice = $this->reload($this->alice);
        self::assertSame(['Orc', 'Guerrier', 'Armes'], [$alice->getRace(), $alice->getClass(), $alice->getSpec()]);
        self::assertCount(0, $this->client->request('GET', '/character')->filter('.wow-chips select[data-wow]'));
    }

    /** The sheet form as the autosave sends it */
    public function testSheetResourcesStayBetweenZeroAndTheMax(): void
    {
        $this->as($this->mj);
        $this->client->request('POST', '/mj/player/edit/' . $this->alice->getId(), ['player_edit' => $this->sheet(['PV' => 99, 'PC' => -4])]);
        self::assertResponseIsSuccessful();
        $alice = $this->reload($this->alice);
        self::assertSame([10, 0], [$alice->getPV(), $alice->getPC()]);
    }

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
