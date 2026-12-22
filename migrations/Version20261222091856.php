<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20261222091856 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Several maps per game with an active one, player and PNJ tokens on maps, hidden pins';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TABLE map (id INT AUTO_INCREMENT NOT NULL, name VARCHAR(100) NOT NULL, image VARCHAR(255) NOT NULL, game_id INT NOT NULL, INDEX IDX_93ADAABBE48FD905 (game_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE map_token (id INT AUTO_INCREMENT NOT NULL, name VARCHAR(255) NOT NULL, x DOUBLE PRECISION NOT NULL, y DOUBLE PRECISION NOT NULL, hidden TINYINT NOT NULL, map_id INT NOT NULL, player_id INT DEFAULT NULL, pnj_id INT DEFAULT NULL, UNIQUE INDEX UNIQ_DFC1EE5753C55F6499E6F5DF (map_id, player_id), INDEX IDX_DFC1EE5753C55F64 (map_id), INDEX IDX_DFC1EE5799E6F5DF (player_id), INDEX IDX_DFC1EE5751796E0B (pnj_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('ALTER TABLE map ADD CONSTRAINT FK_93ADAABBE48FD905 FOREIGN KEY (game_id) REFERENCES game (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE map_token ADD CONSTRAINT FK_DFC1EE5753C55F64 FOREIGN KEY (map_id) REFERENCES map (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE map_token ADD CONSTRAINT FK_DFC1EE5799E6F5DF FOREIGN KEY (player_id) REFERENCES player (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE map_token ADD CONSTRAINT FK_DFC1EE5751796E0B FOREIGN KEY (pnj_id) REFERENCES pnj (id) ON DELETE SET NULL');
        $this->addSql('ALTER TABLE game ADD active_map_id INT DEFAULT NULL');
        // each game's single map becomes its first, active map; its pins move onto it
        $this->addSql("INSERT INTO map (game_id, name, image) SELECT id, 'Carte', map FROM game WHERE map IS NOT NULL");
        $this->addSql('UPDATE game g JOIN map m ON m.game_id = g.id SET g.active_map_id = m.id');
        $this->addSql('ALTER TABLE game DROP map');
        $this->addSql('ALTER TABLE game ADD CONSTRAINT FK_232B318CCCFC8673 FOREIGN KEY (active_map_id) REFERENCES map (id) ON DELETE SET NULL');
        $this->addSql('CREATE INDEX IDX_232B318CCCFC8673 ON game (active_map_id)');
        $this->addSql('ALTER TABLE pin ADD map_id INT DEFAULT NULL, CHANGE team hidden TINYINT NOT NULL');
        $this->addSql('UPDATE pin p JOIN game g ON g.id = p.game_id SET p.map_id = g.active_map_id, p.hidden = 0');
        $this->addSql('DELETE FROM pin WHERE map_id IS NULL');
        $this->addSql('ALTER TABLE pin MODIFY map_id INT NOT NULL');
        $this->addSql('ALTER TABLE pin ADD CONSTRAINT FK_B5852DF353C55F64 FOREIGN KEY (map_id) REFERENCES map (id) ON DELETE CASCADE');
        $this->addSql('CREATE INDEX IDX_B5852DF353C55F64 ON pin (map_id)');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE map DROP FOREIGN KEY FK_93ADAABBE48FD905');
        $this->addSql('ALTER TABLE map_token DROP FOREIGN KEY FK_DFC1EE5753C55F64');
        $this->addSql('ALTER TABLE map_token DROP FOREIGN KEY FK_DFC1EE5799E6F5DF');
        $this->addSql('ALTER TABLE map_token DROP FOREIGN KEY FK_DFC1EE5751796E0B');
        $this->addSql('DROP TABLE map');
        $this->addSql('DROP TABLE map_token');
        $this->addSql('ALTER TABLE game DROP FOREIGN KEY FK_232B318CCCFC8673');
        $this->addSql('DROP INDEX IDX_232B318CCCFC8673 ON game');
        $this->addSql('ALTER TABLE game ADD map VARCHAR(255) DEFAULT NULL, DROP active_map_id');
        $this->addSql('ALTER TABLE pin DROP FOREIGN KEY FK_B5852DF353C55F64');
        $this->addSql('DROP INDEX IDX_B5852DF353C55F64 ON pin');
        $this->addSql('ALTER TABLE pin DROP map_id, CHANGE hidden team TINYINT NOT NULL');
    }
}
