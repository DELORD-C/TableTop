<?php

namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;

/**
 * A chat message (App\Controller\ChatController). No recipient = the players' group conversation, the MJ never sees it.
 * ptitar = a conversation with Ptitar (App\Service\Ptitar): the player writes with no recipient, Ptitar answers with no sender.
 * Not GameAwareInterface on purpose: a message must not bump game.version and refresh every open page, the chat polls on its own.
 */
#[ORM\Entity]
#[ORM\Index(columns: ['game_id', 'id'])]
class Message
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private Game $game;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: true, onDelete: 'CASCADE')]
    private ?Player $sender;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: true, onDelete: 'CASCADE')]
    private ?Player $recipient;

    #[ORM\Column(type: 'text')]
    private string $body;

    #[ORM\Column]
    private \DateTimeImmutable $createdAt;

    #[ORM\Column(options: ['default' => false])]
    private bool $ptitar;

    /** No sender nor recipient: Ptitar speaking up in the players' group (App\Service\Ptitar::react()), $game is then required. */
    public function __construct(?Player $sender, ?Player $recipient, string $body, bool $ptitar = false, ?Game $game = null)
    {
        $this->game = $game ?? ($sender ?? $recipient)->getGame();
        $this->ptitar = $ptitar;
        $this->sender = $sender;
        $this->recipient = $recipient;
        $this->body = $body;
        $this->createdAt = new \DateTimeImmutable();
    }

    public function getId(): ?int { return $this->id; }
    public function getGame(): Game { return $this->game; }
    public function getSender(): ?Player { return $this->sender; }
    public function getRecipient(): ?Player { return $this->recipient; }
    public function getBody(): string { return $this->body; }
    public function isPtitar(): bool { return $this->ptitar; }
    public function getCreatedAt(): \DateTimeImmutable { return $this->createdAt; }
}
