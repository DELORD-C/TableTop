<?php

namespace App\Service;

use App\Entity\Draw;
use App\Entity\Game;
use App\Entity\Inventory\Category;
use App\Entity\Inventory\Item;
use App\Entity\LibraryEntry;
use App\Entity\Player;
use App\Entity\PNJ;
use App\Repository\EncounterRepository;
use App\Repository\LibraryEntryRepository;
use Doctrine\ORM\EntityManagerInterface;

/**
 * Random loots and encounters from the MJ's library (LibraryEntry), weighted by rarity.
 * A validated draw is kept as a Draw (the history). Callers flush.
 */
class Draws
{
    /** "1d4 Loup", "2 Gobelin", "Chef bandit" */
    private const GROUP = '/^(\d*d\d+(?:[+-]\d+)?|\d+)\s+(.+)$/i';

    /** @var \Closure(int, int): int */
    private \Closure $random;

    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly LibraryEntryRepository $entries,
        private readonly EncounterRepository $encounters,
        private readonly EncounterManager $manager,
        private readonly DiceRoller $dice,
        private readonly ?PushNotifier $notifier = null,
        ?\Closure $random = null,
    ) {
        $this->random = $random ?? random_int(...);
    }

    public function pick(string $kind, array $tags = [], ?string $disposition = null): ?LibraryEntry
    {
        return $this->weighted(array_filter(
            $this->entries->findByKind($kind),
            fn (LibraryEntry $e) => $e->isAvailable() && $e->matches($tags) && (!$disposition || $e->getDisposition() === $disposition),
        ));
    }

    /**
     * $count loots, repeats allowed except for unique entries (each drawn once at most)
     * @return LibraryEntry[]
     */
    public function pickMany(string $kind, array $tags, int $count): array
    {
        $pool = array_filter($this->entries->findByKind($kind), fn (LibraryEntry $e) => $e->isAvailable() && $e->matches($tags));
        $picked = [];
        while (\count($picked) < $count && $entry = $this->weighted($pool)) {
            $picked[] = $entry;
            if ($entry->isUnique()) {
                $pool = array_filter($pool, fn (LibraryEntry $e) => $e !== $entry);
            }
        }
        return $picked;
    }

    /** @param LibraryEntry[] $entries */
    public function weighted(array $entries): ?LibraryEntry
    {
        $total = array_sum(array_map(fn (LibraryEntry $e) => $e->getWeight(), $entries));
        if (!$total) {
            return null;
        }
        $roll = ($this->random)(1, $total);
        foreach ($entries as $entry) {
            if (($roll -= $entry->getWeight()) <= 0) {
                return $entry;
            }
        }
        return null;
    }

    public function rollQuantity(LibraryEntry $entry): int
    {
        return $this->rollFormula($entry->getQuantity());
    }

    /**
     * Dice formula with an optional multiplier for gold: "3d6x10", "2d4*5". At least 1.
     * @throws \InvalidArgumentException on a wrong formula
     */
    public function rollFormula(string $formula): int
    {
        $multiplier = 1;
        if (preg_match('/^(.+?)\s*[x×*]\s*(\d+)$/u', trim($formula), $m)) {
            [$formula, $multiplier] = [$m[1], (int) $m[2]];
        }
        return max(1, $this->dice->roll($formula)['total'] * $multiplier);
    }

    /** Composition with its dice rolled: "3 Loup\n1 Chef bandit", for the MJ to adjust before validating */
    public function rollComposition(LibraryEntry $entry): string
    {
        $lines = [];
        foreach ($this->lines($entry->getComposition()) as $line) {
            [$count, $name] = preg_match(self::GROUP, $line, $m) ? [max(1, $this->dice->roll($m[1])['total']), $m[2]] : [1, $line];
            $lines[] = $count . ' ' . $name;
        }
        return implode("\n", $lines);
    }

    /** @throws \InvalidArgumentException on a wrong dice formula */
    public function checkComposition(?string $composition): void
    {
        foreach ($this->lines($composition) as $line) {
            preg_match(self::GROUP, $line, $m) && $this->dice->roll($m[1]);
        }
    }

    /**
     * $to: "random" (a player online decides, else any player), "" for the group bag, or a player.
     */
    public function loot(Game $game, LibraryEntry $entry, int $quantity, Player|string $to): Draw
    {
        $draw = (new Draw($game, $entry))->setQuantity(max(1, $quantity));
        $this->use($entry);
        $this->em->persist($draw);

        if ('random' !== $to) {
            $this->place($draw, $to ?: null);
            return $draw;
        }

        $players = array_values(array_filter($game->getPlayers()->toArray(), fn (Player $p) => !\in_array('ROLE_MJ', $p->getRoles(), true)));
        $online = array_values(array_filter($players, fn (Player $p) => $p->isOnline())) ?: $players;
        if (!$online) {
            $this->place($draw, null);
            return $draw;
        }
        $chooser = $online[($this->random)(0, \count($online) - 1)];
        $draw->setChooser($chooser)->setPending(true);
        $this->notifier?->notify($chooser, 'Butin trouvé', $draw->getName() . ' : à toi de décider où il va', '/');
        return $draw;
    }

    /** Puts the loot in a bag (null: the group's), stacked on the same item if there is one; gold goes to the bag's gold */
    public function place(Draw $draw, ?Player $owner): void
    {
        $draw->setPending(false)->setOutcome($owner ? $owner->getUsername() : 'Groupe');
        $inventory = $draw->getGame()->getInventory();
        if ($draw->isGold()) {
            $owner
                ? $owner->setGold($owner->getGold() + $draw->getQuantity())
                : $inventory->setMoney(($inventory->getMoney() ?? 0) + $draw->getQuantity());
            return;
        }

        $categoryName = $draw->getEntry()?->getCategory() ?: 'Butin';
        $category = $inventory->getCategories()->findFirst(fn ($k, Category $c) => mb_strtolower($c->getName()) === mb_strtolower($categoryName));
        if (!$category) {
            $category = (new Category($categoryName))->setInventory($inventory);
            $inventory->addCategory($category);
            $this->em->persist($category);
        }

        $item = $category->getItems()->findFirst(fn ($k, Item $i) => !$i->isPending() && $i->getOwner() === $owner && $i->getName() === $draw->getName());
        if ($item) {
            $item->setCount($item->getCount() + $draw->getQuantity());
        } else {
            $item = (new Item($draw->getName()))->setCategory($category)->setOwner($owner)
                ->setDescription($draw->getDescription())->setCount($draw->getQuantity());
            $category->getItems()->add($item);
            $this->em->persist($item);
        }
    }

    /** Records the encounter; a fight adds its PNJ (created bare if the game has none of that name) to the running fight, or starts one */
    public function encounter(Game $game, LibraryEntry $entry, string $composition, bool $fight): Draw
    {
        $draw = (new Draw($game, $entry))->setDetail(trim($composition) ?: null)->setOutcome($fight ? 'Combat' : 'Rencontrée');
        $this->use($entry);
        $this->em->persist($draw);
        if (!$fight) {
            return $draw;
        }

        $encounter = $this->encounters->findRunning($game);
        if (!$encounter) {
            $encounter = $this->manager->start($game, mb_substr($entry->getName(), 0, 255));
            $this->em->persist($encounter);
        }
        foreach ($this->lines($composition) as $line) {
            [$count, $name] = preg_match('/^(\d+)\s+(.+)$/', $line, $m) ? [(int) $m[1], $m[2]] : [1, $line];
            $pnj = $game->getPNJs()->findFirst(fn ($k, PNJ $p) => mb_strtolower($p->getName()) === mb_strtolower($name));
            if (!$pnj) {
                $pnj = (new PNJ())->setName(mb_substr($name, 0, 255));
                $game->addPNJ($pnj);
                $this->em->persist($pnj);
            }
            $this->manager->addPnj($encounter, $pnj, $count);
        }
        $encounter->addLog('Rencontre : ' . $entry->getName(), null);
        return $draw;
    }

    private function use(LibraryEntry $entry): void
    {
        if ($entry->isUnique()) {
            $entry->setUsedAt(new \DateTimeImmutable());
        }
    }

    /** @return string[] */
    private function lines(?string $text): array
    {
        return array_values(array_filter(array_map('trim', explode("\n", (string) $text))));
    }
}
