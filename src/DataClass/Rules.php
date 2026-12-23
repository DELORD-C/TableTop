<?php

namespace App\DataClass;

use App\Entity\Ability;
use App\Entity\Player;

/**
 * Character rules written by hand in data/rules/ (races.php, classes.php, abilities.php).
 * A race, a class and a spec (from SPEC_LEVEL) each give rewards level by level:
 *   stats  => [stat => gain]            automatic (PV / PM / PC max, Force, Intelligence, Social, Perception, Initiative)
 *   grant  => [ability keys]            automatic
 *   choose => [options]                 one to pick, an option is an ability key or a stat gain array
 *   points => n                         to share between Force, Intelligence and Social
 *   create => n                         abilities the player writes, the MJ validates
 * A choice is a "slot" ("class:Mage:3:choose"): picks are kept in Player::$picks, created abilities carry the slot as ref.
 * Applied by App\Service\Progression.
 */
final class Rules
{
    public const STATS = [
        'PVM' => 'PV max', 'PMM' => 'PM max', 'PCM' => 'PC max',
        'strength' => 'Force', 'intel' => 'Intelligence', 'social' => 'Social', 'perception' => 'Perception', 'speed' => 'Initiative',
    ];
    /** A maximum raised raises the current value as much */
    public const CURRENT = ['PVM' => 'PV', 'PMM' => 'PM', 'PCM' => 'PC'];
    public const POINTS = ['strength', 'intel', 'social'];
    /** Characters play their class alone up to the level before */
    public const SPEC_LEVEL = 4;
    private const KINDS = ['choose', 'points', 'create'];

    private static ?self $instance = null;

    /** @var array<string, array> race => rules (classes, levels) */
    private array $raceRules = [];

    /**
     * @param array<string, array<string, array>> $races faction => race => rules
     * @param array<string, array> $classes class => rules, with 'specs' => spec => rules
     * @param array<string, array{string, string, string}> $abilities key => [type, title, description]
     */
    public function __construct(private readonly array $races, private readonly array $classes, private readonly array $abilities)
    {
        foreach ($races as $list) {
            $this->raceRules += $list;
        }
    }

    public static function get(): self
    {
        $dir = __DIR__ . '/../../data/rules/';
        return self::$instance ??= new self(require $dir . 'races.php', require $dir . 'classes.php', require $dir . 'abilities.php');
    }

    /** Tests: other rules than the files, null goes back to the files */
    public static function use(?self $rules): void
    {
        self::$instance = $rules;
    }

    /** @return array<string, array<string, string>> faction => [race => race], for a grouped ChoiceType */
    public function raceChoices(): array
    {
        return array_map(fn (array $races) => array_combine(array_keys($races), array_keys($races)), $this->races);
    }

    /** @return array<string, list<string>> race => playable classes */
    public function classesByRace(): array
    {
        return array_map(fn (array $race) => $race['classes'] ?? [], $this->raceRules);
    }

    /** @return array<string, list<string>> class => specs */
    public function specsByClass(): array
    {
        return array_map(fn (array $class) => array_keys($class['specs'] ?? []), $this->classes);
    }

    public function isValid(?string $race, ?string $class, ?string $spec): bool
    {
        return (!$race || isset($this->raceRules[$race]))
            && (!$class || isset($this->classes[$class]))
            && (!$race || !$class || \in_array($class, $this->raceRules[$race]['classes'] ?? [], true))
            && (!$class || !$spec || isset($this->classes[$class]['specs'][$spec]));
    }

    /** @return array{string, string, string}|null [type, title, description] */
    public function ability(string $key): ?array
    {
        return $this->abilities[$key] ?? null;
    }

    /** @return array<string, int> automatic stat gains up to this level */
    public function stats(?string $race, ?string $class, ?string $spec, int $level): array
    {
        $stats = array_fill_keys(array_keys(self::STATS), 0);
        foreach ($this->steps($race, $class, $spec, $level) as [, , $step]) {
            foreach ($step['stats'] ?? [] as $stat => $gain) {
                $stats[$stat] += $gain;
            }
        }
        return $stats;
    }

    /** @return list<string> ability keys given without choice up to this level */
    public function grants(?string $race, ?string $class, ?string $spec, int $level): array
    {
        $keys = [];
        foreach ($this->steps($race, $class, $spec, $level) as [, , $step]) {
            array_push($keys, ...$step['grant'] ?? []);
        }
        return array_values(array_unique($keys));
    }

    /** @return array<string, array{level: int, kind: string, value: mixed}> slot id => choice reached at this level */
    public function slots(?string $race, ?string $class, ?string $spec, int $level): array
    {
        $slots = [];
        foreach ($this->steps($race, $class, $spec, $level) as [$source, $at, $step]) {
            foreach (self::KINDS as $kind) {
                isset($step[$kind]) && $slots["$source:$at:$kind"] = ['level' => $at, 'kind' => $kind, 'value' => $step[$kind]];
            }
        }
        uasort($slots, fn ($a, $b) => $a['level'] <=> $b['level']);
        return $slots;
    }

    /** @return array<string, array{level: int, kind: string, value: mixed}> */
    public function playerSlots(Player $player): array
    {
        return $this->slots($player->getRace(), $player->getClass(), $player->getSpec(), $player->getGame()?->getLevel() ?? 1);
    }

    /**
     * Choices the player still has to make, for the sheet. choose: options (title, description) by index;
     * points: how many; create: how many abilities left to write (one waiting for the MJ counts, refused it opens again).
     * @return array<string, array{level: int, kind: string, value: mixed}>
     */
    public function openSlots(Player $player): array
    {
        $open = [];
        foreach ($this->playerSlots($player) as $id => $slot) {
            if ('create' === $slot['kind']) {
                $left = $slot['value'] - \count(array_filter($player->getAllAbilities(), fn (Ability $a) => $a->getRef() === $id));
                $left > 0 && $open[$id] = ['value' => $left] + $slot;
            } elseif (!isset($player->getPicks()[$id])) {
                $open[$id] = 'choose' === $slot['kind'] ? ['value' => array_map($this->describe(...), $slot['value'])] + $slot : $slot;
            }
        }
        return $open;
    }

    /** @return array{title: string, description: string} an option of a choice, for the sheet */
    public function describe(string|array $option): array
    {
        if (\is_string($option)) {
            [, $title, $description] = $this->abilities[$option] ?? ['', $option, ''];
            return ['title' => $title, 'description' => $description];
        }
        $gains = [];
        foreach ($option as $stat => $gain) {
            $gains[] = sprintf('%+d %s', $gain, self::STATS[$stat]);
        }
        return ['title' => implode(', ', $gains), 'description' => ''];
    }

    /** Problems in the data files (unknown keys, bad formats), empty when all is fine */
    public function errors(): array
    {
        $errors = [];
        $stats = function (string $where, mixed $gains) use (&$errors) {
            \is_array($gains) && $gains || $errors[] = "$where : [stat => gain] attendu";
            foreach ((array) $gains as $stat => $gain) {
                isset(self::STATS[$stat]) || $errors[] = "$where : stat inconnue « $stat » (" . implode(', ', array_keys(self::STATS)) . ')';
                \is_int($gain) || $errors[] = "$where : le gain de $stat doit être un nombre";
            }
        };
        $known = function (string $where, string $key) use (&$errors) {
            isset($this->abilities[$key]) || $errors[] = "$where : compétence inconnue « $key »";
        };
        $check = function (string $where, array $source, int $from) use (&$errors, $stats, $known) {
            foreach ($source['levels'] ?? [] as $level => $step) {
                $at = "$where niv. $level";
                (\is_int($level) && $level >= $from) || $errors[] = "$at : niveau invalide (à partir de $from)";
                foreach (array_diff(array_keys($step), ['stats', 'grant', ...self::KINDS]) as $unknown) {
                    $errors[] = "$at : clé inconnue « $unknown »";
                }
                isset($step['stats']) && $stats($at, $step['stats']);
                foreach ($step['grant'] ?? [] as $key) {
                    $known($at, $key);
                }
                if (isset($step['choose'])) {
                    \count($step['choose']) >= 2 || $errors[] = "$at : un choix demande au moins 2 options";
                    foreach ($step['choose'] as $option) {
                        \is_string($option) ? $known($at, $option) : $stats($at, $option);
                    }
                }
                foreach (['points', 'create'] as $kind) {
                    !isset($step[$kind]) || (\is_int($step[$kind]) && $step[$kind] > 0) || $errors[] = "$at : $kind doit être un nombre";
                }
            }
        };
        foreach ($this->raceRules as $race => $rules) {
            $check($race, $rules, 1);
            foreach (array_diff($rules['classes'] ?? [], array_keys($this->classes)) as $class) {
                $errors[] = "$race : classe inconnue « $class »";
            }
        }
        foreach ($this->classes as $class => $rules) {
            $check($class, $rules, 1);
            foreach ($rules['specs'] ?? [] as $spec => $specRules) {
                $check("$class / $spec", $specRules, self::SPEC_LEVEL);
            }
        }
        foreach ($this->abilities as $key => $ability) {
            str_contains($key, ':') && $errors[] = "Compétence « $key » : pas de « : » dans une clé";
            (3 === \count($ability) && isset(Ability::TYPES[$ability[0]])) || $errors[] = "Compétence « $key » : [active|passive, titre, description] attendu";
        }
        return $errors;
    }

    /** @return \Generator<array{string, int, array}> [source id, level, rewards] up to this level */
    private function steps(?string $race, ?string $class, ?string $spec, int $level): \Generator
    {
        $sources = [
            "race:$race" => $race ? $this->raceRules[$race] ?? null : null,
            "class:$class" => $class ? $this->classes[$class] ?? null : null,
            "spec:$class/$spec" => $class && $spec && $level >= self::SPEC_LEVEL ? $this->classes[$class]['specs'][$spec] ?? null : null,
        ];
        foreach (array_filter($sources) as $id => $rules) {
            foreach ($rules['levels'] ?? [] as $at => $step) {
                if ($at <= $level) {
                    yield [$id, $at, $step];
                }
            }
        }
    }
}
