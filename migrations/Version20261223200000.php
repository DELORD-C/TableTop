<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261223200000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Ability effects: cost in PV / PM / PC, once a day, damage';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE ability ADD effects JSON DEFAULT NULL, ADD pending_effects JSON DEFAULT NULL');
        $this->addSql("UPDATE ability SET effects = '[]'");
        $this->addSql('ALTER TABLE ability MODIFY effects JSON NOT NULL');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE ability DROP effects, DROP pending_effects');
    }
}
