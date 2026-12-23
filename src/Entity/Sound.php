<?php

namespace App\Entity;

use App\Repository\SoundRepository;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: SoundRepository::class)]
#[ORM\UniqueConstraint(columns: ['game_id', 'code'])]
class Sound implements GameAwareInterface
{
    /** Sounds every game has (migration Version20261223120000), played by the app itself (level up...): they can't be deleted. code => label */
    public const DEFAULTS = [
        'victory' => 'Victoire',
        'levelup' => 'Niveau supérieur',
        'fireball' => 'Boule de feu',
        'critical' => 'Réussite critique',
        'critical-failure' => 'Échec critique',
    ];

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 255)]
    private ?string $file = null;

    #[ORM\Column(length: 255)]
    private ?string $icon = null;

    /** Set for the default sounds only (DEFAULTS) */
    #[ORM\Column(length: 30, nullable: true)]
    private ?string $code = null;

    #[ORM\ManyToOne(inversedBy: 'sounds')]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]

    private ?Game $game = null;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getFile(): ?string
    {
        return $this->file;
    }

    public function setFile(string $file): static
    {
        $this->file = $file;

        return $this;
    }

    public function getIcon(): ?string
    {
        return $this->icon;
    }

    public function setIcon(string $icon): static
    {
        $this->icon = $icon;

        return $this;
    }

    public function getCode(): ?string
    {
        return $this->code;
    }

    public function getGame(): ?Game
    {
        return $this->game;
    }

    public function setGame(?Game $game): static
    {
        $this->game = $game;

        return $this;
    }
}
