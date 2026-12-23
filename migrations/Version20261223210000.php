<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261223210000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Ability: catalog entry a line written on a sheet was copied to';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE ability ADD catalog VARCHAR(120) DEFAULT NULL');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE ability DROP catalog');
    }
}
