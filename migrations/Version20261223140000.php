<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261223140000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'MJ switch to accept every player request at once';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE game ADD auto_approve TINYINT(1) DEFAULT 0 NOT NULL');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE game DROP auto_approve');
    }
}
