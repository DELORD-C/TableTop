<?php

namespace App\Service;

use App\Entity\Combatant;
use App\Entity\Encounter;
use App\Entity\Game;
use App\Entity\Player;
use App\Entity\PNJ;

/** Turn order rules. Callers flush. */
class EncounterManager
{
    public function __construct(private readonly ?PushNotifier $notifier = null) {}

    public function start(Game $game, string $name): Encounter
    {
        $encounter = new Encounter($game, $name);
        $game->setAmbiance('combat');
        foreach ($game->getPlayers() as $player) {
            if (!\in_array('ROLE_MJ', $player->getRoles(), true)) {
                $encounter->addCombatant(Combatant::forPlayer($encounter, $player));
            }
        }
        $this->sort($encounter);
        $encounter->addLog('Début du combat');
        return $encounter;
    }

    public function addPlayer(Encounter $encounter, Player $player): void
    {
        if (!$encounter->hasPlayer($player)) {
            $this->insert($encounter, Combatant::forPlayer($encounter, $player));
        }
    }

    /** "Gobelin" ×3 → "Gobelin 1", "Gobelin 2", "Gobelin 3" (numbering continues if some are already in). */
    public function addPnj(Encounter $encounter, PNJ $pnj, int $count): void
    {
        $existing = $encounter->getCombatants()->filter(fn (Combatant $c) => $c->getPnj() === $pnj)->count();
        $count = max(1, min(20, $count));
        for ($i = 1; $i <= $count; $i++) {
            $name = 1 === $count && 0 === $existing ? $pnj->getName() : $pnj->getName() . ' ' . ($existing + $i);
            $this->insert($encounter, Combatant::forPnj($encounter, $pnj, $name));
        }
    }

    /** Before the first turn the list stays sorted by initiative; afterwards newcomers join at the end. */
    private function insert(Encounter $encounter, Combatant $combatant): void
    {
        $combatant->setPosition($encounter->getCombatants()->count());
        $encounter->addCombatant($combatant);
        if (0 === $encounter->getRound()) {
            $this->sort($encounter);
        }
    }

    /** Initiative high to low, players before PNJs on a tie. */
    public function sort(Encounter $encounter): void
    {
        $combatants = $encounter->getCombatants()->toArray();
        usort($combatants, fn (Combatant $a, Combatant $b) =>
            [$b->getInitiative(), $b->isPlayer(), $a->getPosition()] <=> [$a->getInitiative(), $a->isPlayer(), $b->getPosition()]
        );
        $this->renumber($combatants);
    }

    /** @param int[] $ids new order from drag & drop; unknown ids are ignored, missing ones keep their relative order at the end. */
    public function reorder(Encounter $encounter, array $ids): void
    {
        $rank = array_flip(array_map('intval', $ids));
        $combatants = $encounter->getCombatants()->toArray();
        usort($combatants, fn (Combatant $a, Combatant $b) =>
            [$rank[$a->getId()] ?? PHP_INT_MAX, $a->getPosition()] <=> [$rank[$b->getId()] ?? PHP_INT_MAX, $b->getPosition()]
        );
        $this->renumber($combatants);
    }

    /**
     * Passes the turn to the next combatant still standing.
     * $expected is the combatant the caller saw as current (null before the first turn):
     * if someone else already moved the turn on, nothing happens, so the MJ and a player can't skip a turn by clicking together.
     */
    public function next(Encounter $encounter, ?int $expected): bool
    {
        if ($encounter->getCurrent()?->getId() !== $expected) {
            return false;
        }

        $order = $this->order($encounter);
        $active = array_values(array_filter($order, fn (Combatant $c) => !$c->isDefeated()));
        if (!$active) {
            return false;
        }

        $current = $encounter->getCurrent();
        if ($current) {
            foreach ($current->tickConditions() as $expired) {
                $encounter->addLog(sprintf('%s : fin de « %s »', $current->getName(), $expired), $current->isHidden() ? null : '');
            }
        }

        // First standing combatant after the current one in the full order, wrapping to a new round.
        $index = $current ? array_search($current, $order, true) : -1;
        $next = null;
        foreach ($order as $i => $combatant) {
            if ($i > $index && !$combatant->isDefeated()) {
                $next = $combatant;
                break;
            }
        }
        if (!$next || 0 === $encounter->getRound()) {
            $next ??= $active[0];
            $encounter->setRound($encounter->getRound() + 1);
            $encounter->addLog('Round ' . $encounter->getRound());
        }

        $encounter->setCurrent($next);
        $encounter->addLog('Au tour de ' . $next->getName(), $next->isHidden() ? null : '');
        if ($next->getPlayer()) {
            $this->notifier?->notify($next->getPlayer(), "C'est ton tour !", $encounter->getName() . ' · round ' . $encounter->getRound(), '/');
        }

        return true;
    }

    /** MJ correction: gives the turn back to the previous combatant, without touching conditions. */
    public function previous(Encounter $encounter): void
    {
        $order = array_values(array_filter($this->order($encounter), fn (Combatant $c) => !$c->isDefeated()));
        $current = $encounter->getCurrent();
        if (!$order || !$current) {
            return;
        }

        $index = array_search($current, $order, true);
        if (false === $index || 0 === $index) {
            $index = \count($order);
            if ($encounter->getRound() > 1) {
                $encounter->setRound($encounter->getRound() - 1);
            }
        }
        $encounter->setCurrent($order[$index - 1]);
        $encounter->addLog('Retour au tour de ' . $order[$index - 1]->getName(), $order[$index - 1]->isHidden() ? null : '');
    }

    /** PNJ attack: d100 under the hit chance, then damage dice (d6) + fixed damage. Returns the log line. */
    public function attack(Combatant $attacker): string
    {
        $pnj = $attacker->getPnj();
        $roll = random_int(1, 100);
        $hit = $roll <= $attacker->getHit();
        $text = sprintf('%s attaque : %d/%d, %s', $attacker->getName(), $roll, $attacker->getHit(), $hit ? 'touché' : 'raté');

        if ($hit) {
            $dice = max(0, (int) $pnj?->getDmgDice());
            $rolls = $dice ? array_map(fn () => random_int(1, 6), range(1, $dice)) : [];
            $damage = array_sum($rolls) + $attacker->getDmgFixed();
            $text .= sprintf(', %d dégâts (%s%s)', $damage, $rolls ? implode('+', $rolls) : '0', $attacker->getDmgFixed() ? ' +' . $attacker->getDmgFixed() : '');
        }

        $attacker->getEncounter()->addLog($text, $attacker->isHidden() ? null : '');
        return $text;
    }

    /** PNJ stat test (Player::TEST_STATS key): d100 under the stat. Returns the log line. */
    public function test(Combatant $combatant, string $stat): string
    {
        $test = $combatant->getPnj()?->getTests()[$stat] ?? throw new \InvalidArgumentException('Unknown stat ' . $stat);
        $roll = random_int(1, 100);
        $text = sprintf('%s teste %s : %d/%d, %s', $combatant->getName(), $test['label'], $roll, $test['target'], $roll <= $test['target'] ? 'réussi' : 'raté');
        $combatant->getEncounter()->addLog($text, $combatant->isHidden() ? null : '');
        return $text;
    }

    /** @return Combatant[] */
    private function order(Encounter $encounter): array
    {
        $combatants = $encounter->getCombatants()->toArray();
        usort($combatants, fn (Combatant $a, Combatant $b) => $a->getPosition() <=> $b->getPosition());
        return $combatants;
    }

    /** @param Combatant[] $combatants */
    private function renumber(array $combatants): void
    {
        foreach (array_values($combatants) as $position => $combatant) {
            $combatant->setPosition($position);
        }
    }
}
