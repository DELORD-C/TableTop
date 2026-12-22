<?php

namespace App\Tests\Service;

use App\Service\DiceRoller;
use PHPUnit\Framework\TestCase;

class DiceRollerTest extends TestCase
{
    /** Dice return the values of the list in order. */
    private function roller(array $values): DiceRoller
    {
        return new DiceRoller(function (int $min, int $max) use (&$values) {
            $value = array_shift($values);
            self::assertGreaterThanOrEqual($min, $value);
            self::assertLessThanOrEqual($max, $value);
            return $value;
        });
    }

    public function testFormulas(): void
    {
        self::assertSame(11, $this->roller([3, 5])->roll('2d6+3')['total']);
        self::assertSame(19, $this->roller([20])->roll('d20 - 1')['total']);
        self::assertSame(42, $this->roller([42])->roll('1d100')['total']);
        self::assertSame(7, $this->roller([4, 1])->roll('1d6+1d4+2')['total']);
        self::assertSame(1, $this->roller([6, 5])->roll('1d6-1d6')['total']);
    }

    public function testKeep(): void
    {
        $roll = $this->roller([2, 6, 1, 5])->roll('4d6kh3');
        self::assertSame(13, $roll['total']);
        self::assertSame([true, true, false, true], $roll['groups'][0]['kept']);
        self::assertSame(3, $this->roller([18, 3])->roll('2d20kl1')['total']);
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('invalid')]
    public function testInvalid(string $formula): void
    {
        $this->expectException(\InvalidArgumentException::class);
        (new DiceRoller())->roll($formula);
    }

    public static function invalid(): array
    {
        return [[''], ['abc'], ['2d'], ['1d1'], ['100d6'], ['2d6 3'], ['1d6+'], ['d6;drop']];
    }
}
