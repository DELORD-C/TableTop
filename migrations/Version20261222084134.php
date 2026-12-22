<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20261222084134 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Encounters and combatants replace the isFighting/isPlaying flags; Web Push subscriptions';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TABLE combatant (id INT AUTO_INCREMENT NOT NULL, name VARCHAR(255) NOT NULL, initiative INT NOT NULL, position INT NOT NULL, hp INT DEFAULT NULL, hp_max INT DEFAULT NULL, conditions JSON NOT NULL, hidden TINYINT NOT NULL, encounter_id INT NOT NULL, player_id INT DEFAULT NULL, pnj_id INT DEFAULT NULL, INDEX IDX_807DA381D6E2FADC (encounter_id), INDEX IDX_807DA38199E6F5DF (player_id), INDEX IDX_807DA38151796E0B (pnj_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE encounter (id INT AUTO_INCREMENT NOT NULL, name VARCHAR(255) NOT NULL, round INT NOT NULL, log JSON NOT NULL, created_at DATETIME NOT NULL, ended_at DATETIME DEFAULT NULL, game_id INT NOT NULL, current_id INT DEFAULT NULL, INDEX IDX_69D229CAE48FD905 (game_id), INDEX IDX_69D229CAF58A7A5C (current_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE push_subscription (id INT AUTO_INCREMENT NOT NULL, endpoint LONGTEXT NOT NULL, endpoint_hash VARCHAR(64) NOT NULL, p256dh VARCHAR(255) NOT NULL, auth VARCHAR(255) NOT NULL, player_id INT NOT NULL, UNIQUE INDEX UNIQ_562830F3867498CF (endpoint_hash), INDEX IDX_562830F399E6F5DF (player_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('ALTER TABLE combatant ADD CONSTRAINT FK_807DA381D6E2FADC FOREIGN KEY (encounter_id) REFERENCES encounter (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE combatant ADD CONSTRAINT FK_807DA38199E6F5DF FOREIGN KEY (player_id) REFERENCES player (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE combatant ADD CONSTRAINT FK_807DA38151796E0B FOREIGN KEY (pnj_id) REFERENCES pnj (id) ON DELETE SET NULL');
        $this->addSql('ALTER TABLE encounter ADD CONSTRAINT FK_69D229CAE48FD905 FOREIGN KEY (game_id) REFERENCES game (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE encounter ADD CONSTRAINT FK_69D229CAF58A7A5C FOREIGN KEY (current_id) REFERENCES combatant (id) ON DELETE SET NULL');
        $this->addSql('ALTER TABLE push_subscription ADD CONSTRAINT FK_562830F399E6F5DF FOREIGN KEY (player_id) REFERENCES player (id) ON DELETE CASCADE');
        // Ongoing fight (isFighting / isPlaying flags) becomes a running encounter
        $this->addSql("INSERT INTO encounter (name, round, log, created_at, game_id)
            SELECT 'Combat en cours', 0, '[]', NOW(), g.id FROM game g
            WHERE EXISTS (SELECT 1 FROM player p WHERE p.game_id = g.id AND p.is_fighting = 1)
               OR EXISTS (SELECT 1 FROM pnj n WHERE n.game_id = g.id AND n.is_fighting = 1)");
        $this->addSql("INSERT INTO combatant (name, initiative, position, conditions, hidden, encounter_id, player_id)
            SELECT TRIM(CONCAT(p.username, ' ', COALESCE(p.name, ''))), COALESCE(p.speed, 0), 0, '[]', 0, e.id, p.id
            FROM player p JOIN encounter e ON e.game_id = p.game_id WHERE p.is_fighting = 1");
        $this->addSql("INSERT INTO combatant (name, initiative, position, hp, hp_max, conditions, hidden, encounter_id, pnj_id)
            SELECT n.name, COALESCE(n.speed, 0), 0, COALESCE(n.PV, 0), COALESCE(n.PVM, 0), '[]', 0, e.id, n.id
            FROM pnj n JOIN encounter e ON e.game_id = n.game_id WHERE n.is_fighting = 1");
        $this->addSql("UPDATE combatant c JOIN (
                SELECT id, ROW_NUMBER() OVER (PARTITION BY encounter_id ORDER BY initiative DESC, player_id IS NULL, id) - 1 AS rn FROM combatant
            ) r ON r.id = c.id SET c.position = r.rn");
        $this->addSql("UPDATE encounter e SET e.current_id = (
                SELECT c.id FROM combatant c
                LEFT JOIN player p ON p.id = c.player_id LEFT JOIN pnj n ON n.id = c.pnj_id
                WHERE c.encounter_id = e.id AND (p.is_playing = 1 OR n.is_playing = 1) LIMIT 1
            )");
        $this->addSql('UPDATE encounter SET round = 1 WHERE current_id IS NOT NULL');

        $this->addSql('ALTER TABLE player DROP is_fighting, DROP is_playing');
        $this->addSql('ALTER TABLE pnj DROP is_fighting, DROP is_playing');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE combatant DROP FOREIGN KEY FK_807DA381D6E2FADC');
        $this->addSql('ALTER TABLE combatant DROP FOREIGN KEY FK_807DA38199E6F5DF');
        $this->addSql('ALTER TABLE combatant DROP FOREIGN KEY FK_807DA38151796E0B');
        $this->addSql('ALTER TABLE encounter DROP FOREIGN KEY FK_69D229CAE48FD905');
        $this->addSql('ALTER TABLE encounter DROP FOREIGN KEY FK_69D229CAF58A7A5C');
        $this->addSql('ALTER TABLE push_subscription DROP FOREIGN KEY FK_562830F399E6F5DF');
        $this->addSql('DROP TABLE combatant');
        $this->addSql('DROP TABLE encounter');
        $this->addSql('DROP TABLE push_subscription');
        $this->addSql('ALTER TABLE player ADD is_fighting TINYINT NOT NULL, ADD is_playing TINYINT NOT NULL');
        $this->addSql('ALTER TABLE pnj ADD is_fighting TINYINT NOT NULL, ADD is_playing TINYINT NOT NULL');
    }
}
