<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261222170000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Chat: messages and read markers';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('CREATE TABLE chat_read (channel INT NOT NULL, last_read INT NOT NULL, player_id INT NOT NULL, INDEX IDX_3ECBDC2699E6F5DF (player_id), PRIMARY KEY (player_id, channel)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE message (id INT AUTO_INCREMENT NOT NULL, body LONGTEXT NOT NULL, created_at DATETIME NOT NULL, game_id INT NOT NULL, sender_id INT NOT NULL, recipient_id INT DEFAULT NULL, INDEX IDX_B6BD307FE48FD905BF396750 (game_id, id), INDEX IDX_B6BD307FE48FD905 (game_id), INDEX IDX_B6BD307FF624B39D (sender_id), INDEX IDX_B6BD307FE92F8F78 (recipient_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('ALTER TABLE chat_read ADD CONSTRAINT FK_3ECBDC2699E6F5DF FOREIGN KEY (player_id) REFERENCES player (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE message ADD CONSTRAINT FK_B6BD307FE48FD905 FOREIGN KEY (game_id) REFERENCES game (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE message ADD CONSTRAINT FK_B6BD307FF624B39D FOREIGN KEY (sender_id) REFERENCES player (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE message ADD CONSTRAINT FK_B6BD307FE92F8F78 FOREIGN KEY (recipient_id) REFERENCES player (id) ON DELETE CASCADE');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE chat_read DROP FOREIGN KEY FK_3ECBDC2699E6F5DF');
        $this->addSql('ALTER TABLE message DROP FOREIGN KEY FK_B6BD307FE48FD905');
        $this->addSql('ALTER TABLE message DROP FOREIGN KEY FK_B6BD307FF624B39D');
        $this->addSql('ALTER TABLE message DROP FOREIGN KEY FK_B6BD307FE92F8F78');
        $this->addSql('DROP TABLE chat_read');
        $this->addSql('DROP TABLE message');
    }
}
