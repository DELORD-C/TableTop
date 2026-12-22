<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261222190000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Music: a title the MJ can rename';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE music ADD title VARCHAR(255) DEFAULT NULL');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE music DROP title');
    }
}
