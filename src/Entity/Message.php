<?php

namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;

/**
 * A chat message (App\Controller\ChatController). No recipient = the players' group conversation, the MJ never sees it.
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
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private Player $sender;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: true, onDelete: 'CASCADE')]
    private ?Player $recipient;

    #[ORM\Column(type: 'text')]
    private string $body;

    #[ORM\Column]
    private \DateTimeImmutable $createdAt;

    public function __construct(Player $sender, ?Player $recipient, string $body)
    {
        $this->game = $sender->getGame();
        $this->sender = $sender;
        $this->recipient = $recipient;
        $this->body = $body;
        $this->createdAt = new \DateTimeImmutable();
    }

    public function getId(): ?int { return $this->id; }
    public function getGame(): Game { return $this->game; }
    public function getSender(): Player { return $this->sender; }
    public function getRecipient(): ?Player { return $this->recipient; }
    public function getBody(): string { return $this->body; }
    public function getCreatedAt(): \DateTimeImmutable { return $this->createdAt; }
}
