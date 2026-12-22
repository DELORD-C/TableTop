<?php

namespace App\Service;

/**
 * Rolls a dice formula server side: "2d6+3", "1d100", "d20-1", "4d6kh3" (keep the 3 highest), "2d20kl1".
 * Returns the total and every die, so the client can replay the exact values in 3D.
 */
class DiceRoller
{
    private const TERM = '/([+-])?\s*(?:(\d*)d(\d+)(?:k([hl]?)(\d+))?|(\d+))/A';

    /** @var \Closure(int, int): int */
    private \Closure $random;

    public function __construct(?\Closure $random = null)
    {
        $this->random = $random ?? random_int(...);
    }

    /**
     * @return array{formula: string, total: int, groups: list<array{sign: int, count: int, faces: int, values: list<int>, kept: list<bool>}>, modifier: int}
     */
    public function roll(string $formula): array
    {
        if (preg_match('/\d\s+\d/', $formula)) {
            throw new \InvalidArgumentException('Formule invalide : ' . $formula);
        }
        $formula = strtolower(preg_replace('/\s+/', '', $formula));
        if ($formula === '' || \strlen($formula) > 40) {
            throw new \InvalidArgumentException('Formule invalide');
        }

        $groups = [];
        $modifier = 0;
        $total = 0;
        $offset = 0;
        while ($offset < \strlen($formula)) {
            if (!preg_match(self::TERM, $formula, $m, 0, $offset) || ($offset > 0 && ($m[1] ?? '') === '')) {
                throw new \InvalidArgumentException('Formule invalide : ' . $formula);
            }
            $offset += \strlen($m[0]);
            $sign = ($m[1] ?? '') === '-' ? -1 : 1;

            if (isset($m[6]) && $m[6] !== '') {
                $modifier += $sign * (int) $m[6];
                continue;
            }

            $count = $m[2] === '' ? 1 : (int) $m[2];
            $faces = (int) $m[3];
            if ($count < 1 || $count > 50 || $faces < 2 || $faces > 1000 || \count($groups) >= 10) {
                throw new \InvalidArgumentException('Trop de dés ou dé invalide');
            }

            $values = [];
            for ($i = 0; $i < $count; $i++) {
                $values[] = ($this->random)(1, $faces);
            }

            $kept = array_fill(0, $count, true);
            if (($m[5] ?? '') !== '') {
                $keep = min($count, (int) $m[5]);
                $order = $values;
                ($m[4] ?? '') === 'l' ? asort($order) : arsort($order);
                $kept = array_fill(0, $count, false);
                foreach (\array_slice(array_keys($order), 0, $keep) as $index) {
                    $kept[$index] = true;
                }
            }

            foreach ($values as $i => $value) {
                if ($kept[$i]) {
                    $total += $sign * $value;
                }
            }
            $groups[] = ['sign' => $sign, 'count' => $count, 'faces' => $faces, 'values' => $values, 'kept' => $kept];
        }

        return ['formula' => $formula, 'total' => $total + $modifier, 'groups' => $groups, 'modifier' => $modifier];
    }
}
