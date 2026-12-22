<?php

namespace App\EventListener;

use App\Entity\Game;
use App\Entity\GameAwareInterface;
use Doctrine\Bundle\DoctrineBundle\Attribute\AsDoctrineListener;
use Doctrine\ORM\Event\OnFlushEventArgs;
use Doctrine\ORM\Event\PostFlushEventArgs;
use Doctrine\ORM\Events;

/**
 * Any write touching a game bumps game.version, so open pages (assets/js/live.js) know they must refresh.
 * Done in SQL after the flush to stay out of the unit of work.
 */
#[AsDoctrineListener(event: Events::onFlush)]
#[AsDoctrineListener(event: Events::postFlush)]
class GameVersionListener
{
    /** @var array<int, Game> */
    private array $games = [];

    public function onFlush(OnFlushEventArgs $args): void
    {
        $uow = $args->getObjectManager()->getUnitOfWork();
        foreach ([
            ...$uow->getScheduledEntityInsertions(),
            ...$uow->getScheduledEntityUpdates(),
            ...$uow->getScheduledEntityDeletions(),
        ] as $entity) {
            $game = $entity instanceof Game ? $entity : ($entity instanceof GameAwareInterface ? $entity->getGame() : null);
            if ($game) {
                $this->games[spl_object_id($game)] = $game;
            }
        }
    }

    public function postFlush(PostFlushEventArgs $args): void
    {
        $ids = array_filter(array_map(fn (Game $game) => $game->getId(), $this->games));
        $this->games = [];
        if ($ids) {
            $args->getObjectManager()->getConnection()->executeStatement(
                'UPDATE game SET version = version + 1 WHERE id IN (' . implode(',', array_map('intval', $ids)) . ')'
            );
        }
    }
}
