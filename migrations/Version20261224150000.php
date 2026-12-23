<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261224150000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Active effects can end after a number of long rests';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE active_effect ADD rests INT DEFAULT NULL');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE active_effect DROP rests');
    }
}
