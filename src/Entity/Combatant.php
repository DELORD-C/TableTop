<?php

namespace App\Entity;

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

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(onDelete: 'CASCADE')]
    private ?Player $player = null;

    /** Bestiary template, kept for attack stats and token. */
    #[ORM\ManyToOne]
    #[ORM\JoinColumn(onDelete: 'SET NULL')]
    private ?PNJ $pnj = null;

    #[ORM\Column(length: 255)]
    private string $name;

    #[ORM\Column]
    private int $initiative = 0;

    #[ORM\Column]
    private int $position = 0;

    /** PNJ instances only: players use Player::PV / PVM. */
    #[ORM\Column(nullable: true)]
    private ?int $hp = null;

    #[ORM\Column(nullable: true)]
    private ?int $hpMax = null;

    /** [{name: string, rounds: ?int}], rounds count down at the end of this combatant's turn. */
    #[ORM\Column(type: Types::JSON)]
    private array $conditions = [];

    /** Hidden from players (ambush, invisible...). */
    #[ORM\Column]
    private bool $hidden = false;

    public static function forPlayer(Encounter $encounter, Player $player): self
    {
        $combatant = new self($encounter, trim($player->getUsername() . ' ' . $player->getName()));
        $combatant->player = $player;
        $combatant->initiative = $player->getSpeed() ?? 0;
        return $combatant;
    }

    public static function forPnj(Encounter $encounter, PNJ $pnj, string $name): self
    {
        $combatant = new self($encounter, $name);
        $combatant->pnj = $pnj;
        $combatant->initiative = $pnj->getSpeed() ?? 0;
        $combatant->hpMax = $pnj->scaledPVM($encounter->getGame()?->getLevel() ?? 1);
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
    public function getConditions(): array { return $this->conditions; }

    /** URL of the picture: a player's race / class / spec icon, a PNJ's token */
    public function getPicture(): string
    {
        return $this->player?->getPortrait() ?? $this->pnj?->getPicture() ?? WowIcons::path(WowIcons::UNKNOWN);
    }

    /** PNJ attack stats at the group level (PNJ::scaledHit) */
    public function getHit(): int { return $this->pnj?->scaledHit($this->getLevel()) ?? 50; }
    public function getDmgFixed(): int { return $this->pnj?->scaledDmgFixed($this->getLevel()) ?? 0; }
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

    public function addCondition(string $name, ?int $rounds): void
    {
        $this->conditions[] = ['name' => $name, 'rounds' => $rounds > 0 ? $rounds : null];
    }

    public function removeCondition(int $index): void
    {
        array_splice($this->conditions, $index, 1);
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
                unset($this->conditions[$i]);
            }
        }
        $this->conditions = array_values($this->conditions);
        return $expired;
    }
}
