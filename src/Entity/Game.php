<?php

namespace App\Entity;

use App\DataClass\Conditions;
use App\DataClass\Rules;
use App\Repository\GameRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: GameRepository::class)]
class Game
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $notes = null;

    /** Only the MJ reads these */
    #[ORM\Column(type: Types::TEXT, nullable: true)]
    #[\Symfony\Component\Serializer\Attribute\Ignore]
    private ?string $mjNotes = null;

    /** What Ptitar knows (App\Service\Ptitar): lore, past sessions, revelations. Written by the MJ, never shown to players. */
    #[ORM\Column(type: Types::TEXT, nullable: true)]
    #[\Symfony\Component\Serializer\Attribute\Ignore]
    private ?string $ptitarMemory = null;

    /** @var Collection<int, Map> */
    #[ORM\OneToMany(mappedBy: 'game', targetEntity: Map::class)]
    #[ORM\OrderBy(['name' => \SortDirection::Ascending])]
    private Collection $maps;

    /** The map players see */
    #[ORM\ManyToOne]
    #[ORM\JoinColumn(onDelete: 'SET NULL')]
    private ?Map $activeMap = null;

    #[ORM\OneToMany(mappedBy: 'game', targetEntity: Player::class, orphanRemoval: true)]
    private Collection $players;

    #[ORM\OneToMany(mappedBy: 'game', targetEntity: Pin::class, orphanRemoval: true)]
    private Collection $pins;

    #[ORM\OneToMany(mappedBy: 'game', targetEntity: PNJ::class, orphanRemoval: true)]
    private Collection $PNJs;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $name = null;

    #[ORM\Column(length: 255)]
    private ?string $password = null;

    #[ORM\OneToOne(mappedBy: 'game', cascade: ['persist', 'remove'])]
    private ?Inventory $inventory = null;

    #[ORM\Column(length: 255)]
    private ?string $ambiance = null;

    /** Level of every character of the game: they always level up together (MJ's level up, TableController::levelUp) */
    #[ORM\Column(options: ['default' => 1])]
    private int $level = 1;

    /** Character rules of this game edited on /mj/rules (App\DataClass\Rules::toArray), null: the files of data/rules/ */
    #[ORM\Column(type: Types::JSON, nullable: true)]
    private ?array $rules = null;

    private ?Rules $rulesCache = null;

    /** Fight states the MJ set up (App\DataClass\Conditions), key => state, null: Conditions::DEFAULTS */
    #[ORM\Column(type: Types::JSON, nullable: true)]
    private ?array $conditions = null;

    /** Long rests taken by the group (MJ's rest, TableController::rest): a higher count plays the rest animation */
    #[ORM\Column(options: ['default' => 0])]
    private int $rests = 0;

    /** Players' requests apply at once, as if the MJ had made them (/mj/requests switch) */
    #[ORM\Column(options: ['default' => false])]
    private bool $autoApprove = false;

    /** Bumped by GameVersionListener on every change, polled by assets/js/live.js. */
    #[ORM\Column(options: ['default' => 0])]
    private int $version = 0;

    /**
     * @var Collection<int, Sound>
     */
    #[ORM\OneToMany(targetEntity: Sound::class, mappedBy: 'game', orphanRemoval: true)]
    private Collection $sounds;

    public function __construct()
    {
        $this->players = new ArrayCollection();
        $this->pins = new ArrayCollection();
        $this->maps = new ArrayCollection();
        $this->PNJs = new ArrayCollection();
        $this->sounds = new ArrayCollection();
        $this->ambiance = "chill";
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getMjNotes(): ?string
    {
        return $this->mjNotes;
    }

    public function setMjNotes(?string $mjNotes): self
    {
        $this->mjNotes = $mjNotes;
        return $this;
    }

    public function getNotes(): ?string
    {
        return $this->notes;
    }

    public function setNotes(?string $notes): self
    {
        $this->notes = $notes;

        return $this;
    }


    /** @return Collection<int, Map> */
    public function getMaps(): Collection
    {
        return $this->maps;
    }

    public function getActiveMap(): ?Map
    {
        return $this->activeMap;
    }

    public function setActiveMap(?Map $map): self
    {
        $this->activeMap = $map;

        return $this;
    }

    /**
     * @return Collection<int, Player>
     */
    public function getPlayers(): Collection
    {
        return $this->players;
    }

    /** Characters who fight: a class and not declared dead (PNJ::scaledPVM) */
    #[\Symfony\Component\Serializer\Attribute\Ignore]
    public function getHeroCount(): int
    {
        return \count($this->players->filter(fn (Player $p) => $p->getClass() && !$p->isDead()));
    }

    /** @return ActiveEffect[] effects added or removed by players, waiting for the MJ */
    #[\Symfony\Component\Serializer\Attribute\Ignore]
    public function getPendingEffects(): array
    {
        $effects = array_merge(...array_map(fn (Player $p) => $p->getEffects(), $this->players->toArray()));
        return array_values(array_filter($effects, fn (ActiveEffect $e) => null !== $e->getPending()));
    }

    /** @return ActiveEffect[] one copy of each group effect (ActiveEffect::$groupKey) */
    #[\Symfony\Component\Serializer\Attribute\Ignore]
    public function getGroupEffects(): array
    {
        $effects = [];
        foreach ($this->players as $player) {
            foreach ($player->getEffects() as $effect) {
                $effect->getGroupKey() && $effects[$effect->getGroupKey()] ??= $effect;
            }
        }
        return array_values($effects);
    }

    public function addPlayer(Player $player): self
    {
        if (!$this->players->contains($player)) {
            $this->players->add($player);
            $player->setGame($this);
        }

        return $this;
    }

    public function removePlayer(Player $player): self
    {
        if ($this->players->removeElement($player)) {
            // set the owning side to null (unless already changed)
            if ($player->getGame() === $this) {
                $player->setGame(null);
            }
        }

        return $this;
    }

    /**
     * @return Collection<int, Pin>
     */
    public function getPins(): Collection
    {
        return $this->pins;
    }

    public function addPin(Pin $pin): self
    {
        if (!$this->pins->contains($pin)) {
            $this->pins->add($pin);
            $pin->setGame($this);
        }

        return $this;
    }

    public function removePin(Pin $pin): self
    {
        if ($this->pins->removeElement($pin)) {
            // set the owning side to null (unless already changed)
            if ($pin->getGame() === $this) {
                $pin->setGame(null);
            }
        }

        return $this;
    }

    /**
     * @return Collection<int, PNJ>
     */
    public function getPNJs(): Collection
    {
        return $this->PNJs;
    }

    public function addPNJ(PNJ $pNJ): self
    {
        if (!$this->PNJs->contains($pNJ)) {
            $this->PNJs->add($pNJ);
            $pNJ->setGame($this);
        }

        return $this;
    }

    public function removePNJ(PNJ $pNJ): self
    {
        if ($this->PNJs->removeElement($pNJ)) {
            // set the owning side to null (unless already changed)
            if ($pNJ->getGame() === $this) {
                $pNJ->setGame(null);
            }
        }

        return $this;
    }

    public function getName(): ?string
    {
        return $this->name;
    }

    public function setName(?string $name): self
    {
        $this->name = $name;

        return $this;
    }

    public function getPassword(): ?string
    {
        return $this->password;
    }

    public function setPassword(string $password): self
    {
        $this->password = $password;

        return $this;
    }

    public function getInventory(): ?Inventory
    {
        return $this->inventory;
    }

    public function setInventory(Inventory $inventory): static
    {
        // set the owning side of the relation if necessary
        if ($inventory->getGame() !== $this) {
            $inventory->setGame($this);
        }

        $this->inventory = $inventory;

        return $this;
    }

    public function getVersion(): int
    {
        return $this->version;
    }

    public function getLevel(): int
    {
        return $this->level;
    }

    public function isAutoApprove(): bool
    {
        return $this->autoApprove;
    }

    public function setAutoApprove(bool $autoApprove): static
    {
        $this->autoApprove = $autoApprove;

        return $this;
    }

    public function getRests(): int
    {
        return $this->rests;
    }

    public function rest(): static
    {
        $this->rests++;

        return $this;
    }

    public function getRules(): Rules
    {
        return $this->rulesCache ??= $this->rules ? new Rules(...$this->rules) : Rules::get();
    }

    public function setRules(Rules $rules): static
    {
        $this->rules = $rules->toArray();
        $this->rulesCache = $rules;

        return $this;
    }

    /** @return array<string, array> key => state, every key set (Conditions::clean), with "lines": what it does (Conditions::describe) */
    public function getConditions(): array
    {
        return array_map(fn (array $s) => ($s = Conditions::clean($s)) + ['lines' => Conditions::describe($s)], $this->conditions ?? Conditions::DEFAULTS);
    }

    public function setConditions(array $conditions): static
    {
        $this->conditions = array_map(Conditions::clean(...), $conditions);

        return $this;
    }

    public function levelUp(): static
    {
        $this->level++;

        return $this;
    }

    /** One of Sound::DEFAULTS, e.g. to play it after an action (assets/js/sound.js playSfx) */
    public function getSound(string $code): ?Sound
    {
        return $this->sounds->findFirst(fn ($i, Sound $sound) => $sound->getCode() === $code);
    }

    public function getAmbiance(): ?string
    {
        return $this->ambiance;
    }

    public function setAmbiance(string $ambiance): static
    {
        $this->ambiance = $ambiance;

        return $this;
    }

    /**
     * @return Collection<int, Sound>
     */
    public function getSounds(): Collection
    {
        return $this->sounds;
    }

    public function addSound(Sound $sound): static
    {
        if (!$this->sounds->contains($sound)) {
            $this->sounds->add($sound);
            $sound->setGame($this);
        }

        return $this;
    }

    public function removeSound(Sound $sound): static
    {
        if ($this->sounds->removeElement($sound)) {
            // set the owning side to null (unless already changed)
            if ($sound->getGame() === $this) {
                $sound->setGame(null);
            }
        }

        return $this;
    }

    public function getPtitarMemory(): ?string
    {
        return $this->ptitarMemory;
    }

    public function setPtitarMemory(?string $ptitarMemory): static
    {
        $this->ptitarMemory = $ptitarMemory;

        return $this;
    }
}
