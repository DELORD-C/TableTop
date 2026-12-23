<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261224160000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Fight states set up by the MJ';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE game ADD conditions JSON DEFAULT NULL');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE game DROP conditions');
    }
}
