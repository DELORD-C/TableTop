<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261222160000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Gold loots: credited to the bag gold instead of an item';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE library_entry ADD gold TINYINT DEFAULT 0 NOT NULL');
        $this->addSql('ALTER TABLE draw ADD gold TINYINT DEFAULT 0 NOT NULL');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE library_entry DROP gold');
        $this->addSql('ALTER TABLE draw DROP gold');
    }
}
