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
     * At the start of a turn the states of its combatant give or take PV / PM / PC; one that makes it pass its turn
     * (or takes its last PV) moves the turn on again, at most once around the table.
     */
    public function next(Encounter $encounter, ?int $expected): bool
    {
        if ($encounter->getCurrent()?->getId() !== $expected) {
            return false;
        }

        $order = $this->order($encounter);
        if (!array_filter($order, fn (Combatant $c) => !$c->isDefeated())) {
            return false;
        }

        $current = $encounter->getCurrent();
        for ($guard = \count($order); ; $guard--) {
            $current && $this->endTurn($current);
            $current = $this->after($encounter, $order, $current);
            if (!$current) {
                return true;
            }
            $encounter->setCurrent($current);
            $encounter->addLog('Au tour de ' . $current->getName(), $current->isHidden() ? null : '');
            $this->startTurn($current);
            if ($guard <= 1 || (!$current->isDefeated() && !$current->skipsTurn())) {
                break;
            }
            $current->isDefeated() || $encounter->addLog($current->getName() . ' passe son tour', $current->isHidden() ? null : '');
        }

        if ($current->getPlayer()) {
            $this->notifier?->notify($current->getPlayer(), "C'est ton tour !", $encounter->getName() . ' · round ' . $encounter->getRound(), '/');
        }

        return true;
    }

    /** The first combatant still standing after $current in $order, wrapping to a new round; null when nobody stands */
    private function after(Encounter $encounter, array $order, ?Combatant $current): ?Combatant
    {
        $index = $current ? array_search($current, $order, true) : -1;
        $next = null;
        foreach ($order as $i => $combatant) {
            if ($i > $index && !$combatant->isDefeated()) {
                $next = $combatant;
                break;
            }
        }
        if (!$next || 0 === $encounter->getRound()) {
            $next ??= array_values(array_filter($order, fn (Combatant $c) => !$c->isDefeated()))[0] ?? null;
            $encounter->setRound($encounter->getRound() + 1);
            $encounter->addLog('Round ' . $encounter->getRound());
        }
        return $next;
    }

    private function endTurn(Combatant $combatant): void
    {
        foreach ($combatant->tickConditions() as $expired) {
            $combatant->getEncounter()->addLog(sprintf('%s : fin de « %s »', $combatant->getName(), $expired), $combatant->isHidden() ? null : '');
        }
    }

    /** PV go through logHp (players read a PNJ's health state only), PM / PC are logged as is */
    private function startTurn(Combatant $combatant): void
    {
        $encounter = $combatant->getEncounter();
        foreach ($combatant->startTurn() as $key => $delta) {
            'PV' === $key
                ? $encounter->logHp($combatant, $delta)
                : $encounter->addLog(sprintf('%s : %s%d %s', $combatant->getName(), $delta > 0 ? '+' : '', $delta, $key), $combatant->isHidden() ? null : '');
        }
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

    /** PNJ stat test (Player::TEST_STATS key): d100 under the stat, with what its states add. Returns the log line. */
    public function test(Combatant $combatant, string $stat): string
    {
        $test = $combatant->getTests()[$stat] ?? throw new \InvalidArgumentException('Unknown stat ' . $stat);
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
