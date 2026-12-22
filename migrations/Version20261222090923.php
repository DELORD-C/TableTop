<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20261222090923 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Shared dice rolls';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TABLE roll (id INT AUTO_INCREMENT NOT NULL, formula VARCHAR(40) NOT NULL, label VARCHAR(60) DEFAULT NULL, total INT NOT NULL, detail JSON NOT NULL, target INT DEFAULT NULL, hidden TINYINT NOT NULL, created_at DATETIME NOT NULL, player_id INT NOT NULL, INDEX IDX_2EB532CE8B8E8428 (created_at), INDEX IDX_2EB532CE99E6F5DF (player_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('ALTER TABLE roll ADD CONSTRAINT FK_2EB532CE99E6F5DF FOREIGN KEY (player_id) REFERENCES player (id) ON DELETE CASCADE');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE roll DROP FOREIGN KEY FK_2EB532CE99E6F5DF');
        $this->addSql('DROP TABLE roll');
    }
}
