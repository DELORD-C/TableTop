<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261222180000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Ptitar: his memory on the game, his messages in the chat';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE game ADD ptitar_memory LONGTEXT DEFAULT NULL');
        $this->addSql('ALTER TABLE message ADD ptitar TINYINT(1) DEFAULT 0 NOT NULL, CHANGE sender_id sender_id INT DEFAULT NULL');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('DELETE FROM message WHERE sender_id IS NULL');
        $this->addSql('ALTER TABLE message DROP ptitar, CHANGE sender_id sender_id INT NOT NULL');
        $this->addSql('ALTER TABLE game DROP ptitar_memory');
    }
}
