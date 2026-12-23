<?php

namespace App\Service;

use App\Entity\ChangeRequest;
use App\Entity\Game;
use App\Entity\Inventory\Item;
use App\Entity\Player;
use App\Repository\ChangeRequestRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\SecurityBundle\Security;

/**
 * Guarded changes: the MJ applies them at once, a player's become a ChangeRequest the MJ validates (/mj/requests).
 * Asking the current value again withdraws the pending request. The caller flushes.
 */
final class ChangeRequests
{
    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly ChangeRequestRepository $requests,
        private readonly PushNotifier $notifier,
        private readonly Security $security,
    ) {}

    /** @param bool $gainsOnly a decrease is applied at once (inventory, gold) */
    public function change(Player $player, string $field, int $value, bool $gainsOnly = false): void
    {
        $this->submit(new ChangeRequest($player, $field, $value), $gainsOnly);
    }

    /** More of an item (or the count of a new, pending one) */
    public function changeItem(Player $player, Item $item, int $value): void
    {
        $this->submit(ChangeRequest::forItem($player, $item, $value), true);
    }

    /** The value the player is waiting for, else the current one: base for +/- steps */
    public function expected(Player $player, string $field): ?int
    {
        $pending = $this->requests->findOneBy(['player' => $player, 'field' => $field]);
        if ($pending || str_starts_with($field, 'item:')) {
            return $pending?->getValue(); // items: the caller falls back to the count
        }
        return (new ChangeRequest($player, $field, 0))->getCurrent();
    }

    private function submit(ChangeRequest $request, bool $gainsOnly): void
    {
        $pending = $this->requests->findOneBy(['player' => $request->getPlayer(), 'field' => $request->getField()]);
        $current = $request->getCurrent() ?? 0;
        $value = $request->getValue();

        if ($this->security->isGranted('ROLE_MJ') || $request->getGame()?->isAutoApprove() || ($gainsOnly && $value < $current)) {
            $request->apply();
            $pending && $this->em->remove($pending);
        } elseif ($value === $current) {
            $pending && $this->em->remove($pending); // typed back the current value: request withdrawn
        } elseif ($pending) {
            $pending->setValue($value);
        } else {
            $this->em->persist($request);
            $this->notifyMj($request);
        }
    }

    private function notifyMj(ChangeRequest $request): void
    {
        $this->notify($request->getGame(), sprintf('%s %s → %s', $request->getLabel(), $request->show($request->getCurrent()), $request->show($request->getValue())));
    }

    /** Push to the MJ of the game: "Demande de <player>" */
    public function notify(Game $game, string $text): void
    {
        $who = $this->security->getUser();
        foreach ($game->getPlayers() as $mj) {
            if (\in_array('ROLE_MJ', $mj->getRoles(), true)) {
                $this->notifier->notify($mj, 'Demande de ' . ($who instanceof Player ? $who->getUsername() : '?'), $text, '/mj/requests');
            }
        }
    }
}
