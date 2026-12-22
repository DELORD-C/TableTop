<?php

namespace App\Service;

use App\Entity\Player;
use App\Entity\PNJ;
use App\Repository\PlayerRepository;
use App\Repository\PNJRepository;
use Doctrine\ORM\EntityManagerInterface;

class FightSetter
{
    function __construct(
        private readonly PNJRepository $PNJRepository,
        private readonly PlayerRepository $playerRepository,
        private readonly EntityManagerInterface $em
    ) {}

    public function setPlaying(Player|PNJ $entity): void
    {
        $game = $entity->getGame();
        foreach ([$this->PNJRepository, $this->playerRepository] as $repository) {
            foreach ($repository->findBy(['isPlaying' => true, 'game' => $game]) as $playing) {
                $playing->setIsPlaying(false);
            }
        }

        $entity->setIsPlaying(true);
        $this->em->flush();
    }

    public function toggleFighting(Player|PNJ $entity): bool
    {
        $entity->setIsFighting(!$entity->isIsFighting());
        if (!$entity->isIsFighting()) {
            $entity->setIsPlaying(false);
        }
        $this->em->flush();

        return $entity->isIsFighting();
    }
}
