<?php

namespace App\Tests\Service;

use App\DataClass\Rules;
use PHPUnit\Framework\TestCase;

class RulesTest extends TestCase
{
    /** The default files of data/rules/ must hold together */
    public function testDataFiles(): void
    {
        $this->assertSame([], Rules::get()->errors());
    }

    public function testChoicesAddUpLevelByLevel(): void
    {
        $rules = new Rules(...self::sample());
        $this->assertSame([], $rules->errors());
        $this->assertTrue($rules->isValid('Orc', 'Guerrier', 'Armes'));
        $this->assertFalse($rules->isValid('Orc', 'Guerrier', 'Feu'));
        $this->assertFalse($rules->isValid('Elfe', null, null));

        // level 1: the bases of race (with its abilities) and class (not the spec yet), the class level applies at once
        $gives = $rules->gives('Orc', 'Guerrier', 'Armes', 1);
        $this->assertSame(['PVM' => 4 + 8 + 6, 'PMM' => 0, 'PCM' => 1, 'strength' => 30, 'intel' => 0, 'social' => 0, 'perception' => 0, 'speed' => 20], $gives['stats']);
        $this->assertSame(['rage', 'charge'], $gives['grant']);
        $this->assertSame([], $gives['slots']);

        // picks fill the slots; the spec counts from level 4 only
        $picks = ['class:Guerrier:2:choose' => 0, 'class:Guerrier:3:points' => ['strength' => 2, 'social' => 1], 'old:slot' => 3];
        $gives = $rules->gives('Orc', 'Guerrier', 'Armes', 3, $picks);
        $this->assertSame([18 + 3, 32, 1], [$gives['stats']['PVM'], $gives['stats']['strength'], $gives['stats']['social']]);
        $this->assertSame(['rage', 'charge', 'frappe'], $gives['grant']);
        $this->assertSame([], $gives['slots']);
        $this->assertSame(['class:Guerrier:2:choose', 'class:Guerrier:3:points'], $gives['used']);
        $gives = $rules->gives('Orc', 'Guerrier', 'Armes', 4, $picks);
        $this->assertSame(21 + 2 + 3, $gives['stats']['PVM']); // spec base + its level 4
        $this->assertSame(['spec:Guerrier/Armes:4:create'], array_keys($gives['slots']));

        // base abilities: the class's basic attack, replaced by the spec's from level 4
        $based = $rules->withGrant('class:Guerrier', ['frappe'])->withGrant('spec:Guerrier/Armes', ['execution']);
        $this->assertSame(['rage', 'frappe', 'charge'], $based->gives('Orc', 'Guerrier', 'Armes', 1)['grant']);
        $this->assertSame(['rage', 'execution', 'charge'], $based->gives('Orc', 'Guerrier', 'Armes', 4)['grant']); // the spec's replaces it
        $this->assertSame(['rage', 'frappe', 'charge'], $based->gives('Orc', 'Guerrier', null, 4)['grant']); // no spec yet: the class's stays

        $this->assertSame(['title' => 'Vif', 'abilities' => [], 'lines' => ['+5 Initiative, +2 Perception']], $rules->describe(['label' => 'Vif', 'stats' => ['speed' => 5, 'perception' => 2]]));
        $this->assertSame('T …', $rules->describe(['grant' => ['frappe'], 'points' => 2])['title']);

        $broken = new Rules([], ['Mage' => ['levels' => [1 => [['grant' => ['nope'], 'stats' => ['mana' => 1], 'oops' => 1]]], 'specs' => ['Feu' => ['levels' => [2 => [[]]]]]]], []);
        $this->assertCount(4, $broken->errors());
        $this->assertNotSame([], $rules->withLevels('class:Guerrier', [4 => [[]]])->errors()); // a class stops at 3

        $this->assertSame(['PVM' => 1], $rules->withStats('race:Orc', ['PVM' => 1])->source('race:Orc')['stats']);
        $this->assertArrayNotHasKey('levels', $rules->withLevels('race:Orc', [1 => [[]]])->source('race:Orc')); // races have no levels
        $this->assertNotSame([], $rules->withGrant('race:Orc', ['nope'])->errors());
        $edited = $rules->withLevels('spec:Guerrier/Armes', [5 => [['points' => 2]]]);
        $stored = new Rules(...json_decode(json_encode($edited->toArray()), true));
        $this->assertSame([5 => [['points' => 2]]], $stored->source('spec:Guerrier/Armes')['levels']);
    }

    /** @return array{races: array, classes: array, abilities: array} */
    public static function sample(): array
    {
        return [
            'races' => ['Horde' => ['Orc' => ['classes' => ['Guerrier'], 'stats' => ['PVM' => 4, 'strength' => 30], 'grant' => ['rage']]]],
            'classes' => ['Guerrier' => [
                'stats' => ['PVM' => 8, 'speed' => 20],
                'levels' => [
                    1 => [['stats' => ['PVM' => 6, 'PCM' => 1], 'grant' => ['charge']]],
                    2 => [['label' => 'Brute', 'stats' => ['PVM' => 3], 'grant' => ['frappe']], ['label' => 'Vif', 'stats' => ['speed' => 5]]],
                    3 => [['points' => 3]],
                ],
                'specs' => ['Armes' => ['stats' => ['PVM' => 2], 'levels' => [4 => [['stats' => ['PVM' => 3], 'grant' => ['execution'], 'create' => 1]]]]],
            ]],
            'abilities' => array_fill_keys(['rage', 'charge', 'frappe', 'execution'], ['active', 'T', 'D']),
        ];
    }
}
