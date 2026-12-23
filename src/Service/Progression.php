<?php

namespace App\Service;

use App\DataClass\Rules;
use App\Entity\Ability;
use App\Entity\ActiveEffect;
use App\Entity\Player;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;

/**
 * Keeps a character in line with data/rules/ (App\DataClass\Rules) when its race, class, spec or the group level changes,
 * when the MJ edits the rules (/mj/rules), and applies the level choices made on the sheet. Stats move by what the rules
 * add or take away, so the MJ's own adjustments stay. Take a snapshot() before a change, apply() after it; the caller flushes.
 */
final class Progression
{
    public function __construct(private readonly EntityManagerInterface $em) {}

    /** @return array{?string, ?string, ?string, int, array, list<array>} what the rules read: race, class, spec, level, picks, gains of the active effects */
    public function snapshot(Player $player): array
    {
        $effects = array_map(fn (ActiveEffect $e) => $e->getGains(), array_filter($player->getEffects(), fn (ActiveEffect $e) => $e->isActive()));
        return [$player->getRace(), $player->getClass(), $player->getSpec(), $player->getGame()?->getLevel() ?? 1, $player->getPicks(), array_values($effects)];
    }

    /** Runs $change (adds, removes, accepts an active effect) and applies what it gives or takes away */
    public function withEffects(Player $player, callable $change): void
    {
        $before = $this->snapshot($player);
        $change();
        $this->apply($player, $before);
    }

    /** @param Rules|null $was the rules before the MJ edited them, null: unchanged */
    public function apply(Player $player, array $before, ?Rules $was = null): void
    {
        $now = $this->snapshot($player);
        if ($now === $before && !$was) {
            return;
        }
        $rules = Rules::of($player->getGame());
        $old = $this->gives($was ?? $rules, $before);
        $new = $this->gives($rules, $now);

        foreach ($new['stats'] as $stat => $value) {
            $player->gain($stat, $value - $old['stats'][$stat]);
        }
        foreach (array_keys($player->getPicks()) as $slot) {
            \in_array($slot, $new['used'], true) || $player->removePick($slot); // choice of a race / class / spec / level gone
        }

        // abilities: the granted ones, the ones written for a slot still there; the player's own (no ref) stay
        $keep = [...$new['grant'], ...array_keys(array_filter($new['slots'], fn (array $slot) => 'create' === $slot['kind']))];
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
        foreach (array_diff($new['grant'], $owned) as $key) {
            $this->give($player, $key);
        }
    }

    /**
     * A level choice made on the sheet (Rules::openSlots). choose: "option" index; points: "strength", "intel", "social";
     * create: "type", "title", "description", "effects", "icon", waits for the MJ unless $mj;
     * spec: "spec", one of the class's;
     * creation: "total" rolled for real and its share in "strength", "intel", "social", waits for the MJ unless $mj. Returns what to tell the MJ.
     */
    /** @param bool $mj applied at once (MJ or auto approval); $isMj: the MJ himself, who can also change accepted creation points */
    public function pick(Player $player, string $slot, array $data, bool $mj, bool $isMj = false): string
    {
        $open = Rules::of($player->getGame())->openSlots($player)[$slot]
            ?? ($isMj && 'creation' === $slot ? ['kind' => 'creation', 'level' => 1] : throw new BadRequestHttpException('Not an open choice'));
        if ('creation' === $slot && !\array_key_exists('creation', $player->getPicks())) {
            // characters made before the creation points: start from what the stats already hold, so they don't move yet
            $player->setPick('creation', $this->creationShares($player) + ['ok' => true]);
        }
        $before = $this->snapshot($player);

        switch ($open['kind']) {
            case 'choose':
                $option = (int) ($data['option'] ?? -1);
                $chosen = $open['value'][$option] ?? throw new BadRequestHttpException('Unknown option');
                $player->setPick($slot, $option);
                $this->apply($player, $before);
                return 'Choix niv. ' . $open['level'] . ' : ' . $chosen['title'];

            case 'spec':
                $spec = (string) ($data['spec'] ?? '');
                isset($open['value'][$spec]) || throw new BadRequestHttpException('Unknown spec');
                $player->setSpec($spec);
                $this->apply($player, $before);
                return 'Spécialisation : ' . $spec;

            case 'points':
                $shared = array_map(fn (string $stat) => max(0, (int) ($data[$stat] ?? 0)), array_combine(Rules::POINTS, Rules::POINTS));
                if (array_sum($shared) !== $open['value']) {
                    throw new BadRequestHttpException('Share exactly ' . $open['value'] . ' points');
                }
                $player->setPick($slot, array_filter($shared));
                $this->apply($player, $before);
                return 'Points niv. ' . $open['level'] . ' : ' . implode(', ', Rules::get()->describe(['stats' => array_filter($shared)])['lines']);

            case 'creation':
                $total = (int) ($data['total'] ?? 0);
                $shared = array_map(fn (string $stat) => max(0, (int) ($data[$stat] ?? 0)), array_combine(Rules::POINTS, Rules::POINTS));
                $isMj && $total = array_sum($shared); // the MJ is free of the creation limits
                if (!$isMj && ($total < Rules::CREATION_MIN || $total > Rules::CREATION_MAX || array_sum($shared) !== $total || max($shared) > Rules::CREATION_CAP)) {
                    throw new BadRequestHttpException(sprintf('Share the %d to %d points rolled, at most %d by stat', Rules::CREATION_MIN, Rules::CREATION_MAX, Rules::CREATION_CAP));
                }
                $player->setPick('creation', $shared + ['total' => $total, 'ok' => $mj]);
                $this->apply($player, $before);
                return sprintf('Création : %d points, Force %d, Intelligence %d, Social %d', $total, ...array_values($shared));

            default: // create
                $title = trim((string) ($data['title'] ?? ''));
                if ('' === $title || !isset(Ability::TYPES[$data['type'] ?? ''])) {
                    throw new BadRequestHttpException('Title and type required');
                }
                $ability = (new Ability($player, $data['type'], $title, (string) ($data['description'] ?? ''), (array) ($data['effects'] ?? []), (string) ($data['icon'] ?? '')))->setRef($slot);
                $player->addAbility($ability);
                $this->em->persist($ability);
                $mj ? $this->toCatalog($ability) : $ability->markAdded();
                return 'Capacité créée niv. ' . $open['level'] . ' « ' . $ability->getTitle() . ' »';
        }
    }

    /** Base share of Rules::POINTS: the creation points, else (characters made before) what the stats hold beyond the rules and the effects */
    public function creationShares(Player $player): array
    {
        $shares = [];
        if (\is_array($creation = $player->getPicks()['creation'] ?? null)) {
            $shares = array_intersect_key($creation, array_flip(Rules::POINTS));
        } elseif (!\array_key_exists('creation', $player->getPicks())) {
            $given = $this->gives(Rules::of($player->getGame()), $this->snapshot($player))['stats'];
            foreach (Rules::POINTS as $stat) {
                $shares[$stat] = max(0, ($player->{'get' . ucfirst($stat)}() ?? 0) - $given[$stat]);
            }
        }
        return $shares + array_fill_keys(Rules::POINTS, 0);
    }

    /** The MJ accepts (stats given) or refuses (to share again) the creation points */
    public function resolveCreation(Player $player, bool $accept): void
    {
        $before = $this->snapshot($player);
        $player->setPick('creation', $accept ? ['ok' => true] + $player->getPendingCreation() : null);
        $this->apply($player, $before);
    }

    /** The catalog changed: abilities of the characters that come from it take its new text (not while a change waits) */
    public function refreshTexts(Player $player): void
    {
        $rules = Rules::of($player->getGame());
        foreach ($player->getAllAbilities() as $ability) {
            $text = ($key = $ability->catalogKey($rules)) ? $rules->ability($key) : null;
            if ($text && !$ability->getPending()) {
                $ability->setText($text[1], $text[2], $text[3])->setIcon($text[4]);
            }
        }
    }

    /** A line created or edited on a sheet, now applied: it becomes (or updates) its catalog entry, the other sheets that share it follow */
    public function toCatalog(Ability $ability): void
    {
        $game = $ability->getGame();
        $rules = $game->getRules();
        $abilities = $rules->toArray()['abilities'];
        $key = $ability->catalogKey($rules) ?? $rules->newAbilityKey($ability->getTitle());
        $abilities[$key] = Rules::entry($ability->getType(), $ability->getTitle(), $ability->getDescription(), $ability->getEffects(), $ability->getIcon());
        $key === $ability->getRef() || $ability->setCatalog($key);
        $game->setRules($rules->withAbilities($abilities));
        foreach ($game->getPlayers() as $player) {
            $this->refreshTexts($player);
        }
    }

    /** Rules::gives plus the active effects of the snapshot, stacked like levels */
    private function gives(Rules $rules, array $snapshot): array
    {
        $gives = $rules->gives(...\array_slice($snapshot, 0, 5));
        foreach ($snapshot[5] as $effect) {
            foreach (array_intersect_key($effect['stats'], $gives['stats']) as $stat => $gain) { // damage is not stored: Player::getDamage
                $gives['stats'][$stat] += $gain;
            }
            $gives['grant'] = array_values(array_unique([...$gives['grant'], ...$effect['grant']]));
        }
        return $gives;
    }

    private function give(Player $player, string $key): void
    {
        [$type, $title, $description, $effects, $icon] = Rules::of($player->getGame())->ability($key);
        $player->addAbility($ability = (new Ability($player, $type, $title, $description, $effects, $icon))->setRef($key));
        $this->em->persist($ability);
    }
}
