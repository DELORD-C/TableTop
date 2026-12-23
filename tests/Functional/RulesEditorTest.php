<?php

namespace App\Tests\Functional;

use App\DataClass\Rules;
use App\Entity\Ability;
use App\Entity\Game;
use App\Tests\Service\RulesTest;

class RulesEditorTest extends TableTestCase
{
    public function testMjWritesLevelsAndCharactersFollow(): void
    {
        $this->game->setRules(new Rules(...RulesTest::sample()));
        $this->alice->setRace('Orc')->setClass('Guerrier')->setPVM(28); // 10 by hand + race 4 + class 8 + class level 1 6
        $this->em->flush();
        $token = $this->as($this->mj);

        $this->client->request('GET', '/mj/rules');
        self::assertSelectorTextContains('.rules', 'Guerrier');
        $crawler = $this->client->request('GET', '/mj/rules/source?s=class:Guerrier');
        self::assertCount(3, $crawler->filter('form[id^=level-]'));
        self::assertSelectorNotExists('button:contains("Ajouter le niveau 4")'); // a class stops at 3

        // a new ability, given by level 1 of the class with +4 PV max more: Alice gets both at once
        $this->client->request('POST', '/mj/rules/ability', ['_token' => $token, 'key' => '', 'type' => 'active', 'title' => 'Peau de pierre', 'description' => '-1 dégât subi',
            'effects' => ['PC' => 1, 'daily' => 1, 'dmgDice' => '']]);
        self::assertSame(['active', 'Peau de pierre', '-1 dégât subi', ['PC' => 1, 'daily' => 1]], $this->rules()->toArray()['abilities']['peau-de-pierre']);
        $this->client->request('POST', '/mj/rules/level', ['_token' => $token, 's' => 'class:Guerrier', 'level' => 1,
            'choices' => [['label' => '', 'stats' => ['PVM' => 10, 'PCM' => 1, 'speed' => ''], 'grant' => ['charge', 'peau-de-pierre'], 'points' => '', 'create' => '']]]);
        self::assertEquals([['stats' => ['PVM' => 10, 'PCM' => 1], 'grant' => ['charge', 'peau-de-pierre']]], $this->rules()->source('class:Guerrier')['levels'][1]);
        $alice = $this->reload($this->alice);
        self::assertSame(32, $alice->getPVM());
        self::assertSame(['charge', 'peau-de-pierre', 'rage'], $this->refs($alice));
        self::assertSame(['PC' => 1, 'daily' => 1], $this->em->getRepository(Ability::class)->findOneBy(['ref' => 'peau-de-pierre'])->getEffects());

        // "Ajouter un choix" turns the level into a choice: what it gave waits for the player's pick
        $this->client->request('POST', '/mj/rules/level', ['_token' => $token, 's' => 'class:Guerrier', 'level' => 1, 'add' => 1,
            'choices' => [['stats' => ['PVM' => 10], 'grant' => ['charge']]]]);
        self::assertEquals([['stats' => ['PVM' => 10], 'grant' => ['charge']], []], $this->rules()->source('class:Guerrier')['levels'][1]);
        self::assertSame(22, $this->reload($this->alice)->getPVM());
        self::assertContains('class:Guerrier:1:choose', array_keys($this->reload($this->alice)->getOpenSlots()));
        $this->client->request('POST', '/mj/rules/level', ['_token' => $token, 's' => 'class:Guerrier', 'level' => 1, 'remove' => 1,
            'choices' => [['stats' => ['PVM' => 10], 'grant' => ['charge']], ['label' => 'Vide']]]);
        self::assertSame(32, $this->reload($this->alice)->getPVM());

        // base stats of the class
        // a race: base abilities instead of levels
        $this->client->request('POST', '/mj/rules/stats', ['_token' => $token, 's' => 'race:Orc', 'stats' => ['PVM' => 4, 'strength' => 30], 'grant' => ['peau-de-pierre']]);
        self::assertSame(['charge', 'peau-de-pierre'], $this->refs($this->reload($this->alice)));
        $this->client->request('POST', '/mj/rules/level', ['_token' => $token, 's' => 'race:Orc', 'level' => 1]);
        self::assertArrayNotHasKey('levels', $this->rules()->source('race:Orc'));
        $this->client->request('POST', '/mj/rules/stats', ['_token' => $token, 's' => 'race:Orc', 'stats' => ['PVM' => 4, 'strength' => 30], 'grant' => ['rage']]);

        $this->client->request('POST', '/mj/rules/stats', ['_token' => $token, 's' => 'class:Guerrier', 'stats' => ['PVM' => 12, 'speed' => 20, 'intel' => '']]);
        self::assertSame(['PVM' => 12, 'speed' => 20], $this->rules()->source('class:Guerrier')['stats']);
        self::assertSame(36, $this->reload($this->alice)->getPVM());

        // the catalog text follows on the sheets
        $this->client->request('POST', '/mj/rules/level', ['_token' => $token, 's' => 'class:Guerrier', 'level' => 1,
            'choices' => [['stats' => ['PVM' => 10], 'grant' => ['charge', 'peau-de-pierre']]]]);
        $this->client->request('POST', '/mj/rules/ability', ['_token' => $token, 'key' => 'peau-de-pierre', 'type' => 'active', 'title' => 'Peau de granit', 'description' => '-2']);
        self::assertSame(1, $this->em->getRepository(Ability::class)->count(['title' => 'Peau de granit']));

        // an ability still used can't go
        $this->client->request('POST', '/mj/rules/ability', ['_token' => $token, 'key' => 'peau-de-pierre', 'delete' => 1]);
        self::assertArrayHasKey('peau-de-pierre', $this->rules()->toArray()['abilities']);

        // a new level starts with one empty choice; deleting a level takes back what it gave
        $this->client->request('POST', '/mj/rules/level', ['_token' => $token, 's' => 'spec:Guerrier/Armes', 'level' => 5]);
        self::assertSame([[]], $this->rules()->source('spec:Guerrier/Armes')['levels'][5]);
        $this->client->request('POST', '/mj/rules/level/delete?s=class:Guerrier&level=1', ['_token' => $token]);
        $alice = $this->reload($this->alice);
        self::assertSame(26, $alice->getPVM());
        self::assertSame(['rage'], $this->refs($alice)); // the race's stays

        // players stay out
        $this->as($this->alice);
        $this->client->request('GET', '/mj/rules');
        self::assertResponseStatusCodeSame(403);
    }

    private function refs(\App\Entity\Player $player): array
    {
        $refs = array_values(array_filter(array_map(fn (Ability $a) => $a->getRef(), $player->getAllAbilities())));
        sort($refs);
        return $refs;
    }

    private function rules(): Rules
    {
        $this->em->clear();
        return $this->em->find(Game::class, $this->game->getId())->getRules();
    }
}
