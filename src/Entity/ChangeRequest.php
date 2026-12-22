<?php

namespace App\Entity;

use App\Repository\ChangeRequestRepository;
use Doctrine\ORM\Mapping as ORM;

/**
 * A player changed a guarded field of their sheet (maxima, level): the change waits for the MJ.
 * One pending request per player and field, a newer edit replaces the value.
 */
#[ORM\Entity(repositoryClass: ChangeRequestRepository::class)]
#[ORM\UniqueConstraint(columns: ['player_id', 'field'])]
class ChangeRequest implements GameAwareInterface
{
    /** Player fields a player can't change alone => label */
    public const FIELDS = ['PVM' => 'PV max', 'PCM' => 'PC max', 'PMM' => 'PM max', 'lvl' => 'Niveau'];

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

    public function __construct(Player $player, string $field, int $value)
    {
        if (!isset(self::FIELDS[$field])) {
            throw new \InvalidArgumentException('Unguarded field ' . $field);
        }
        $this->player = $player;
        $this->field = $field;
        $this->setValue($value);
    }

    public function getId(): ?int { return $this->id; }
    public function getPlayer(): Player { return $this->player; }
    public function getGame(): ?Game { return $this->player->getGame(); }
    public function getField(): string { return $this->field; }
    public function getLabel(): string { return self::FIELDS[$this->field]; }
    public function getValue(): int { return $this->value; }
    public function getCreatedAt(): \DateTimeImmutable { return $this->createdAt; }

    public function getCurrent(): ?int
    {
        return $this->player->{'get' . ucfirst($this->field)}();
    }

    public function setValue(int $value): void
    {
        $this->value = $value;
        $this->createdAt = new \DateTimeImmutable();
    }

    public function apply(): void
    {
        $this->player->{'set' . ucfirst($this->field)}($this->value);
    }
}
