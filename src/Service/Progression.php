<?php

namespace App\Service;

use App\DataClass\Rules;
use App\Entity\Ability;
use App\Entity\Player;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;

/**
 * Keeps a character in line with data/rules/ (App\DataClass\Rules) when its race, class, spec or the group level changes,
 * and applies the level choices made on the sheet. Stats move by what the rules add or take away, so the MJ's own
 * adjustments stay. Take a snapshot() before a change, apply() after it; the caller flushes.
 */
final class Progression
{
    public function __construct(private readonly EntityManagerInterface $em) {}

    /** @return array{?string, ?string, ?string, int} */
    public function snapshot(Player $player): array
    {
        return [$player->getRace(), $player->getClass(), $player->getSpec(), $player->getGame()?->getLevel() ?? 1];
    }

    public function apply(Player $player, array $before): void
    {
        $now = $this->snapshot($player);
        if ($now === $before) {
            return;
        }
        $rules = Rules::get();

        $old = $rules->stats(...$before);
        foreach ($rules->stats(...$now) as $stat => $value) {
            $this->gain($player, $stat, $value - $old[$stat]);
        }

        // choices of a race / class / spec the character doesn't have anymore are undone
        $slots = $rules->slots(...$now);
        foreach ($player->getPicks() as $slot => $picked) {
            if (!isset($slots[$slot])) {
                \is_array($picked) && array_walk($picked, fn (int $gain, string $stat) => $this->gain($player, $stat, -$gain));
                $player->removePick($slot);
            }
        }

        // abilities: the granted ones, the picked ones, the ones written for a slot still there; the player's own (no ref) stay
        $keep = [...$rules->grants(...$now), ...array_filter($player->getPicks(), 'is_string'), ...array_keys($slots)];
        $owned = [];
        foreach ($player->getAllAbilities() as $ability) {
            if (null === $ability->getRef()) {
                continue;
            }
            if (\in_array($ability->getRef(), $keep, true)) {
                $owned[] = $ability->getRef();
            } else {
                $player->removeAbility($ability);
                $this->em->remove($ability);
            }
        }
        foreach (array_diff($rules->grants(...$now), $owned) as $key) {
            $this->give($player, $key);
        }
    }

    /**
     * A level choice made on the sheet (Rules::openSlots). choose: "option" index; points: "strength", "intel", "social";
     * create: "type", "title", "description", waits for the MJ unless $mj. Returns what to tell the MJ.
     */
    public function pick(Player $player, string $slot, array $data, bool $mj): string
    {
        $open = Rules::get()->openSlots($player)[$slot] ?? throw new BadRequestHttpException('Not an open choice');
        $chosen = Rules::get()->playerSlots($player)[$slot]['value'];

        switch ($open['kind']) {
            case 'choose':
                $option = $chosen[(int) ($data['option'] ?? -1)] ?? throw new BadRequestHttpException('Unknown option');
                $player->setPick($slot, $option);
                \is_string($option) ? $this->give($player, $option) : array_walk($option, fn (int $gain, string $stat) => $this->gain($player, $stat, $gain));
                return 'Choix niv. ' . $open['level'] . ' : ' . Rules::get()->describe($option)['title'];

            case 'points':
                $shared = array_map(fn (string $stat) => max(0, (int) ($data[$stat] ?? 0)), array_combine(Rules::POINTS, Rules::POINTS));
                if (array_sum($shared) !== $chosen) {
                    throw new BadRequestHttpException('Share exactly ' . $chosen . ' points');
                }
                $shared = array_filter($shared);
                $player->setPick($slot, $shared);
                array_walk($shared, fn (int $gain, string $stat) => $this->gain($player, $stat, $gain));
                return 'Points niv. ' . $open['level'] . ' : ' . Rules::get()->describe($shared)['title'];

            default: // create
                $title = trim((string) ($data['title'] ?? ''));
                if ('' === $title || !isset(Ability::TYPES[$data['type'] ?? ''])) {
                    throw new BadRequestHttpException('Title and type required');
                }
                $ability = (new Ability($player, $data['type'], $title, (string) ($data['description'] ?? '')))->setRef($slot);
                $mj || $ability->markAdded();
                $player->addAbility($ability);
                $this->em->persist($ability);
                return 'Capacité créée niv. ' . $open['level'] . ' « ' . $ability->getTitle() . ' »';
        }
    }

    /** A gain on a maximum raises the current value as much, a loss never leaves more than the new maximum */
    private function gain(Player $player, string $stat, int $delta): void
    {
        if (!$delta) {
            return;
        }
        $player->{'set' . ucfirst($stat)}(($player->{'get' . ucfirst($stat)}() ?? 0) + $delta);
        if ($current = Rules::CURRENT[$stat] ?? null) {
            $player->{'set' . $current}(min(($player->{'get' . $current}() ?? 0) + max($delta, 0), $player->{'get' . $stat}()));
        }
    }

    private function give(Player $player, string $key): void
    {
        [$type, $title, $description] = Rules::get()->ability($key);
        $player->addAbility($ability = (new Ability($player, $type, $title, $description))->setRef($key));
        $this->em->persist($ability);
    }
}
