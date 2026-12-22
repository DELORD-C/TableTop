<?php

namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;

/** A browser/device a player allowed to receive Web Push notifications on. */
#[ORM\Entity]
#[ORM\UniqueConstraint(columns: ['endpoint_hash'])]
class PushSubscription
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private Player $player;

    #[ORM\Column(type: 'text')]
    private string $endpoint;

    /** Endpoints are long URLs: unique on their hash. */
    #[ORM\Column(length: 64)]
    private string $endpointHash;

    #[ORM\Column(length: 255)]
    private string $p256dh;

    #[ORM\Column(length: 255)]
    private string $auth;

    public function __construct(Player $player, string $endpoint, string $p256dh, string $auth)
    {
        $this->player = $player;
        $this->endpoint = $endpoint;
        $this->endpointHash = hash('sha256', $endpoint);
        $this->p256dh = $p256dh;
        $this->auth = $auth;
    }

    public function getPlayer(): Player { return $this->player; }
    public function setPlayer(Player $player): void { $this->player = $player; }
    public function getEndpoint(): string { return $this->endpoint; }
    public function getP256dh(): string { return $this->p256dh; }
    public function getAuth(): string { return $this->auth; }
}
