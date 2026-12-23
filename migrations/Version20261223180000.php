<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261223180000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Character rules of a game edited by the MJ (null: data/rules/)';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE game ADD rules JSON DEFAULT NULL');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE game DROP rules');
    }
}
