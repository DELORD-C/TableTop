<?php

namespace App\Entity;

use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;

/** A map image of a game; Game::activeMap is the one players see. Pins and tokens are placed in % of the image. */
#[ORM\Entity]
class Map implements GameAwareInterface
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne(inversedBy: 'maps')]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private Game $game;

    #[ORM\Column(length: 100)]
    private string $name;

    #[ORM\Column(length: 255)]
    private string $image;

    /** @var Collection<int, Pin> */
    #[ORM\OneToMany(targetEntity: Pin::class, mappedBy: 'map', orphanRemoval: true)]
    private Collection $pins;

    /** @var Collection<int, MapToken> */
    #[ORM\OneToMany(targetEntity: MapToken::class, mappedBy: 'map', orphanRemoval: true)]
    private Collection $tokens;

    public function __construct(Game $game, string $name, string $image)
    {
        $this->game = $game;
        $this->name = $name;
        $this->image = $image;
        $this->pins = new ArrayCollection();
        $this->tokens = new ArrayCollection();
    }

    public function getId(): ?int { return $this->id; }
    public function getGame(): ?Game { return $this->game; }
    public function getName(): string { return $this->name; }
    public function setName(string $name): void { $this->name = $name; }
    public function getImage(): string { return $this->image; }

    /** @return Collection<int, Pin> */
    public function getPins(): Collection { return $this->pins; }

    /** @return Collection<int, MapToken> */
    public function getTokens(): Collection { return $this->tokens; }
}
