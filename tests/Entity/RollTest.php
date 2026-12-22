<?php

namespace App\Tests\Entity;

use App\Entity\Player;
use App\Entity\Roll;
use PHPUnit\Framework\TestCase;

class RollTest extends TestCase
{
    public function testD100IsDrawnAsTensAndUnits(): void
    {
        self::assertSame('2d100+2d10@40,0,1,0', $this->notation([[100, [41, 100]]]));
        self::assertSame('1d100+1d10@0,5', $this->notation([[100, [5]]]));
        self::assertSame('1d100+1d10@10,0', $this->notation([[100, [10]]]));
    }

    public function testDiceTheBoxCannotDrawAreLeftOut(): void
    {
        self::assertSame('2d6@3,5', $this->notation([[6, [3, 5]], [3, [2]]]));
        self::assertSame('', $this->notation([[7, [4]]]));
    }

    /** @param list<array{int, list<int>}> $groups faces, values */
    private function notation(array $groups): string
    {
        $detail = array_map(fn ($g) => ['sign' => 1, 'count' => \count($g[1]), 'faces' => $g[0], 'values' => $g[1], 'kept' => array_fill(0, \count($g[1]), true)], $groups);
        return (new Roll(new Player(), ['formula' => 'x', 'total' => 0, 'groups' => $detail]))->getNotation();
    }
}
