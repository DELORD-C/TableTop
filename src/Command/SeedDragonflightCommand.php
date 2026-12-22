<?php

namespace App\Command;

use App\Entity\Game;
use App\Entity\LibraryEntry;
use App\Entity\PNJ;
use App\Entity\Token;
use App\Repository\LibraryEntryRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\Argument;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

/**
 * Loads data/dragonflight.php: the monsters as PNJ of a game, the encounters and loots in the shared library.
 * Skips what already exists by name, so it can run again after the file grows. Monsters get the "Gobelin" token when they have none.
 */
#[AsCommand('app:seed:dragonflight', 'Ajoute le bestiaire, les rencontres et les butins des Îles aux Dragons')]
class SeedDragonflightCommand
{
    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly LibraryEntryRepository $entries,
        #[Autowire('%kernel.project_dir%/data/dragonflight.php')] private readonly string $file,
    ) {}

    public function __invoke(SymfonyStyle $io, #[Argument('Id de la partie qui reçoit les monstres')] int $game): int
    {
        $game = $this->em->find(Game::class, $game) ?? throw new \InvalidArgumentException('Partie introuvable');
        $data = require $this->file;
        $token = $this->em->getRepository(Token::class)->findOneBy(['name' => 'Gobelin']);
        $pnjs = [];
        foreach ($game->getPNJs() as $pnj) {
            $pnjs[mb_strtolower($pnj->getName())] = $pnj;
        }
        $known = array_map(fn (LibraryEntry $e) => $e->getKind() . '|' . mb_strtolower($e->getName()), $this->entries->findAll());
        $added = ['monstres' => 0, 'rencontres' => 0, 'butins' => 0];

        foreach ($data['monsters'] as [$name, $pv, $speed, $dice, $fixed, $hit, $strength, $intel, $social, $perception, $note]) {
            if ($pnj = $pnjs[mb_strtolower($name)] ?? null) {
                $pnj->getToken() ?? $pnj->setToken($token);
                continue;
            }
            $pnj = (new PNJ())->setName($name)->setPVM($pv)->setPV($pv)->setSpeed($speed)->setDmgDice((string) $dice)->setDmgFixed($fixed)
                ->setHit($hit)->setStrength($strength)->setIntel($intel)->setSocial($social)->setPerception($perception)->setNote($note)->setToken($token);
            $game->addPNJ($pnj);
            $this->em->persist($pnj);
            $added['monstres']++;
        }

        foreach ($data['encounters'] as $encounter) {
            [$name, $rarity, $tags, $composition, $description] = $encounter;
            if (!\in_array(LibraryEntry::ENCOUNTER . '|' . mb_strtolower($name), $known, true)) {
                $this->em->persist((new LibraryEntry(LibraryEntry::ENCOUNTER))->setName($name)->setRarity($rarity)->setUnique($rarity >= 3)
                    ->setTags($tags)->setComposition($composition)->setDescription($description)->setDisposition($encounter[5] ?? 'threat'));
                $added['rencontres']++;
            }
        }

        foreach ($data['loots'] as $loot) {
            [$name, $rarity, $quantity, $category, $tags, $description] = $loot;
            if (!\in_array(LibraryEntry::LOOT . '|' . mb_strtolower($name), $known, true)) {
                $this->em->persist((new LibraryEntry(LibraryEntry::LOOT))->setName($name)->setRarity($rarity)->setUnique($rarity >= 4)
                    ->setQuantity($quantity)->setCategory($category)->setTags($tags)->setDescription($description)->setGold($loot[6] ?? false));
                $added['butins']++;
            }
        }

        $this->em->flush();
        $io->success(implode(', ', array_map(fn ($kind, $n) => "$n $kind", array_keys($added), $added)) . ' ajoutés.');
        return Command::SUCCESS;
    }
}
