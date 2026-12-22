<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261222150000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Loot and encounter library shared by every game, and the history of the draws of each game';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('CREATE TABLE library_entry (id INT AUTO_INCREMENT NOT NULL, kind VARCHAR(20) NOT NULL, name VARCHAR(255) NOT NULL, description LONGTEXT DEFAULT NULL, rarity SMALLINT NOT NULL, is_unique TINYINT NOT NULL, tags JSON NOT NULL, quantity VARCHAR(40) NOT NULL, category VARCHAR(255) DEFAULT NULL, disposition VARCHAR(20) DEFAULT NULL, composition LONGTEXT DEFAULT NULL, used_at DATETIME DEFAULT NULL, PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE draw (id INT AUTO_INCREMENT NOT NULL, kind VARCHAR(20) NOT NULL, name VARCHAR(255) NOT NULL, description LONGTEXT DEFAULT NULL, quantity INT NOT NULL, detail LONGTEXT DEFAULT NULL, pending TINYINT NOT NULL, outcome VARCHAR(255) DEFAULT NULL, created_at DATETIME NOT NULL, game_id INT NOT NULL, entry_id INT DEFAULT NULL, chooser_id INT DEFAULT NULL, INDEX IDX_70F2BD0FE48FD905 (game_id), INDEX IDX_70F2BD0FBA364942 (entry_id), INDEX IDX_70F2BD0FCE8689C5 (chooser_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('ALTER TABLE draw ADD CONSTRAINT FK_70F2BD0FE48FD905 FOREIGN KEY (game_id) REFERENCES game (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE draw ADD CONSTRAINT FK_70F2BD0FBA364942 FOREIGN KEY (entry_id) REFERENCES library_entry (id) ON DELETE SET NULL');
        $this->addSql('ALTER TABLE draw ADD CONSTRAINT FK_70F2BD0FCE8689C5 FOREIGN KEY (chooser_id) REFERENCES player (id) ON DELETE SET NULL');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('DROP TABLE draw');
        $this->addSql('DROP TABLE library_entry');
    }
}
