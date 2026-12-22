<?php

namespace App\Entity;

use App\Repository\MusicRepository;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: MusicRepository::class)]
class Music
{
    /** list value => label; the keys are the ambiances of Game and of /api/playlists */
    public const LISTS = [0 => 'Chill', 1 => 'Suspense', 2 => 'Combat'];

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 255)]
    private ?string $file = null;

    #[ORM\Column]
    private ?int $list = null;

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

    public function getList(): ?int
    {
        return $this->list;
    }

    public function setList(int $list): static
    {
        $this->list = $list;

        return $this;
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
