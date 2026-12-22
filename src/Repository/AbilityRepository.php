<?php

namespace App\Repository;

use App\Entity\Ability;
use App\Entity\Game;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/** @extends ServiceEntityRepository<Ability> */
class AbilityRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Ability::class);
    }

    /** @return Ability[] lines waiting for the MJ */
    public function findPending(Game $game): array
    {
        return $this->createQueryBuilder('a')
            ->join('a.player', 'p')
            ->where('p.game = :game')->andWhere('a.pending IS NOT NULL')
            ->setParameter('game', $game)
            ->orderBy('a.pendingAt', \SortDirection::Ascending)
            ->getQuery()->getResult();
    }
}
