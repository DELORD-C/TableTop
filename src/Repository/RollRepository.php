<?php

namespace App\Repository;

use App\Entity\Game;
use App\Entity\Roll;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/** @extends ServiceEntityRepository<Roll> */
class RollRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Roll::class);
    }

    /** @return Roll[] newest first; hidden rolls only for the MJ */
    public function findLatest(Game $game, bool $withHidden, int $limit = 50): array
    {
        $qb = $this->createQueryBuilder('r')
            ->join('r.player', 'p')->addSelect('p')
            ->where('p.game = :game')->setParameter('game', $game)
            ->orderBy('r.id', \SortDirection::Descending)
            ->setMaxResults($limit);
        if (!$withHidden) {
            $qb->andWhere('r.hidden = false');
        }
        return $qb->getQuery()->getResult();
    }
}
