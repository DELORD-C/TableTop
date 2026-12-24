<?php

namespace App\Entity;

use App\DataClass\WowIcons;
use App\Repository\PNJRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Serializer\Attribute\Ignore;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity(repositoryClass: PNJRepository::class)]
class PNJ implements GameAwareInterface
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(nullable: true)]
    private ?int $PVM = null;

    #[ORM\Column(nullable: true)]
    private ?int $PV = null;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $note = null;

    #[ORM\Column(nullable: true)]
    private ?int $speed = null;

    #[ORM\ManyToOne(inversedBy: 'PNJs')]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private ?Game $game = null;

    #[ORM\Column(length: 255)]
    #[Assert\NotBlank]
    private ?string $name = null;

    /** WoW icon of the picture (WowIcons::PNJS) */
    #[ORM\Column(length: 64, options: ['default' => WowIcons::PNJ_DEFAULT])]
    private string $icon = WowIcons::PNJ_DEFAULT;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $dmg_dice = null;

    #[ORM\Column(nullable: true)]
    private ?int $dmg_fixed = null;

    #[ORM\Column(nullable: true)]
    private ?int $hit = null;

    /** d100 test stats, same as the players' (Player::TEST_STATS), rolled from the fight by the MJ (EncounterManager::test) */
    #[ORM\Column(options: ['default' => 50])]
    private int $strength = 50;

    #[ORM\Column(options: ['default' => 50])]
    private int $intel = 50;

    #[ORM\Column(options: ['default' => 50])]
    private int $social = 50;

    #[ORM\Column(options: ['default' => 50])]
    private int $perception = 50;

    public function getStrength(): int { return $this->strength; }
    public function setStrength(?int $value): self { $this->strength = (int) $value; return $this; }
    public function getIntel(): int { return $this->intel; }
    public function setIntel(?int $value): self { $this->intel = (int) $value; return $this; }
    public function getSocial(): int { return $this->social; }
    public function setSocial(?int $value): self { $this->social = (int) $value; return $this; }
    public function getPerception(): int { return $this->perception; }
    public function setPerception(?int $value): self { $this->perception = (int) $value; return $this; }

    /*
     * The bestiary holds level 1 values for 4 characters, fights scale them to the group (Game::getLevel, Game::getHeroCount):
     * +25% PV per level (a level 10 boss takes 10 hits or more), +20% PV per character above 4 (-20% below, x0.6 at least, none yet: 4),
     * +2% to hit per level, +1 fixed damage every 2 levels, which the note's "+N" damage takes too (scaledNote).
     * ponytail: linear factors, tune them here when the specs give the players more per level
     */
    public function scaledPVM(int $level, int $players = 4): int
    {
        return (int) round(($this->PVM ?? 0) * (1 + 0.25 * max(0, $level - 1)) * max(0.6, 1 + 0.2 * (($players ?: 4) - 4)));
    }
    public function scaledHit(int $level): int { return min(95, ($this->hit ?? 50) + 2 * max(0, $level - 1)); }
    public function scaledDmgFixed(int $level): int { return ($this->dmg_fixed ?? 0) + intdiv(max(0, $level - 1), 2); }

    /** The note with its damage written "1d6+N" or "2d6+4+N" at the group level: N is the same bonus as the fixed damage (scaledDmgFixed) */
    public function scaledNote(int $level): string
    {
        $bonus = intdiv(max(0, $level - 1), 2);
        return preg_replace_callback('/(\d+d\d+)(?:\+(\d+))?\+N\b/', fn (array $m) => $m[1] . (($n = (int) ($m[2] ?? 0) + $bonus) ? '+' . $n : ''), $this->note ?? '');
    }

    /** @return array<string, array{label: string, target: int}> */
    public function getTests(): array
    {
        $tests = [];
        foreach (Player::TEST_STATS as $stat => $label) {
            $tests[$stat] = ['label' => $label, 'target' => $this->{'get' . ucfirst($stat)}()];
        }
        return $tests;
    }

    public function __construct() {
        $this->hit = 50;
    }

    public function __clone()
    {
        $this->id = null;
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getPVM(): ?int
    {
        return $this->PVM;
    }

    public function setPVM(int $PVM): self
    {
        $this->PVM = $PVM;

        return $this;
    }

    public function getPV(): ?int
    {
        return $this->PV;
    }

    public function setPV(int $PV): self
    {
        $this->PV = $PV;

        return $this;
    }

    public function getNote(): ?string
    {
        return $this->note;
    }

    public function setNote(?string $note): self
    {
        $this->note = $note;

        return $this;
    }

    public function getSpeed(): ?int
    {
        return $this->speed;
    }

    public function setSpeed(int $speed): self
    {
        $this->speed = $speed;

        return $this;
    }

    #[Ignore]
    public function getGame(): ?Game
    {
        return $this->game;
    }

    public function setGame(?Game $game): self
    {
        $this->game = $game;

        return $this;
    }

    public function getName(): ?string
    {
        return $this->name;
    }

    public function setName(string $name): self
    {
        $this->name = $name;

        return $this;
    }

    public function getIcon(): string { return $this->icon; }
    public function setIcon(?string $icon): self { $this->icon = $icon ?: WowIcons::PNJ_DEFAULT; return $this; }

    public function getPicture(): string
    {
        return WowIcons::path($this->icon);
    }

    public function getDmgDice(): ?string
    {
        return $this->dmg_dice;
    }

    public function setDmgDice(?string $dmg_dice): self
    {
        $this->dmg_dice = $dmg_dice;

        return $this;
    }

    public function getDmgFixed(): ?int
    {
        return $this->dmg_fixed;
    }

    public function setDmgFixed(?int $dmg_fixed): self
    {
        $this->dmg_fixed = $dmg_fixed;

        return $this;
    }

    public function getHit(): ?int
    {
        return $this->hit;
    }

    public function setHit(?int $hit): static
    {
        $this->hit = $hit;

        return $this;
    }
}
