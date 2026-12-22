<?php

namespace App\Repository;

use App\Entity\Encounter;
use App\Entity\Game;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/** @extends ServiceEntityRepository<Encounter> */
class EncounterRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Encounter::class);
    }

    public function findRunning(Game $game): ?Encounter
    {
        return $this->findOneBy(['game' => $game, 'endedAt' => null], ['id' => \SortDirection::Descending]);
    }

    /** @return Encounter[] newest first */
    public function findHistory(Game $game): array
    {
        return $this->findBy(['game' => $game], ['id' => \SortDirection::Descending]);
    }
}
