<?php

namespace App\Command;

use App\DataClass\Rules;
use App\Entity\Game;
use App\Service\Progression;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\Argument;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Style\SymfonyStyle;

/**
 * Replaces a game's rules by the files of data/rules/ and brings every character in line, like a save on /mj/rules.
 * Abilities of the game's catalog the files don't hold (the ones players wrote) are kept.
 */
#[AsCommand('app:rules:import', 'Remplace les règles d\'une partie par celles de data/rules/')]
class ImportRulesCommand
{
    public function __construct(private readonly EntityManagerInterface $em, private readonly Progression $progression) {}

    public function __invoke(SymfonyStyle $io, #[Argument('Id de la partie')] int $game): int
    {
        $game = $this->em->find(Game::class, $game) ?? throw new \InvalidArgumentException('Partie introuvable');
        $was = $game->getRules();
        $files = Rules::get()->toArray();
        $rules = new Rules($files['races'], $files['classes'], $files['abilities'] + $was->toArray()['abilities']);
        if ($errors = $rules->errors()) {
            $io->error($errors);
            return 1;
        }

        $game->setRules($rules);
        foreach ($game->getPlayers() as $player) {
            $this->progression->apply($player, $this->progression->snapshot($player), $was);
            $this->progression->refreshTexts($player);
        }
        $this->em->flush();
        $io->success(sprintf('Règles de « %s » remplacées, %d personnages recalculés.', $game->getName(), \count($game->getPlayers())));

        return 0;
    }
}
