<?php

namespace App\Repository;

use App\Entity\Draw;
use App\Entity\Game;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/** @extends ServiceEntityRepository<Draw> */
class DrawRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Draw::class);
    }

    /** @return Draw[] newest first */
    public function findHistory(Game $game, string $kind): array
    {
        return $this->findBy(['game' => $game, 'kind' => $kind], ['id' => \SortDirection::Descending]);
    }

    /** @return Draw[] loots waiting for a player's choice */
    public function findPending(Game $game): array
    {
        return $this->findBy(['game' => $game, 'pending' => true], ['id' => \SortDirection::Ascending]);
    }
}
