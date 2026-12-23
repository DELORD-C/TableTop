<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261224140000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Drop the per-stat bonus / malus, active effects replace them';
    }

    public function up(Schema $schema): void
    {
        $this->addSql("DELETE FROM change_request WHERE field IN ('strengthMod', 'intelMod', 'socialMod', 'perceptionMod')");
        $this->addSql('ALTER TABLE player DROP strength_mod, DROP intel_mod, DROP social_mod, DROP perception_mod');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE player ADD strength_mod INT DEFAULT 0 NOT NULL, ADD intel_mod INT DEFAULT 0 NOT NULL, ADD social_mod INT DEFAULT 0 NOT NULL, ADD perception_mod INT DEFAULT 0 NOT NULL');
    }
}
