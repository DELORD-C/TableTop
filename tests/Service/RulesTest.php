<?php

namespace App\Tests\Service;

use App\DataClass\Rules;
use PHPUnit\Framework\TestCase;

class RulesTest extends TestCase
{
    /** The files of data/rules/ must hold together: run it after every edit of them (vendor/bin/phpunit --filter RulesTest) */
    public function testDataFiles(): void
    {
        $this->assertSame([], Rules::get()->errors());
    }

    public function testRewardsAddUpLevelByLevel(): void
    {
        $rules = self::sample();
        $this->assertSame([], $rules->errors());
        $this->assertTrue($rules->isValid('Orc', 'Guerrier', 'Armes'));
        $this->assertFalse($rules->isValid('Orc', 'Guerrier', 'Feu'));
        $this->assertFalse($rules->isValid('Elfe', null, null));

        $this->assertSame(['PVM' => 8, 'PMM' => 0, 'PCM' => 1, 'strength' => 0, 'intel' => 0, 'social' => 0, 'perception' => 0, 'speed' => 0], $rules->stats('Orc', 'Guerrier', 'Armes', 1));
        // the spec counts from level 4 only
        $this->assertSame(10, $rules->stats('Orc', 'Guerrier', 'Armes', 3)['PVM']);
        $this->assertSame(13, $rules->stats('Orc', 'Guerrier', 'Armes', 4)['PVM']);
        $this->assertSame(['rage', 'charge'], $rules->grants('Orc', 'Guerrier', 'Armes', 3));
        $this->assertSame(['race:Orc:1:choose', 'class:Guerrier:2:choose', 'class:Guerrier:3:points', 'spec:Guerrier/Armes:4:create'], array_keys($rules->slots('Orc', 'Guerrier', 'Armes', 4)));
        $this->assertSame(['title' => '+3 PV max, +5 Initiative', 'description' => ''], $rules->describe(['PVM' => 3, 'speed' => 5]));

        $broken = new Rules([], ['Mage' => ['levels' => [1 => ['grant' => ['nope'], 'choose' => ['x'], 'stats' => ['mana' => 1]]], 'specs' => ['Feu' => ['levels' => [2 => []]]]]], []);
        $this->assertCount(5, $broken->errors());
    }

    public static function sample(): Rules
    {
        return new Rules(
            ['Horde' => ['Orc' => ['classes' => ['Guerrier'], 'levels' => [1 => ['stats' => ['PVM' => 2], 'grant' => ['rage'], 'choose' => ['vision', ['perception' => 5]]]]]]],
            ['Guerrier' => [
                'levels' => [
                    1 => ['stats' => ['PVM' => 6, 'PCM' => 1], 'grant' => ['charge']],
                    2 => ['choose' => ['frappe', 'cri', ['PVM' => 3, 'speed' => 5]]],
                    3 => ['points' => 3, 'stats' => ['PVM' => 2]],
                ],
                'specs' => ['Armes' => ['levels' => [4 => ['stats' => ['PVM' => 3], 'grant' => ['execution'], 'create' => 1]]]],
            ]],
            array_fill_keys(['rage', 'vision', 'charge', 'frappe', 'cri', 'execution'], ['active', 'T', 'D']),
        );
    }
}
