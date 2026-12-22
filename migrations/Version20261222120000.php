<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261222120000 extends AbstractMigration
{
    private const ICONS = [
        'hand-peace' => 'peace',
        'dice-one' => 'dice-1',
        'dice-two' => 'dice-2',
        'dice-three' => 'dice-3',
        'dice-four' => 'dice-4',
        'dice-five' => 'dice-5',
        'dice-six' => 'dice-6',
    ];

    public function getDescription(): string
    {
        return 'Sound icons switch from Font Awesome to Bootstrap Icons names';
    }

    public function up(Schema $schema): void
    {
        foreach (self::ICONS as $fa => $bi) {
            $this->addSql('UPDATE sound SET icon = ? WHERE icon = ?', [$bi, $fa]);
        }
    }

    public function down(Schema $schema): void
    {
        foreach (self::ICONS as $fa => $bi) {
            $this->addSql('UPDATE sound SET icon = ? WHERE icon = ?', [$fa, $bi]);
        }
    }
}
