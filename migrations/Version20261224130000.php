<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20261224130000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Active effects on the characters';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TABLE active_effect (id INT AUTO_INCREMENT NOT NULL, title VARCHAR(120) NOT NULL, description LONGTEXT NOT NULL, icon VARCHAR(64) DEFAULT NULL, stats JSON NOT NULL, granted JSON NOT NULL, pending VARCHAR(10) DEFAULT NULL, pending_at DATETIME NOT NULL, player_id INT NOT NULL, INDEX IDX_295948E599E6F5DF (player_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('ALTER TABLE active_effect ADD CONSTRAINT FK_295948E599E6F5DF FOREIGN KEY (player_id) REFERENCES player (id) ON DELETE CASCADE');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE active_effect DROP FOREIGN KEY FK_295948E599E6F5DF');
        $this->addSql('DROP TABLE active_effect');
    }
}
