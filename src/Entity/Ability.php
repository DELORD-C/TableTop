<?php

namespace App\Entity;

use App\Repository\AbilityRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

/**
 * One line of a character's active or passive abilities (repeater on the sheet).
 * A player's add / edit / remove waits for the MJ: $pending says which, the proposed text sits in pendingTitle / pendingDescription
 * (an added line holds its text in title / description directly). The MJ resolves it on /mj/requests, their own changes apply at once.
 */
#[ORM\Entity(repositoryClass: AbilityRepository::class)]
class Ability implements GameAwareInterface
{
    public const TYPES = ['active' => 'Capacités actives', 'passive' => 'Capacités passives'];
    public const ADD = 'add';
    public const EDIT = 'edit';
    public const REMOVE = 'remove';

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne(inversedBy: 'abilities')]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private Player $player;

    #[ORM\Column(length: 10)]
    private string $type;

    #[ORM\Column(length: 120)]
    private string $title = '';

    #[ORM\Column(type: Types::TEXT)]
    private string $description = '';

    /** Key in data/rules/abilities.php when the rules gave it or the player picked it, slot id (Rules::slots) when the player wrote it for a level */
    #[ORM\Column(length: 120, nullable: true)]
    private ?string $ref = null;

    #[ORM\Column(length: 10, nullable: true)]
    private ?string $pending = null;

    #[ORM\Column(length: 120, nullable: true)]
    private ?string $pendingTitle = null;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $pendingDescription = null;

    #[ORM\Column(nullable: true)]
    private ?\DateTimeImmutable $pendingAt = null;

    public function __construct(Player $player, string $type, string $title = '', string $description = '')
    {
        if (!isset(self::TYPES[$type])) {
            throw new \InvalidArgumentException('Unknown ability type ' . $type);
        }
        $this->player = $player;
        $this->type = $type;
        $this->setText($title, $description);
    }

    public function getId(): ?int { return $this->id; }
    public function getPlayer(): Player { return $this->player; }
    public function getGame(): ?Game { return $this->player->getGame(); }
    public function getType(): string { return $this->type; }
    public function getTypeLabel(): string { return self::TYPES[$this->type]; }
    public function getTitle(): string { return $this->title; }
    public function getDescription(): string { return $this->description; }
    public function getPending(): ?string { return $this->pending; }
    public function getRef(): ?string { return $this->ref; }
    public function setRef(?string $ref): self { $this->ref = $ref; return $this; }
    public function getPendingAt(): ?\DateTimeImmutable { return $this->pendingAt; }

    /** What the player sees: their proposal while it waits */
    public function getShownTitle(): string { return self::EDIT === $this->pending ? $this->pendingTitle : $this->title; }
    public function getShownDescription(): string { return self::EDIT === $this->pending ? $this->pendingDescription : $this->description; }

    public function setText(string $title, string $description): self
    {
        $this->title = mb_substr(trim($title), 0, 120);
        $this->description = trim($description);
        return $this;
    }

    /** A player's change. Returns true when a new request starts (to notify the MJ). */
    public function propose(string $pending, ?string $title = null, ?string $description = null): bool
    {
        $new = null === $this->pending;
        if (self::ADD === $this->pending) {
            if (self::EDIT === $pending) {
                $this->setText($title, $description); // still an addition, with its new text
            }
            return false; // REMOVE of an addition: the caller deletes it
        }
        if (self::EDIT === $pending && mb_substr(trim($title), 0, 120) === $this->title && trim($description) === $this->description) {
            $this->clearPending(); // typed back the current text: request withdrawn
            return false;
        }
        $this->pending = $pending;
        $this->pendingTitle = self::EDIT === $pending ? mb_substr(trim($title), 0, 120) : null;
        $this->pendingDescription = self::EDIT === $pending ? trim($description) : null;
        $this->pendingAt = new \DateTimeImmutable();
        return $new;
    }

    public function markAdded(): self
    {
        $this->pending = self::ADD;
        $this->pendingAt = new \DateTimeImmutable();
        return $this;
    }

    /** MJ accepts: returns false when the line must be deleted */
    public function approve(): bool
    {
        if (self::REMOVE === $this->pending) {
            return false;
        }
        if (self::EDIT === $this->pending) {
            $this->setText($this->pendingTitle, $this->pendingDescription);
        }
        $this->clearPending();
        return true;
    }

    /** MJ refuses: returns false when the line must be deleted (refused addition) */
    public function reject(): bool
    {
        $keep = self::ADD !== $this->pending;
        $this->clearPending();
        return $keep;
    }

    public function clearPending(): void
    {
        $this->pending = $this->pendingTitle = $this->pendingDescription = null;
        $this->pendingAt = null;
    }
}
