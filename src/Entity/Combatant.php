<?php

namespace App\Entity;

use App\DataClass\Conditions;
use App\DataClass\WowIcons;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

/**
 * One participant of an encounter: a player (HP read from the Player sheet)
 * or an instance of a bestiary PNJ (own HP, so "Gobelin ×4" are four independent combatants).
 */
#[ORM\Entity]
class Combatant implements GameAwareInterface
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne(inversedBy: 'combatants')]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private ?Encounter $encounter = null;

    #[ORM\ManyToOne(inversedBy: 'combatants')]
    #[ORM\JoinColumn(onDelete: 'CASCADE')]
    private ?Player $player = null;

    /** Bestiary template, kept for stats and token. */
    #[ORM\ManyToOne]
    #[ORM\JoinColumn(onDelete: 'SET NULL')]
    private ?PNJ $pnj = null;

    #[ORM\Column(length: 255)]
    private string $name;

    #[ORM\Column]
    private int $initiative = 0;

    #[ORM\Column]
    private int $position = 0;

    /** PNJ instances only: players use Player::PV / getPVM(). */
    #[ORM\Column(nullable: true)]
    private ?int $hp = null;

    #[ORM\Column(nullable: true)]
    private ?int $hpMax = null;

    /** States (App\DataClass\Conditions::clean, with what they gave in "stats"), rounds count down at the end of this combatant's turn. */
    #[ORM\Column(type: Types::JSON)]
    private array $conditions = [];

    /** Hidden from players (ambush, invisible...). */
    #[ORM\Column]
    private bool $hidden = false;

    public static function forPlayer(Encounter $encounter, Player $player): self
    {
        $combatant = new self($encounter, trim($player->getUsername() . ' ' . $player->getName()));
        $combatant->player = $player;
        $player->addCombatant($combatant);
        $combatant->initiative = $player->getSpeed() ?? 0;
        return $combatant;
    }

    public static function forPnj(Encounter $encounter, PNJ $pnj, string $name): self
    {
        $combatant = new self($encounter, $name);
        $combatant->pnj = $pnj;
        $combatant->initiative = $pnj->getSpeed() ?? 0;
        $combatant->hpMax = $pnj->scaledPVM($encounter->getGame()?->getLevel() ?? 1, $encounter->getGame()?->getHeroCount() ?? 4);
        $combatant->hp = $combatant->hpMax;
        return $combatant;
    }

    private function __construct(Encounter $encounter, string $name)
    {
        $this->encounter = $encounter;
        $this->name = $name;
    }

    public function getId(): ?int { return $this->id; }
    public function getEncounter(): ?Encounter { return $this->encounter; }
    public function getGame(): ?Game { return $this->encounter?->getGame(); }
    public function getPlayer(): ?Player { return $this->player; }
    public function getPnj(): ?PNJ { return $this->pnj; }
    public function isPlayer(): bool { return null !== $this->player; }
    public function getName(): string { return $this->name; }
    public function getInitiative(): int { return $this->initiative; }
    public function setInitiative(int $initiative): void { $this->initiative = $initiative; }
    public function getPosition(): int { return $this->position; }
    public function setPosition(int $position): void { $this->position = $position; }
    public function isHidden(): bool { return $this->hidden; }
    public function setHidden(bool $hidden): void { $this->hidden = $hidden; }
    /** @return list<array> the states, with "lines": what each does (Conditions::describe) */
    public function getConditions(): array
    {
        return array_map(fn (array $c) => $c + ['lines' => Conditions::describe($c)], $this->conditions);
    }

    /** One of its states reduces its movement */
    public function isSlowed(): bool
    {
        return (bool) array_filter(array_column($this->conditions, 'slow'));
    }

    /** PNJ tests (PNJ::getTests) with what its states add or take away */
    public function getTests(): array
    {
        $tests = $this->pnj?->getTests() ?? [];
        foreach ($this->conditions as $condition) {
            foreach ($condition['stats'] ?? [] as $stat => $gain) {
                isset($tests[$stat]) && $tests[$stat]['target'] += $gain;
            }
        }
        return $tests;
    }

    /** URL of the picture: a player's race / class / spec icon, a PNJ's token */
    public function getPicture(): string
    {
        return $this->player?->getPortrait() ?? $this->pnj?->getPicture() ?? WowIcons::path(WowIcons::UNKNOWN);
    }

    /** PNJ hit chance at the group level (PNJ::scaledHit) */
    public function getHit(): int { return $this->pnj?->scaledHit($this->getLevel()) ?? 50; }
    private function getLevel(): int { return $this->getGame()?->getLevel() ?? 1; }

    public function getHp(): int
    {
        return ($this->player ? $this->player->getPV() : $this->hp) ?? 0;
    }

    public function getHpMax(): int
    {
        return ($this->player ? $this->player->getPVM() : $this->hpMax) ?? 0;
    }

    /** Applies damage (negative) or healing, clamped to 0..max. Returns the new HP. */
    public function changeHp(int $delta): int
    {
        $hp = max(0, min($this->getHpMax(), $this->getHp() + $delta));
        $this->player ? $this->player->setPV($hp) : $this->hp = $hp;
        return $hp;
    }

    /** Defeated PNJs are skipped by the turn order; players keep their turn at 0 HP. */
    public function isDefeated(): bool
    {
        return !$this->player && $this->getHp() <= 0;
    }

    /** What players see of a PNJ's health. */
    public function getHealthState(): string
    {
        $hp = $this->getHp();
        $max = $this->getHpMax();
        return match (true) {
            $hp <= 0 => 'À terre',
            $hp >= $max => 'Indemne',
            $hp * 2 > $max => 'Blessé',
            default => 'En sang',
        };
    }

    /** $state: Conditions::clean (or just a name), for $rounds turns (null or 0: until removed). Its stats apply at once. */
    public function addCondition(array|string $state, ?int $rounds = null): void
    {
        $state = Conditions::clean(\is_string($state) ? ['name' => $state] : $state);
        $state['rounds'] = $rounds > 0 ? min($rounds, 99) : null;
        $this->conditions[] = $state;
        $this->shift($state['stats'], 1);
    }

    /** What its states add to (or take from) a stat of Rules::STATS */
    public function getStatGain(string $stat): int
    {
        return array_sum(array_map(fn (array $c) => $c['stats'][$stat] ?? 0, $this->conditions));
    }

    /** @return string|null the name of the state removed */
    public function removeCondition(int $index): ?string
    {
        $removed = array_splice($this->conditions, $index, 1)[0] ?? null;
        $removed && $this->shift($removed['stats'] ?? [], -1);
        return $removed['name'] ?? null;
    }

    /** End of the fight, or out of it: every state ends, their stats are given back */
    public function clearConditions(): void
    {
        while ($this->conditions) {
            $this->removeCondition(0);
        }
    }

    /** End of this combatant's turn: timed conditions lose a round, expired ones are removed. */
    public function tickConditions(): array
    {
        $expired = [];
        foreach ($this->conditions as $i => $condition) {
            if (null === $condition['rounds']) {
                continue;
            }
            if (--$this->conditions[$i]['rounds'] <= 0) {
                $expired[] = $condition['name'];
                unset($this->conditions[$i]); // first: Player::getPVM counts the states still there
                $this->shift($condition['stats'] ?? [], -1);
            }
        }
        $this->conditions = array_values($this->conditions);
        return $expired;
    }

    /** Start of this combatant's turn: what its states give or take (Conditions::TURN), summed. @return array<string, int> what really changed */
    public function startTurn(): array
    {
        $gains = [];
        foreach ($this->conditions as $condition) {
            foreach ($condition['turn'] ?? [] as $key => $gain) {
                $gains[$key] = ($gains[$key] ?? 0) + $gain;
            }
        }
        $done = [];
        foreach (array_filter($gains) as $key => $gain) {
            if ('PV' === $key) {
                $before = $this->getHp();
                $done[$key] = $this->changeHp($gain) - $before;
            } elseif ($this->player) { // PNJs have no PM / PC
                $before = $this->player->{'get' . $key}() ?? 0;
                $this->player->{'set' . $key}(max(0, min($this->player->{'get' . $key . 'M'}() ?? 0, $before + $gain)));
                $done[$key] = $this->player->{'get' . $key}() - $before;
            }
        }
        return array_filter($done);
    }

    /** One of its states makes it pass its turn */
    public function skipsTurn(): bool
    {
        return \in_array(true, array_column($this->conditions, 'skip'), true);
    }

    /** Stats of a state, on the sheet of a player (Player::gain), on the PV max of a PNJ (its tests read them, getTests) */
    private function shift(array $stats, int $sign): void
    {
        foreach ($stats as $stat => $gain) {
            if ($this->player) {
                $this->player->gain($stat, $sign * $gain);
            } elseif ('PVM' === $stat) {
                $this->hpMax = max(0, ($this->hpMax ?? 0) + $sign * $gain);
                $this->hp = min(($this->hp ?? 0) + max($sign * $gain, 0), $this->hpMax);
            }
        }
    }
}
