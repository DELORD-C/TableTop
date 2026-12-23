<?php

namespace App\DataClass;

/**
 * Fight states (Game::getConditions, edited by the MJ on /mj/rules/conditions), put on a combatant for some turns (Combatant::addCondition).
 * A state: name, icon (Bootstrap Icons name of ICONS), color (#rrggbb), description, rounds (default length, null: until removed),
 * stats (Rules::STATS => gain while it lasts), turn (PV / PM / PC => gain at the start of each turn of its target),
 * skip (the target passes its turns), slow (movement cut in %, 100: can't move).
 */
final class Conditions
{
    public const TURN = ['PV' => 'PV', 'PM' => 'PM', 'PC' => 'PC'];

    public const ICONS = [
        'droplet-fill', 'droplet-half', 'fire', 'snow', 'thermometer-snow', 'lightning-charge-fill', 'stars', 'emoji-dizzy-fill',
        'link-45deg', 'lock-fill', 'hourglass-split', 'eye-slash-fill', 'exclamation-triangle-fill', 'heartbreak-fill',
        'heart-pulse-fill', 'bandaid-fill', 'arrow-down-circle-fill', 'arrow-up-circle-fill', 'shield-fill', 'shield-slash-fill',
        'moon-stars-fill', 'magic', 'virus', 'bug-fill', 'radioactive', 'wind', 'tornado', 'cloud-fog2-fill', 'sun-fill',
        'feather', 'person-fill-slash', 'ban',
    ];

    public const DEFAULTS = [
        'poison' => ['name' => 'Empoisonné', 'icon' => 'droplet-fill', 'color' => '#4caf50', 'rounds' => 3, 'turn' => ['PV' => -2]],
        'burn' => ['name' => 'Brûlé', 'icon' => 'fire', 'color' => '#ff5722', 'rounds' => 2, 'turn' => ['PV' => -3]],
        'bleed' => ['name' => 'Saignement', 'icon' => 'droplet-half', 'color' => '#c62828', 'turn' => ['PV' => -1]],
        'frozen' => ['name' => 'Gelé', 'icon' => 'snow', 'color' => '#4fc3f7', 'rounds' => 1, 'skip' => true],
        'slowed' => ['name' => 'Ralenti', 'icon' => 'hourglass-split', 'color' => '#90a4ae', 'rounds' => 2, 'slow' => 50, 'stats' => ['speed' => -10]],
        'rooted' => ['name' => 'Entravé', 'icon' => 'link-45deg', 'color' => '#8d6e63', 'rounds' => 2, 'slow' => 100],
        'paralyzed' => ['name' => 'Paralysé', 'icon' => 'lightning-charge-fill', 'color' => '#fdd835', 'rounds' => 1, 'skip' => true, 'slow' => 100],
        'stunned' => ['name' => 'Étourdi', 'icon' => 'stars', 'color' => '#ffb300', 'rounds' => 1, 'skip' => true],
        'blinded' => ['name' => 'Aveuglé', 'icon' => 'eye-slash-fill', 'color' => '#607d8b', 'rounds' => 2, 'stats' => ['perception' => -20]],
        'weakened' => ['name' => 'Affaibli', 'icon' => 'arrow-down-circle-fill', 'color' => '#9c27b0', 'rounds' => 3, 'stats' => ['strength' => -10]],
        'drained' => ['name' => 'Drain de mana', 'icon' => 'moon-stars-fill', 'color' => '#3f51b5', 'rounds' => 3, 'turn' => ['PM' => -2]],
        'regen' => ['name' => 'Régénération', 'icon' => 'heart-pulse-fill', 'color' => '#e91e63', 'rounds' => 3, 'turn' => ['PV' => 2]],
    ];

    /** A state as sent by the form (or stored), with every key, out-of-range values cut */
    public static function clean(array $data): array
    {
        $numbers = fn (mixed $values, array $keys, int $cap) => array_filter(array_map(
            fn (string $key) => max(-$cap, min($cap, (int) ($values[$key] ?? 0))),
            array_combine(array_keys($keys), array_keys($keys)),
        ));
        $rounds = (int) ($data['rounds'] ?? 0);
        $color = (string) ($data['color'] ?? '');

        return [
            'name' => mb_substr(trim((string) ($data['name'] ?? '')), 0, 40),
            'icon' => \in_array($data['icon'] ?? null, self::ICONS, true) ? $data['icon'] : null,
            'color' => preg_match('/^#[0-9a-f]{6}$/i', $color) ? strtolower($color) : '#6c757d',
            'description' => mb_substr(trim((string) ($data['description'] ?? '')), 0, 500),
            'rounds' => $rounds > 0 ? min($rounds, 99) : null,
            'stats' => $numbers($data['stats'] ?? [], Rules::STATS, 999),
            'turn' => $numbers($data['turn'] ?? [], self::TURN, 999),
            'skip' => (bool) ($data['skip'] ?? false),
            'slow' => max(0, min(100, (int) ($data['slow'] ?? 0))),
        ];
    }

    /** @return list<string> what a state does, for its badge: "-2 PV par tour", "Force -10", "Passe son tour"… */
    public static function describe(array $state): array
    {
        $signed = fn (int $n) => ($n > 0 ? '+' : '') . $n;
        $lines = [];
        foreach ($state['turn'] ?? [] as $key => $gain) {
            $lines[] = $signed($gain) . ' ' . $key . ' par tour';
        }
        foreach ($state['stats'] ?? [] as $stat => $gain) {
            $lines[] = (Rules::STATS[$stat] ?? $stat) . ' ' . $signed($gain);
        }
        ($state['skip'] ?? false) && $lines[] = 'Passe son tour';
        ($slow = $state['slow'] ?? 0) && $lines[] = $slow >= 100 ? 'Ne peut pas se déplacer' : "Déplacement -$slow %";
        return $lines;
    }
}
