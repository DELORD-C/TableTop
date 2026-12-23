<?php

namespace App\Tests\Service;

use App\DataClass\Wow;
use PHPUnit\Framework\TestCase;

class WowTest extends TestCase
{
    public function testCombinations(): void
    {
        $this->assertTrue(Wow::isValid('Tauren', 'Druide', 'Gardien'));
        $this->assertTrue(Wow::isValid(null, null, null));
        $this->assertFalse(Wow::isValid('Humain', 'Druide', null));
        $this->assertFalse(Wow::isValid('Tauren', 'Druide', 'Feu'));
        $this->assertSame(['Chasseur', 'Démoniste', 'Évocateur', 'Guerrier', 'Mage', 'Prêtre', 'Voleur'], Wow::classesByRace()['Dracthyr']);
    }
}
