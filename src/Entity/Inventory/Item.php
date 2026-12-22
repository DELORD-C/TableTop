<?php

namespace App\Entity\Inventory;

use App\Entity\Game;
use App\Entity\GameAwareInterface;
use App\Entity\Player;
use App\Repository\Inventory\ItemRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Serializer\Attribute\Ignore;

#[ORM\Entity(repositoryClass: ItemRepository::class)]
class Item implements GameAwareInterface
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column]
    private ?int $count = null;

    #[ORM\Column(length: 255)]
    private ?string $name = null;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $description = null;

    #[ORM\ManyToOne(inversedBy: 'items')]
    #[ORM\JoinColumn(nullable: false, onDelete: "CASCADE")]
    private ?Category $category = null;

    /** Null: the group's bag */
    #[ORM\ManyToOne]
    #[ORM\JoinColumn(onDelete: 'SET NULL')]
    #[Ignore]
    private ?Player $owner = null;

    /** Added by a player, waits for the MJ (ChangeRequest on "item:id"): count 0 until approved, deleted if rejected */
    #[ORM\Column(options: ['default' => false])]
    private bool $pending = false;

    public function isPending(): bool { return $this->pending; }
    public function setPending(bool $pending): static { $this->pending = $pending; return $this; }

    function __construct(string $name) {
        $this->name = $name;
        $this->count = 1;
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getCount(): ?int
    {
        return $this->count;
    }

    public function setCount(int $count): static
    {
        $this->count = $count;

        return $this;
    }

    public function getName(): ?string
    {
        return $this->name;
    }

    public function setName(string $name): static
    {
        $this->name = $name;

        return $this;
    }

    public function getDescription(): ?string
    {
        return $this->description;
    }

    public function setDescription(?string $description): static
    {
        $this->description = $description;

        return $this;
    }

    #[Ignore]
    public function getGame(): ?Game
    {
        return $this->category?->getGame();
    }

    public function getCategory(): ?Category
    {
        return $this->category;
    }

    public function setCategory(?Category $category): static
    {
        $this->category = $category;

        return $this;
    }

    public function getOwner(): ?Player
    {
        return $this->owner;
    }

    public function setOwner(?Player $owner): static
    {
        $this->owner = $owner;
        return $this;
    }
}
