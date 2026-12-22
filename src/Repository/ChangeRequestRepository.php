<?php

namespace App\Repository;

use App\Entity\ChangeRequest;
use App\Entity\Game;
use App\Entity\Player;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/** @extends ServiceEntityRepository<ChangeRequest> */
class ChangeRequestRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, ChangeRequest::class);
    }

    /** @return ChangeRequest[] */
    public function findForGame(Game $game): array
    {
        return $this->createQueryBuilder('r')
            ->join('r.player', 'p')
            ->where('p.game = :game')
            ->setParameter('game', $game)
            ->orderBy('r.createdAt', \SortDirection::Ascending)
            ->getQuery()->getResult();
    }

    /** @return array<string, ChangeRequest> pending requests of a player by field */
    public function findForPlayer(Player $player): array
    {
        $requests = [];
        foreach ($this->findBy(['player' => $player]) as $request) {
            $requests[$request->getField()] = $request;
        }
        return $requests;
    }
}
