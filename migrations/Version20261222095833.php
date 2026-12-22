<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20261222095833 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'PNJ test stats (50 by default)';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE pnj ADD strength INT DEFAULT 50 NOT NULL, ADD intel INT DEFAULT 50 NOT NULL, ADD social INT DEFAULT 50 NOT NULL, ADD perception INT DEFAULT 50 NOT NULL');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE pnj DROP strength, DROP intel, DROP social, DROP perception');
    }
}
