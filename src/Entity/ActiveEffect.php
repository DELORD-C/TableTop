<?php

namespace App\Entity;

use App\DataClass\Rules;
use App\DataClass\WowIcons;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

/**
 * A buff or a curse on a character, until someone removes it or its rests run out ($rests, counted down by MJ\TableController::rest): what a level could give (stats of Rules::STATS, negative too,
 * abilities of the catalog), applied by App\Service\Progression like the levels, and damage (Rules::DAMAGE), added by Player::getDamage. A player's add / remove waits for the MJ ($pending);
 * an effect counts once added and until its removal is approved. A group effect (MJ only, from the table) is one copy per character sharing $groupKey: added and removed together, read-only on the sheet.
 */
#[ORM\Entity]
class ActiveEffect implements GameAwareInterface
{
    public const ADD = 'add';
    public const REMOVE = 'remove';

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne(inversedBy: 'effects')]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private Player $player;

    #[ORM\Column(length: 120)]
    private string $title;

    #[ORM\Column(type: Types::TEXT)]
    private string $description;

    #[ORM\Column(length: 64, nullable: true)]
    private ?string $icon;

    /** @var array<string, int> stat of Rules::STATS or Rules::DAMAGE => gain, only what is set */
    #[ORM\Column(type: Types::JSON)]
    private array $stats = [];

    /** @var list<string> ability keys of the catalog ("grant" is a reserved word in SQL) */
    #[ORM\Column(name: 'granted', type: Types::JSON)]
    private array $grant = [];

    /** Long rests left before it ends, null: until removed */
    #[ORM\Column(nullable: true)]
    private ?int $rests;

    #[ORM\Column(length: 10, nullable: true)]
    private ?string $pending = null;

    #[ORM\Column]
    private \DateTimeImmutable $pendingAt;

    /** Shared by the copies of a group effect, null: the character's own */
    #[ORM\Column(length: 36, nullable: true)]
    private ?string $groupKey = null;

    public function __construct(Player $player, string $title, string $description = '', ?string $icon = null, array $stats = [], array $grant = [], ?int $rests = null)
    {
        $this->rests = $rests > 0 ? min($rests, 99) : null;
        $this->player = $player;
        $this->title = mb_substr(trim($title), 0, 120);
        $this->description = trim($description);
        $this->icon = WowIcons::ability($icon);
        foreach (array_keys(Rules::STATS + Rules::DAMAGE) as $stat) {
            ($gain = max(-999, min(999, (int) ($stats[$stat] ?? 0)))) && $this->stats[$stat] = $gain;
        }
        $rules = Rules::of($player->getGame());
        $this->grant = array_values(array_unique(array_filter(array_map('strval', $grant), fn (string $key) => null !== $rules->ability($key))));
        $this->pendingAt = new \DateTimeImmutable();
    }

    public function getId(): ?int { return $this->id; }
    public function getPlayer(): Player { return $this->player; }
    public function getGame(): ?Game { return $this->player->getGame(); }
    public function getTitle(): string { return $this->title; }
    public function getDescription(): string { return $this->description; }
    public function getIcon(): ?string { return $this->icon; }
    public function getPending(): ?string { return $this->pending; }
    public function getPendingAt(): \DateTimeImmutable { return $this->pendingAt; }
    public function getRests(): ?int { return $this->rests; }
    public function getGroupKey(): ?string { return $this->groupKey; }
    public function setGroupKey(?string $groupKey): self { $this->groupKey = $groupKey; return $this; }

    /** Same effect for another character (a group effect for a new player), with the rests left */
    public function copyFor(Player $player): self
    {
        return (new self($player, $this->title, $this->description, $this->icon, $this->stats, $this->grant, $this->rests))->setGroupKey($this->groupKey);
    }

    /** One long rest goes by: true when it was the last one */
    public function rest(): bool
    {
        return $this->isActive() && null !== $this->rests && --$this->rests <= 0;
    }

    /** Counts on the sheet: accepted, or its removal still waits */
    public function isActive(): bool { return self::ADD !== $this->pending; }

    /** @return array{stats: array<string, int>, grant: list<string>} what Progression adds while it is active */
    public function getGains(): array { return ['stats' => $this->stats, 'grant' => $this->grant]; }

    /** @return array{abilities: list<array>, lines: list<string>} for the sheet and the MJ (Rules::describe) */
    public function describe(): array { return Rules::of($this->getGame())->describe($this->getGains()); }

    public function setPending(?string $pending): self
    {
        $this->pending = $pending;
        $this->pendingAt = new \DateTimeImmutable();
        return $this;
    }
}
