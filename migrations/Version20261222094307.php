<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20261222094307 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Bonus / malus per test stat';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE player ADD strength_mod INT DEFAULT 0 NOT NULL, ADD intel_mod INT DEFAULT 0 NOT NULL, ADD social_mod INT DEFAULT 0 NOT NULL, ADD perception_mod INT DEFAULT 0 NOT NULL');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE player DROP strength_mod, DROP intel_mod, DROP social_mod, DROP perception_mod');
    }
}
