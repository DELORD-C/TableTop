<?php

namespace App\Entity;

use App\DataClass\WowIcons;
use Doctrine\ORM\Mapping as ORM;

/** A character (player) or a PNJ placed on a map. A player may move their own token, the MJ any. */
#[ORM\Entity]
#[ORM\UniqueConstraint(columns: ['map_id', 'player_id'])]
class MapToken implements GameAwareInterface
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne(inversedBy: 'tokens')]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private Map $map;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(onDelete: 'CASCADE')]
    private ?Player $player = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(onDelete: 'SET NULL')]
    private ?PNJ $pnj = null;

    #[ORM\Column(length: 255)]
    private string $name;

    #[ORM\Column]
    private float $x = 50;

    #[ORM\Column]
    private float $y = 50;

    /** PNJ the players don't see yet */
    #[ORM\Column]
    private bool $hidden = false;

    public static function forPlayer(Map $map, Player $player): self
    {
        $token = new self($map, $player->getUsername());
        $token->player = $player;
        return $token;
    }

    public static function forPnj(Map $map, PNJ $pnj, string $name): self
    {
        $token = new self($map, $name);
        $token->pnj = $pnj;
        $token->hidden = true;
        return $token;
    }

    private function __construct(Map $map, string $name)
    {
        $this->map = $map;
        $this->name = mb_substr($name, 0, 255);
    }

    public function getId(): ?int { return $this->id; }
    public function getMap(): Map { return $this->map; }
    public function getGame(): ?Game { return $this->map->getGame(); }
    public function getPlayer(): ?Player { return $this->player; }
    public function getPnj(): ?PNJ { return $this->pnj; }
    public function getName(): string { return $this->name; }
    public function getX(): float { return $this->x; }
    public function getY(): float { return $this->y; }
    public function isHidden(): bool { return $this->hidden; }
    public function setHidden(bool $hidden): void { $this->hidden = $hidden; }

    public function moveTo(float $x, float $y): void
    {
        $this->x = max(0, min(100, $x));
        $this->y = max(0, min(100, $y));
    }

    /** URL of the picture: a player's race / class / spec icon, a PNJ's token */
    public function getPicture(): string
    {
        return $this->player?->getPortrait() ?? $this->pnj?->getPicture() ?? WowIcons::path(WowIcons::UNKNOWN);
    }
}
