<?php

namespace App\Entity;

use App\Repository\ChangeRequestRepository;
use App\DataClass\WowIcons;
use App\Entity\Inventory\Item;
use Doctrine\ORM\Mapping as ORM;

/**
 * A change a player can't make alone, waiting for the MJ (App\Service\ChangeRequests):
 * - a guarded field of a sheet (FIELDS: maxima, stats, bonus / malus, gold of the player's bag);
 * - "groupGold": more gold in the group bag;
 * - "item:<id>": more of an item, or a new item (Item::pending).
 * One pending request per player and field, a newer edit replaces the value.
 */
#[ORM\Entity(repositoryClass: ChangeRequestRepository::class)]
#[ORM\UniqueConstraint(columns: ['player_id', 'field'])]
class ChangeRequest implements GameAwareInterface
{
    /** Player fields a player can't change alone => label */
    public const FIELDS = [
        'PVM' => 'PV max', 'PCM' => 'PC max', 'PMM' => 'PM max',
        'strength' => 'Force', 'intel' => 'Intelligence', 'social' => 'Social', 'perception' => 'Perception', 'speed' => 'Initiative',
        'strengthMod' => 'Bonus Force', 'intelMod' => 'Bonus Intelligence', 'socialMod' => 'Bonus Social', 'perceptionMod' => 'Bonus Perception',
        'gold' => 'Or', 'jobId' => 'Métier',
    ];
    public const GROUP_GOLD = 'groupGold';

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private Player $player;

    #[ORM\Column(length: 20)]
    private string $field;

    #[ORM\Column]
    private int $value;

    #[ORM\Column]
    private \DateTimeImmutable $createdAt;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(onDelete: 'CASCADE')]
    private ?Item $item = null;

    public function __construct(Player $player, string $field, int $value)
    {
        if (!isset(self::FIELDS[$field]) && self::GROUP_GOLD !== $field) {
            throw new \InvalidArgumentException('Unguarded field ' . $field);
        }
        $this->player = $player;
        $this->field = $field;
        $this->setValue($value);
    }

    /** $item must have an id (flushed) */
    public static function forItem(Player $player, Item $item, int $value): self
    {
        $request = new self($player, self::GROUP_GOLD, $value);
        $request->field = 'item:' . $item->getId();
        $request->item = $item;
        return $request;
    }

    public function getId(): ?int { return $this->id; }
    public function getPlayer(): Player { return $this->player; }
    public function getGame(): ?Game { return $this->player->getGame(); }
    public function getField(): string { return $this->field; }
    public function getItem(): ?Item { return $this->item; }

    public function getLabel(): string
    {
        return match (true) {
            null !== $this->item => ($this->item->isPending() ? 'Nouvel objet ' : '') . '« ' . $this->item->getName() . ' »'
                . ' (' . ($this->item->getOwner()?->getUsername() ?? 'groupe') . ')',
            self::GROUP_GOLD === $this->field => 'Or du groupe',
            default => self::FIELDS[$this->field],
        };
    }

    /** Where the player follows the outcome */
    public function getLink(): string
    {
        return null !== $this->item || \in_array($this->field, ['gold', self::GROUP_GOLD], true) ? '/inventory' : '/character';
    }
    public function getValue(): int { return $this->value; }

    /** A value as the MJ reads it: the profession's name, else the number */
    public function show(?int $value): string
    {
        return 'jobId' === $this->field ? (WowIcons::jobName((int) $value) ?? 'aucun') : (string) ($value ?? 0);
    }
    public function getCreatedAt(): \DateTimeImmutable { return $this->createdAt; }

    public function getCurrent(): ?int
    {
        return match (true) {
            null !== $this->item => $this->item->isPending() ? 0 : $this->item->getCount(),
            self::GROUP_GOLD === $this->field => $this->getGame()->getInventory()->getMoney(),
            default => $this->player->{'get' . ucfirst($this->field)}(),
        };
    }

    public function setValue(int $value): void
    {
        $this->value = $value;
        $this->createdAt = new \DateTimeImmutable();
    }

    public function apply(): void
    {
        match (true) {
            null !== $this->item => $this->item->setCount($this->value)->setPending(false),
            self::GROUP_GOLD === $this->field => $this->getGame()->getInventory()->setMoney($this->value),
            default => $this->player->{'set' . ucfirst($this->field)}($this->value),
        };
    }
}
