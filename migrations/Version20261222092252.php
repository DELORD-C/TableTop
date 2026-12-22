<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20261222092252 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Private MJ notes, personal notes and presence of players';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE game ADD mj_notes LONGTEXT DEFAULT NULL');
        $this->addSql('ALTER TABLE player ADD notes LONGTEXT DEFAULT NULL, ADD last_seen_at DATETIME DEFAULT NULL');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE game DROP mj_notes');
        $this->addSql('ALTER TABLE player DROP notes, DROP last_seen_at');
    }
}
