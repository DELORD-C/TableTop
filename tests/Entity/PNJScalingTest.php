<?php

namespace App\Tests\Entity;

use App\Entity\PNJ;
use PHPUnit\Framework\TestCase;

class PNJScalingTest extends TestCase
{
    public function testTheBestiaryIsLevelOneAndFightsScaleItToTheGroup(): void
    {
        $pnj = (new PNJ())->setPVM(20)->setHit(50)->setDmgFixed(2);

        self::assertSame([20, 50, 2], [$pnj->scaledPVM(1), $pnj->scaledHit(1), $pnj->scaledDmgFixed(1)]);
        self::assertSame([35, 56, 3], [$pnj->scaledPVM(4), $pnj->scaledHit(4), $pnj->scaledDmgFixed(4)]);
        self::assertSame([65, 78, 52, 39], [$pnj->scaledPVM(10), $pnj->scaledPVM(10, 5), $pnj->scaledPVM(10, 3), $pnj->scaledPVM(10, 1)]); // 4 characters is the reference, x0.6 at least
        self::assertSame(95, $pnj->setHit(90)->scaledHit(10));

        $pnj->setNote('Tous les 3 rounds : 1d6+N à tous. Charge : 2d6+4+N. Appelle 1d2 loups.');
        self::assertSame('Tous les 3 rounds : 1d6 à tous. Charge : 2d6+4. Appelle 1d2 loups.', $pnj->scaledNote(1));
        self::assertSame('Tous les 3 rounds : 1d6+4 à tous. Charge : 2d6+8. Appelle 1d2 loups.', $pnj->scaledNote(10));
    }
}
