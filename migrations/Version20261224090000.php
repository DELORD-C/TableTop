<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261224090000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Abilities get a WoW icon, also proposed by a player while their change waits for the MJ';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE ability ADD icon VARCHAR(64) DEFAULT NULL, ADD pending_icon VARCHAR(64) DEFAULT NULL');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE ability DROP icon, DROP pending_icon');
    }
}
