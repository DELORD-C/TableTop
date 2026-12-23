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
        self::assertSame([29, 56, 3], [$pnj->scaledPVM(4), $pnj->scaledHit(4), $pnj->scaledDmgFixed(4)]);
        self::assertSame(95, $pnj->setHit(90)->scaledHit(10));
    }
}
