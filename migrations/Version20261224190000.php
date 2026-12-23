<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261224190000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Max PV computed from the rules (no more stored), temporary effects text removed';
    }

    public function up(Schema $schema): void
    {
        $this->addSql("DELETE FROM change_request WHERE field = 'PVM'");
        $this->addSql('ALTER TABLE player DROP pvm, DROP temp');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE player ADD pvm INT DEFAULT NULL, ADD temp LONGTEXT DEFAULT NULL');
    }
}
