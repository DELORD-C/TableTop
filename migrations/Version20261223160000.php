<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261223160000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Rules of data/rules/: ability key or slot on abilities, level choices made on players';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE ability ADD ref VARCHAR(120) DEFAULT NULL');
        $this->addSql('ALTER TABLE player ADD picks JSON DEFAULT NULL');
        $this->addSql("UPDATE player SET picks = '[]'");
        $this->addSql('ALTER TABLE player MODIFY picks JSON NOT NULL');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE ability DROP ref');
        $this->addSql('ALTER TABLE player DROP picks');
    }
}
