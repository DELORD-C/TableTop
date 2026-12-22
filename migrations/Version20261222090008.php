<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20261222090008 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Change requests: players ask the MJ to change their maxima or level';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TABLE change_request (id INT AUTO_INCREMENT NOT NULL, field VARCHAR(20) NOT NULL, value INT NOT NULL, created_at DATETIME NOT NULL, player_id INT NOT NULL, UNIQUE INDEX UNIQ_CB902D3699E6F5DF5BF54558 (player_id, field), INDEX IDX_CB902D3699E6F5DF (player_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('ALTER TABLE change_request ADD CONSTRAINT FK_CB902D3699E6F5DF FOREIGN KEY (player_id) REFERENCES player (id) ON DELETE CASCADE');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE change_request DROP FOREIGN KEY FK_CB902D3699E6F5DF');
        $this->addSql('DROP TABLE change_request');
    }
}
