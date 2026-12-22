<?php

namespace App\Entity;

use App\Repository\DrawRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

/**
 * A loot or encounter validated by the MJ: the game's history.
 * A pending loot waits on the players' screens for its chooser to send it to the group bag or a character.
 */
#[ORM\Entity(repositoryClass: DrawRepository::class)]
class Draw implements GameAwareInterface
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private Game $game;

    /** Kept as text below: the history survives a deleted entry */
    #[ORM\ManyToOne]
    #[ORM\JoinColumn(onDelete: 'SET NULL')]
    private ?LibraryEntry $entry;

    #[ORM\Column(length: 20)]
    private string $kind;

    #[ORM\Column(length: 255)]
    private string $name;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $description;

    /** Loot: how many */
    #[ORM\Column]
    private int $quantity = 1;

    /** Loot: pieces of gold rather than an item */
    #[ORM\Column(options: ['default' => false])]
    private bool $gold = false;

    /** Encounter: the groups met ("3 Loup, 1 Chef bandit") */
    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $detail = null;

    /** Loot: the player who decides where it goes */
    #[ORM\ManyToOne]
    #[ORM\JoinColumn(onDelete: 'SET NULL')]
    private ?Player $chooser = null;

    #[ORM\Column]
    private bool $pending = false;

    /** Where it ended: "Groupe", "Alice", "Combat lancé"... */
    #[ORM\Column(length: 255, nullable: true)]
    private ?string $outcome = null;

    #[ORM\Column]
    private \DateTimeImmutable $createdAt;

    public function __construct(Game $game, LibraryEntry $entry)
    {
        $this->game = $game;
        $this->entry = $entry;
        $this->kind = $entry->getKind();
        $this->name = $entry->getName();
        $this->description = $entry->getDescription();
        $this->gold = $entry->isGold();
        $this->createdAt = new \DateTimeImmutable();
    }

    public function getId(): ?int { return $this->id; }
    public function getGame(): Game { return $this->game; }
    public function getEntry(): ?LibraryEntry { return $this->entry; }
    public function getKind(): string { return $this->kind; }
    public function getName(): string { return $this->name; }
    public function getDescription(): ?string { return $this->description; }
    public function getQuantity(): int { return $this->quantity; }
    public function setQuantity(int $quantity): static { $this->quantity = $quantity; return $this; }
    public function isGold(): bool { return $this->gold; }

    /** "×3", "25 po", "" for a single item */
    public function getQuantityLabel(): string
    {
        return $this->gold ? $this->quantity . ' po' : ($this->quantity > 1 ? '×' . $this->quantity : '');
    }

    public function getDetail(): ?string { return $this->detail; }
    public function setDetail(?string $detail): static { $this->detail = $detail; return $this; }
    public function getChooser(): ?Player { return $this->chooser; }
    public function setChooser(?Player $chooser): static { $this->chooser = $chooser; return $this; }
    public function isPending(): bool { return $this->pending; }
    public function setPending(bool $pending): static { $this->pending = $pending; return $this; }
    public function getOutcome(): ?string { return $this->outcome; }
    public function setOutcome(?string $outcome): static { $this->outcome = $outcome; return $this; }
    public function getCreatedAt(): \DateTimeImmutable { return $this->createdAt; }
}
