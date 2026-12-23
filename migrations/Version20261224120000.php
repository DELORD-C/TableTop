<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261224120000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Players pick one of the two race icons';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE player ADD race_variant SMALLINT DEFAULT 1 NOT NULL');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE player DROP race_variant');
    }
}
