<?php

namespace App\Entity;

use App\Repository\MusicRepository;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: MusicRepository::class)]
class Music
{
    /**
     * style => [label, bootstrap icon]. A track can have several. All but special are ambiances of Game, played in a loop;
     * special tracks are only played by hand (player's ★ menu).
     */
    public const STYLES = [
        'chill' => ['Chill', 'send'],
        'suspense' => ['Suspense', 'search'],
        'combat' => ['Combat', 'lightning'],
        'boss' => ['Boss', 'fire'],
        self::SPECIAL => ['Spéciales', 'stars'],
    ];
    public const SPECIAL = 'special';

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 255)]
    private ?string $file = null;

    /** @var list<string> keys of STYLES */
    #[ORM\Column(type: 'json')]
    private array $styles = [];

    #[ORM\Column(nullable: true)]
    private ?int $played = null;

    /** Display name set by the MJ; the file name without its extension when empty. */
    #[ORM\Column(length: 255, nullable: true)]
    private ?string $title = null;

    public function getTitle(): ?string
    {
        return $this->title;
    }

    public function setTitle(?string $title): static
    {
        $this->title = $title;

        return $this;
    }

    public function getName(): string
    {
        return $this->title ?? preg_replace('/\.\w+$/', '', (string) $this->file);
    }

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

    /** @return list<string> */
    public function getStyles(): array
    {
        return $this->styles;
    }

    /** Unknown styles are dropped, the order of STYLES is kept. */
    public function setStyles(array $styles): static
    {
        $this->styles = array_values(array_intersect(array_keys(self::STYLES), $styles));

        return $this;
    }

    public function hasStyle(string $style): bool
    {
        return \in_array($style, $this->styles, true);
    }

    public function getPlayed(): ?int
    {
        return $this->played;
    }

    public function setPlayed(?int $played): static
    {
        $this->played = $played;

        return $this;
    }
}
