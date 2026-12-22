<?php

namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;

/**
 * Last message a player has read in one conversation: unread badges, and "Vu" for the sender.
 * channel: 0 = players' group, otherwise the other player's id. Written in SQL by ChatController (upsert).
 */
#[ORM\Entity]
class ChatRead
{
    #[ORM\Id]
    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private Player $player;

    #[ORM\Id]
    #[ORM\Column]
    private int $channel;

    #[ORM\Column]
    private int $lastRead = 0;
}
