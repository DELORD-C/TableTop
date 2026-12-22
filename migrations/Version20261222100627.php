<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20261222100627 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Change requests on items and gold, pending items';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE change_request ADD item_id INT DEFAULT NULL');
        $this->addSql('ALTER TABLE change_request ADD CONSTRAINT FK_CB902D36126F525E FOREIGN KEY (item_id) REFERENCES item (id) ON DELETE CASCADE');
        $this->addSql('CREATE INDEX IDX_CB902D36126F525E ON change_request (item_id)');
        $this->addSql('ALTER TABLE item ADD pending TINYINT DEFAULT 0 NOT NULL');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE change_request DROP FOREIGN KEY FK_CB902D36126F525E');
        $this->addSql('DROP INDEX IDX_CB902D36126F525E ON change_request');
        $this->addSql('ALTER TABLE change_request DROP item_id');
        $this->addSql('ALTER TABLE item DROP pending');
    }
}
