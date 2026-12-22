<?php

namespace App\Entity;

use App\Repository\LibraryEntryRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

/**
 * A loot or an encounter written by the MJ, drawn at random by App\Service\Draws.
 * Shared by every game (one world, several tables). A unique entry leaves the draws once used (usedAt).
 */
#[ORM\Entity(repositoryClass: LibraryEntryRepository::class)]
class LibraryEntry
{
    public const LOOT = 'loot';
    public const ENCOUNTER = 'encounter';

    /** rarity => [label, weight in the draw] */
    public const RARITIES = [
        1 => ['Commun', 50],
        2 => ['Peu commun', 25],
        3 => ['Rare', 12],
        4 => ['Très rare', 5],
        5 => ['Légendaire', 1],
    ];

    public const DISPOSITIONS = ['threat' => 'Menace', 'neutral' => 'Neutre', 'friendly' => 'Amicale'];

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 20)]
    private string $kind;

    #[ORM\Column(length: 255)]
    private ?string $name = null;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $description = null;

    #[ORM\Column(type: Types::SMALLINT)]
    private int $rarity = 1;

    #[ORM\Column(name: 'is_unique')]
    private bool $unique = false;

    /** Where it can happen ("forêt", "nuit"...): none = anywhere */
    #[ORM\Column(type: Types::JSON)]
    private array $tags = [];

    /** Loot: dice formula of the quantity ("1", "1d4", "3d6x10") */
    #[ORM\Column(length: 40)]
    private string $quantity = '1';

    /** Loot: pieces of gold (quantity = how many), credited to the bag's gold instead of an item */
    #[ORM\Column(options: ['default' => false])]
    private bool $gold = false;

    /** Loot: inventory category it lands in */
    #[ORM\Column(length: 255, nullable: true)]
    private ?string $category = null;

    /** Encounter: key of DISPOSITIONS */
    #[ORM\Column(length: 20, nullable: true)]
    private ?string $disposition = null;

    /** Encounter: one group per line, "1d4 Loup" (PNJ names of the game) */
    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $composition = null;

    /** A unique entry already given / met */
    #[ORM\Column(nullable: true)]
    private ?\DateTimeImmutable $usedAt = null;

    public function __construct(string $kind)
    {
        $this->kind = $kind;
        if (self::ENCOUNTER === $kind) {
            $this->disposition = 'threat';
        } else {
            $this->category = 'Butin';
        }
    }

    public function getId(): ?int { return $this->id; }
    public function getKind(): string { return $this->kind; }
    public function isLoot(): bool { return self::LOOT === $this->kind; }
    public function getName(): ?string { return $this->name; }
    public function setName(?string $name): static { $this->name = $name; return $this; }
    public function getDescription(): ?string { return $this->description; }
    public function setDescription(?string $description): static { $this->description = $description; return $this; }
    public function getRarity(): int { return $this->rarity; }
    public function setRarity(int $rarity): static { $this->rarity = $rarity; return $this; }
    public function getRarityLabel(): string { return self::RARITIES[$this->rarity][0]; }
    public function getWeight(): int { return self::RARITIES[$this->rarity][1]; }
    public function isUnique(): bool { return $this->unique; }
    public function setUnique(bool $unique): static { $this->unique = $unique; return $this; }
    public function getTags(): array { return $this->tags; }
    public function getQuantity(): string { return $this->quantity; }
    public function setQuantity(?string $quantity): static { $this->quantity = trim((string) $quantity) ?: '1'; return $this; }
    public function isGold(): bool { return $this->gold; }
    public function setGold(bool $gold): static { $this->gold = $gold; return $this; }
    public function getCategory(): ?string { return $this->category; }
    public function setCategory(?string $category): static { $this->category = $category; return $this; }
    public function getDisposition(): ?string { return $this->disposition; }
    public function setDisposition(?string $disposition): static { $this->disposition = $disposition; return $this; }
    public function getDispositionLabel(): ?string { return self::DISPOSITIONS[$this->disposition] ?? null; }
    public function getComposition(): ?string { return $this->composition; }
    public function setComposition(?string $composition): static { $this->composition = $composition; return $this; }
    public function getUsedAt(): ?\DateTimeImmutable { return $this->usedAt; }
    public function setUsedAt(?\DateTimeImmutable $usedAt): static { $this->usedAt = $usedAt; return $this; }

    /** Lowercased, trimmed, without duplicates */
    public function setTags(array $tags): static
    {
        $this->tags = array_values(array_unique(array_filter(array_map(fn ($t) => mb_strtolower(trim($t)), $tags))));
        return $this;
    }

    /** Untagged entries happen anywhere; otherwise one shared tag is enough */
    public function matches(array $tags): bool
    {
        return !$tags || !$this->tags || array_intersect($this->tags, $tags);
    }

    /** Still in the draws */
    public function isAvailable(): bool
    {
        return !$this->unique || !$this->usedAt;
    }
}
