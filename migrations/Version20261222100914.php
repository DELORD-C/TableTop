<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20261222100914 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Abilities as lines (repeater), split from the old activ / passiv texts';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TABLE ability (id INT AUTO_INCREMENT NOT NULL, type VARCHAR(10) NOT NULL, title VARCHAR(120) NOT NULL, description LONGTEXT NOT NULL, pending VARCHAR(10) DEFAULT NULL, pending_title VARCHAR(120) DEFAULT NULL, pending_description LONGTEXT DEFAULT NULL, pending_at DATETIME DEFAULT NULL, player_id INT NOT NULL, INDEX IDX_35CFEE3C99E6F5DF (player_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('ALTER TABLE ability ADD CONSTRAINT FK_35CFEE3C99E6F5DF FOREIGN KEY (player_id) REFERENCES player (id) ON DELETE CASCADE');
        // each paragraph of the old texts becomes a line: "Title: description", else its first line is the title
        foreach ($this->connection->fetchAllAssociative('SELECT id, activ, passiv FROM player') as $player) {
            foreach (['active' => $player['activ'], 'passive' => $player['passiv']] as $type => $text) {
                foreach (self::split((string) $text) as [$title, $description]) {
                    $this->addSql(
                        'INSERT INTO ability (player_id, type, title, description) VALUES (?, ?, ?, ?)',
                        [$player['id'], $type, $title, $description],
                    );
                }
            }
        }
        $this->addSql('ALTER TABLE player DROP activ, DROP passiv');
    }

    /** @return array<array{string, string}> */
    public static function split(string $text): array
    {
        $lines = [];
        foreach (preg_split('/\R\s*\R/', trim(str_replace("\r", '', $text))) as $paragraph) {
            $paragraph = trim($paragraph);
            if ('' === $paragraph) {
                continue;
            }
            $colon = mb_strpos($paragraph, ':');
            [$title, $description] = false !== $colon && $colon <= 80
                ? [mb_substr($paragraph, 0, $colon), mb_substr($paragraph, $colon + 1)]
                : (explode("\n", $paragraph, 2) + [1 => '']);
            $lines[] = [mb_substr(trim($title), 0, 120), trim($description)];
        }
        return $lines;
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE ability DROP FOREIGN KEY FK_35CFEE3C99E6F5DF');
        $this->addSql('DROP TABLE ability');
        $this->addSql('ALTER TABLE player ADD activ LONGTEXT DEFAULT NULL, ADD passiv LONGTEXT DEFAULT NULL');
    }
}
