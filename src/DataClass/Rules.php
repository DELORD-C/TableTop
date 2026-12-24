<?php

namespace App\DataClass;

use App\Entity\Ability;
use App\Entity\Game;
use App\Entity\Player;

/**
 * Character rules (data/rules/ by default, the MJ edits them per game on /mj/rules).
 * A race has base stats ('stats' => [stat => value]) and base abilities ('grant' => [keys]), no levels.
 * A class and a spec have base abilities too (their basic attack): from SPEC_LEVEL, the spec's replace the class's.
 * A class and a spec (from SPEC_LEVEL) have base stats and, level by level
 * (classes 1 to 3, specs from SPEC_LEVEL), a list of choices. A character's stats are the sum of the three bases and of the levels.
 * One choice is applied as is, among several the player picks one. A choice can hold:
 *   label  => 'Voie du berserker'       optional name shown to the player
 *   stats  => [stat => gain]            PV / PM / PC max, Force, Intelligence, Social, Perception, Initiative
 *   grant  => [ability keys]            abilities of the catalog
 *   points => n                         to share between Force, Intelligence and Social
 *   create => n                         abilities the player writes, the MJ validates
 * What the player decides lives in Player::$picks by slot id ("class:Mage:3:choose" => choice index,
 * "...:points" => shares); created abilities carry their slot ("...:create") as ref. Applied by App\Service\Progression.
 */
final class Rules
{
    public const STATS = [
        'PVM' => 'PV max', 'PMM' => 'PM max', 'PCM' => 'PC max',
        'strength' => 'Force', 'intel' => 'Intelligence', 'social' => 'Social', 'perception' => 'Perception', 'speed' => 'Initiative',
    ];
    /** Damage (Player::getDamage), only moved by active effects: not stats the races, classes, levels or fight states give */
    public const DAMAGE = ['dmgDice' => 'Dégâts (d6)', 'dmgFixed' => 'Dégâts fixes'];
    /** A maximum raised raises the current value as much */
    public const CURRENT = ['PVM' => 'PV', 'PMM' => 'PM', 'PCM' => 'PC'];
    public const POINTS = ['strength', 'intel', 'social'];
    /** Creation of a new character (Player::$picks['creation']): the total rolled for real, shared between POINTS, each at most CREATION_CAP */
    public const CREATION_MIN = 30;
    public const CREATION_MAX = 70;
    public const CREATION_CAP = 40;
    /** Characters play their class alone up to the level before */
    public const SPEC_LEVEL = 4;
    private const KEYS = ['label', 'stats', 'grant', 'points', 'create'];

    private static ?self $instance = null;

    /** @var array<string, array> race => rules (classes, stats, grant) */
    private array $raceRules = [];

    /**
     * @param array<string, array<string, array>> $races faction => race => rules
     * @param array<string, array> $classes class => rules, with 'specs' => spec => rules
     * @param array<string, array{0: string, 1: string, 2: string, 3?: array}> $abilities key => [type, title, description, effects (Ability::EFFECTS)]
     */
    public function __construct(private array $races, private readonly array $classes, private readonly array $abilities)
    {
        foreach ($this->races as $faction => $list) {
            foreach ($list as $race => $rules) {
                unset($this->races[$faction][$race]['levels']); // races have no levels (older rules had some)
            }
            $this->raceRules += $this->races[$faction];
        }
    }

    public static function get(): self
    {
        $dir = __DIR__ . '/../../data/rules/';
        return self::$instance ??= new self(require $dir . 'races.php', require $dir . 'classes.php', require $dir . 'abilities.php');
    }

    /** The rules of the game (edited on /mj/rules), the files without one */
    public static function of(?Game $game): self
    {
        return $game?->getRules() ?? self::get();
    }

    /** @return array{races: array, classes: array, abilities: array} named arguments of the constructor */
    public function toArray(): array
    {
        return ['races' => $this->races, 'classes' => $this->classes, 'abilities' => $this->abilities];
    }

    /** A catalog key not taken yet, from a title */
    public function newAbilityKey(string $title): string
    {
        $key = $base = (string) (new \Symfony\Component\String\Slugger\AsciiSlugger('fr'))->slug($title)->lower();
        for ($i = 2; isset($this->abilities[$key]); ++$i) {
            $key = $base . '-' . $i;
        }
        return $key;
    }

    /** @return list<string> abilities of the catalog by title */
    public function abilityKeys(): array
    {
        $keys = array_keys($this->abilities);
        usort($keys, fn ($a, $b) => strcasecmp($this->abilities[$a][1], $this->abilities[$b][1]));
        return $keys;
    }

    /** The rules of one race ("race:Orc"), class ("class:Guerrier") or spec ("spec:Guerrier/Armes"), null if unknown */
    public function source(string $source): ?array
    {
        [$kind, $name] = explode(':', $source, 2) + [1 => ''];
        return match ($kind) {
            'race' => $this->raceRules[$name] ?? null,
            'class' => $this->classes[$name] ?? null,
            'spec' => $this->classes[explode('/', $name)[0]]['specs'][explode('/', $name, 2)[1] ?? ''] ?? null,
            default => null,
        };
    }

    /** Lowest and highest level a source can reward: classes up to SPEC_LEVEL - 1, specs from it, races none */
    public static function levelRange(string $source): array
    {
        return match (explode(':', $source)[0]) {
            'class' => [1, self::SPEC_LEVEL - 1],
            'spec' => [self::SPEC_LEVEL, 99],
            default => [1, 0],
        };
    }

    /** Same rules with the levels of one source replaced */
    public function withLevels(string $source, array $levels): self
    {
        ksort($levels);
        return $this->withKey($source, 'levels', $levels);
    }

    /** Same rules with the base stats of one source replaced */
    public function withStats(string $source, array $stats): self
    {
        return $this->withKey($source, 'stats', $stats);
    }

    /** Same rules with the base abilities of one source replaced */
    public function withGrant(string $source, array $grant): self
    {
        return $this->withKey($source, 'grant', array_values($grant));
    }

    private function withKey(string $source, string $key, array $value): self
    {
        [$kind, $name] = explode(':', $source, 2);
        $races = $this->races;
        $classes = $this->classes;
        if ('race' === $kind) {
            foreach ($races as $faction => $list) {
                isset($list[$name]) && $races[$faction][$name][$key] = $value;
            }
        } elseif ('class' === $kind) {
            $classes[$name][$key] = $value;
        } else {
            [$class, $spec] = explode('/', $name, 2);
            $classes[$class]['specs'][$spec][$key] = $value;
        }
        return new self($races, $classes, $this->abilities);
    }

    /** Same rules with another catalog */
    public function withAbilities(array $abilities): self
    {
        return new self($this->races, $this->classes, $abilities);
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

    /** @return array{string, string, string, array, ?string}|null [type, title, description, effects, icon] */
    public function ability(string $key): ?array
    {
        return isset($this->abilities[$key]) ? $this->abilities[$key] + [3 => [], 4 => null] : null;
    }

    /** A catalog entry, without its trailing empty parts: [type, title, description, effects?, icon?] */
    public static function entry(string $type, string $title, string $description, array $effects = [], ?string $icon = null): array
    {
        return $icon ? [$type, $title, $description, $effects, $icon] : ($effects ? [$type, $title, $description, $effects] : [$type, $title, $description]);
    }

    /**
     * Everything the rules give with these picks: stats, ability keys, the slots still to fill or holding created abilities,
     * and the picks they used (the others are leftovers of older rules or of another class).
     * @return array{stats: array<string, int>, grant: list<string>, slots: array<string, array{level: int, kind: string, value: mixed}>, used: list<string>}
     */
    public function gives(?string $race, ?string $class, ?string $spec, int $level, array $picks = []): array
    {
        $stats = array_fill_keys(array_keys(self::STATS), 0);
        $grant = $slots = $used = [];
        $add = function (array $gains) use (&$stats) {
            foreach ($gains as $stat => $gain) {
                isset($stats[$stat]) && $stats[$stat] += $gain;
            }
        };
        // creation points: only for characters made with them (the key exists), counted once the MJ accepted
        if (\array_key_exists('creation', $picks)) {
            $used[] = 'creation';
            $creation = $picks['creation'];
            if ($creation['ok'] ?? false) {
                $add(array_intersect_key($creation, array_flip(self::POINTS)));
            } else {
                $slots['creation'] = ['level' => 1, 'kind' => 'creation', 'value' => self::CREATION_MAX, 'pending' => $creation];
            }
        }
        $sources = $this->sources($race, $class, $spec, $level);
        if (($sources["spec:$class/$spec"]['grant'] ?? []) && isset($sources["class:$class"])) {
            $sources["class:$class"]['grant'] = []; // the spec's base abilities replace the class's
        }
        foreach ($sources as $rules) {
            $add($rules['stats'] ?? []);
            array_push($grant, ...$rules['grant'] ?? []);
        }
        foreach ($this->steps($race, $class, $spec, $level) as [$source, $at, $choices]) {
            $id = "$source:$at";
            if (\count($choices) > 1) {
                $picked = $picks["$id:choose"] ?? null;
                if (!\is_int($picked) || !isset($choices[$picked])) {
                    $slots["$id:choose"] = ['level' => $at, 'kind' => 'choose', 'value' => $choices];
                    continue;
                }
                $used[] = "$id:choose";
            }
            $choice = $choices[$picked ?? 0] ?? [];
            $picked = null;
            $add($choice['stats'] ?? []);
            array_push($grant, ...$choice['grant'] ?? []);
            if ($choice['points'] ?? 0) {
                if (\is_array($shares = $picks["$id:points"] ?? null)) {
                    $add($shares);
                    $used[] = "$id:points";
                } else {
                    $slots["$id:points"] = ['level' => $at, 'kind' => 'points', 'value' => $choice['points']];
                }
            }
            ($choice['create'] ?? 0) && $slots["$id:create"] = ['level' => $at, 'kind' => 'create', 'value' => $choice['create']];
        }
        uasort($slots, fn ($a, $b) => $a['level'] <=> $b['level']);
        return ['stats' => $stats, 'grant' => array_values(array_unique($grant)), 'slots' => $slots, 'used' => $used];
    }

    /** @return list<string> keys of the class's base abilities (its basic attack), the spec's from SPEC_LEVEL, see gives() */
    public function baseGrant(Player $player): array
    {
        $grants = array_column($this->sources(null, $player->getClass(), $player->getSpec(), $player->getGame()?->getLevel() ?? 1), 'grant');
        return array_values(array_filter($grants)[1] ?? $grants[0] ?? []);
    }

    public function givesTo(Player $player): array
    {
        return $this->gives($player->getRace(), $player->getClass(), $player->getSpec(), $player->getGame()?->getLevel() ?? 1, $player->getPicks());
    }

    /**
     * Choices the player still has to make, for the sheet. choose: the choices described (title, lines);
     * points: how many; create: how many abilities left to write (one waiting for the MJ counts, refused it opens again);
     * spec: the class's specs (name => icon path), from SPEC_LEVEL while the character has none (the player picks it once, then it's the MJ's).
     * @return array<string, array{level: int, kind: string, value: mixed}>
     */
    public function openSlots(Player $player): array
    {
        $open = [];
        $specs = $this->specsByClass()[$player->getClass() ?? ''] ?? [];
        if ($specs && !$player->getSpec() && ($player->getGame()?->getLevel() ?? 1) >= self::SPEC_LEVEL) {
            $icons = array_map(fn (string $spec) => ($icon = WowIcons::spec($player->getClass(), $spec)) ? WowIcons::path($icon) : null, $specs);
            $open['spec'] = ['level' => self::SPEC_LEVEL, 'kind' => 'spec', 'value' => array_combine($specs, $icons)];
        }
        foreach ($this->givesTo($player)['slots'] as $id => $slot) {
            if ('create' === $slot['kind']) {
                $slot['value'] -= \count(array_filter($player->getAllAbilities(), fn (Ability $a) => $a->getRef() === $id));
                $slot['value'] > 0 && $open[$id] = $slot;
            } else {
                'choose' === $slot['kind'] && $slot['value'] = array_map($this->describe(...), $slot['value']);
                $open[$id] = $slot;
            }
        }
        return $open;
    }

    /** @return array{title: string, abilities: list<array{type: string, title: string, description: string, effects: array, icon: ?string}>, lines: list<string>} a choice, for the sheet */
    public function describe(array $choice): array
    {
        $abilities = $lines = [];
        foreach ($choice['grant'] ?? [] as $key) {
            [$type, $title, $description, $effects, $icon] = $this->ability($key) ?? ['active', $key, '', [], null];
            $abilities[] = ['type' => $type, 'title' => $title, 'description' => $description, 'effects' => $effects, 'icon' => $icon];
        }
        $gains = [];
        foreach ($choice['stats'] ?? [] as $stat => $gain) {
            $gains[] = sprintf('%+d %s', $gain, (self::STATS + self::DAMAGE)[$stat] ?? $stat);
        }
        $gains && $lines[] = implode(', ', $gains);
        ($n = $choice['points'] ?? 0) && $lines[] = $n . ' point' . ($n > 1 ? 's' : '') . ' à répartir (Force, Intelligence, Social)';
        ($n = $choice['create'] ?? 0) && $lines[] = $n . ' capacité' . ($n > 1 ? 's' : '') . ' à créer';
        $title = $choice['label'] ?? '';
        if ('' === $title) {
            $all = [...array_column($abilities, 'title'), ...$lines];
            $title = $all ? $all[0] . (\count($all) > 1 ? ' …' : '') : 'Rien';
        }
        return ['title' => $title, 'abilities' => $abilities, 'lines' => $lines];
    }

    /** Problems in the data files (unknown keys, bad formats), empty when all is fine */
    public function errors(): array
    {
        $errors = [];
        $stats = function (string $where, mixed $gains) use (&$errors) {
            \is_array($gains) || $errors[] = "$where : [stat => gain] attendu";
            foreach ((array) $gains as $stat => $gain) {
                isset(self::STATS[$stat]) || $errors[] = "$where : stat inconnue « $stat » (" . implode(', ', array_keys(self::STATS)) . ')';
                \is_int($gain) || $errors[] = "$where : le gain de $stat doit être un nombre";
            }
        };
        $known = function (string $where, string $key) use (&$errors) {
            isset($this->abilities[$key]) || $errors[] = "$where : compétence inconnue « $key »";
        };
        $check = function (string $where, array $source, int $from, int $to = 99) use (&$errors, $stats, $known) {
            isset($source['stats']) && $stats("$where (base)", $source['stats']);
            foreach ($source['grant'] ?? [] as $key) {
                $known("$where (base)", $key);
            }
            foreach ($source['levels'] ?? [] as $level => $choices) {
                $at = "$where niv. $level";
                (\is_int($level) && $level >= $from && $level <= $to) || $errors[] = "$at : niveau invalide (de $from à $to)";
                if (!\is_array($choices) || !array_is_list($choices)) {
                    $errors[] = "$at : liste de choix attendue";
                    continue;
                }
                foreach ($choices as $i => $choice) {
                    $in = \count($choices) > 1 ? "$at choix " . ($i + 1) : $at;
                    foreach (array_diff(array_keys($choice), self::KEYS) as $unknown) {
                        $errors[] = "$in : clé inconnue « $unknown »";
                    }
                    isset($choice['stats']) && $stats($in, $choice['stats']);
                    foreach ($choice['grant'] ?? [] as $key) {
                        $known($in, $key);
                    }
                    foreach (['points', 'create'] as $kind) {
                        !isset($choice[$kind]) || (\is_int($choice[$kind]) && $choice[$kind] > 0) || $errors[] = "$in : $kind doit être un nombre";
                    }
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
            $check($class, $rules, 1, self::SPEC_LEVEL - 1);
            foreach ($rules['specs'] ?? [] as $spec => $specRules) {
                $check("$class / $spec", $specRules, self::SPEC_LEVEL);
            }
        }
        foreach ($this->abilities as $key => $ability) {
            str_contains($key, ':') && $errors[] = "Compétence « $key » : pas de « : » dans une clé";
            (\in_array(\count($ability), [3, 4, 5], true) && isset(Ability::TYPES[$ability[0]])) || $errors[] = "Compétence « $key » : [active|passive, titre, description, effets, icône] attendu";
            isset($ability[4]) && !WowIcons::ability($ability[4]) && $errors[] = "Compétence « $key » : icône inconnue « $ability[4] »";
            foreach (array_diff_key($ability[3] ?? [], Ability::EFFECTS) as $effect => $_) {
                $errors[] = "Compétence « $key » : effet inconnu « $effect » (" . implode(', ', array_keys(Ability::EFFECTS)) . ')';
            }
        }
        return $errors;
    }

    /** @return \Generator<array{string, int, list<array>}> [source id, level, choices] up to this level */
    /** @return array<string, array> source id => rules of the race, the class and the spec (from SPEC_LEVEL) */
    private function sources(?string $race, ?string $class, ?string $spec, int $level): array
    {
        return array_filter([
            "race:$race" => $race ? $this->raceRules[$race] ?? null : null,
            "class:$class" => $class ? $this->classes[$class] ?? null : null,
            "spec:$class/$spec" => $class && $spec && $level >= self::SPEC_LEVEL ? $this->classes[$class]['specs'][$spec] ?? null : null,
        ]);
    }

    private function steps(?string $race, ?string $class, ?string $spec, int $level): \Generator
    {
        foreach ($this->sources($race, $class, $spec, $level) as $id => $rules) {
            foreach ($rules['levels'] ?? [] as $at => $choices) {
                if ($at <= $level && $choices) {
                    yield [$id, $at, $choices];
                }
            }
        }
    }
}
