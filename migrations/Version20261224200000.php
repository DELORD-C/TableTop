<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261224200000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Group effects: copies of an active effect shared by every character';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE active_effect ADD group_key VARCHAR(36) DEFAULT NULL');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE active_effect DROP group_key');
    }
}
