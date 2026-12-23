<?php

namespace App\Entity;

use App\DataClass\WowIcons;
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
    /** Effect fields => label: what it costs (PV / PM / PC), once a day, damage (d6 count + fixed) */
    public const EFFECTS = ['PV' => 'PV', 'PM' => 'PM', 'PC' => 'PC', 'dmgDice' => 'Dégâts (d6)', 'dmgFixed' => 'Dégâts fixes', 'daily' => '1 fois par jour'];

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

    /** Key of the catalog entry a line the player wrote was copied to (the granted ones use $ref), see catalogKey() */
    #[ORM\Column(length: 120, nullable: true)]
    private ?string $catalog = null;

    /** WoW icon (WowIcons::ABILITIES), none shows no picture */
    #[ORM\Column(length: 64, nullable: true)]
    private ?string $icon = null;

    /** @var array<string, int> see EFFECTS, only what is set */
    #[ORM\Column(type: Types::JSON)]
    private array $effects = [];

    #[ORM\Column(length: 10, nullable: true)]
    private ?string $pending = null;

    #[ORM\Column(length: 120, nullable: true)]
    private ?string $pendingTitle = null;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $pendingDescription = null;

    #[ORM\Column(type: Types::JSON, nullable: true)]
    private ?array $pendingEffects = null;

    #[ORM\Column(length: 64, nullable: true)]
    private ?string $pendingIcon = null;

    #[ORM\Column(nullable: true)]
    private ?\DateTimeImmutable $pendingAt = null;

    public function __construct(Player $player, string $type, string $title = '', string $description = '', array $effects = [], ?string $icon = null)
    {
        if (!isset(self::TYPES[$type])) {
            throw new \InvalidArgumentException('Unknown ability type ' . $type);
        }
        $this->player = $player;
        $this->type = $type;
        $this->setText($title, $description, $effects);
        $this->setIcon($icon);
    }

    /** @return array<string, int> effects of a form or of the catalog, cleaned: known keys, 0 to 99, only what is set; none for a passive */
    public static function cleanEffects(array $raw, string $type = 'active'): array
    {
        $effects = [];
        if ('passive' === $type) {
            return $effects; // a passive is only a description
        }
        foreach (array_keys(self::EFFECTS) as $key) {
            $value = 'daily' === $key ? (int) \in_array($raw[$key] ?? 0, [1, '1', true, 'on'], true) : min(99, max(0, (int) ($raw[$key] ?? 0)));
            $value && $effects[$key] = $value;
        }
        return $effects;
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
    public function setCatalog(?string $catalog): self { $this->catalog = $catalog; return $this; }

    /** The catalog entry this line mirrors, if it still exists in these rules */
    public function catalogKey(\App\DataClass\Rules $rules): ?string
    {
        foreach ([$this->catalog, $this->ref] as $key) {
            if (null !== $key && $rules->ability($key)) {
                return $key;
            }
        }
        return null;
    }
    public function getPendingAt(): ?\DateTimeImmutable { return $this->pendingAt; }

    /** What the player sees: their proposal while it waits */
    public function getShownTitle(): string { return self::EDIT === $this->pending ? $this->pendingTitle : $this->title; }
    public function getShownDescription(): string { return self::EDIT === $this->pending ? $this->pendingDescription : $this->description; }
    public function getEffects(): array { return 'passive' === $this->type ? [] : $this->effects; }
    /** Whether its cost (PV / PM / PC) fits in what the character has right now */
    public function isAffordable(): bool
    {
        foreach (['PV', 'PM', 'PC'] as $stat) {
            if (($this->getEffects()[$stat] ?? 0) > ($this->player->{'get' . $stat}() ?? 0)) {
                return false;
            }
        }
        return true;
    }

    public function getIcon(): ?string { return $this->icon; }
    public function getShownIcon(): ?string { return self::EDIT === $this->pending ? $this->pendingIcon : $this->icon; }
    public function setIcon(?string $icon): self { $this->icon = WowIcons::ability($icon); return $this; }
    public function getShownEffects(): array { return self::EDIT === $this->pending ? self::cleanEffects($this->pendingEffects ?? [], $this->type) : $this->getEffects(); }

    /** @param array|null $effects null keeps the current ones */
    public function setText(string $title, string $description, ?array $effects = null): self
    {
        $this->title = mb_substr(trim($title), 0, 120);
        $this->description = trim($description);
        null === $effects || $this->effects = self::cleanEffects($effects, $this->type);
        return $this;
    }

    /** A player's change. Returns true when a new request starts (to notify the MJ). */
    public function propose(string $pending, ?string $title = null, ?string $description = null, ?array $effects = null, ?string $icon = null): bool
    {
        $new = null === $this->pending;
        $icon = WowIcons::ability($icon);
        if (self::ADD === $this->pending) {
            if (self::EDIT === $pending) {
                $this->setText($title, $description, $effects)->setIcon($icon); // still an addition, with its new text
            }
            return false; // REMOVE of an addition: the caller deletes it
        }
        $effects = self::cleanEffects($effects ?? $this->getShownEffects(), $this->type);
        if (self::EDIT === $pending && mb_substr(trim($title), 0, 120) === $this->title && trim($description) === $this->description && $effects === $this->getEffects() && $icon === $this->icon) {
            $this->clearPending(); // typed back the current text: request withdrawn
            return false;
        }
        $this->pending = $pending;
        $this->pendingTitle = self::EDIT === $pending ? mb_substr(trim($title), 0, 120) : null;
        $this->pendingDescription = self::EDIT === $pending ? trim($description) : null;
        $this->pendingEffects = self::EDIT === $pending ? $effects : null;
        $this->pendingIcon = self::EDIT === $pending ? $icon : null;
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
            $this->setText($this->pendingTitle, $this->pendingDescription, $this->pendingEffects ?? [])->setIcon($this->pendingIcon);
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
        $this->pending = $this->pendingTitle = $this->pendingDescription = $this->pendingEffects = $this->pendingIcon = null;
        $this->pendingAt = null;
    }
}
