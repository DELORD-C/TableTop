<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261223120000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'One level per game instead of per player, codes for the 5 default sounds, WoW race names as in App\DataClass\Wow';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE game ADD level INT DEFAULT 1 NOT NULL');
        $this->addSql('UPDATE game g SET level = GREATEST(1, COALESCE((SELECT MAX(p.lvl) FROM player p WHERE p.game_id = g.id), 1))');
        $this->addSql('ALTER TABLE player DROP lvl');
        $this->addSql("DELETE FROM change_request WHERE field = 'lvl'");

        $this->addSql('ALTER TABLE sound ADD code VARCHAR(30) DEFAULT NULL');
        $this->addSql("UPDATE sound s JOIN (SELECT MIN(id) id FROM sound WHERE file IN ('victory.mp3', 'levelup.mp3', 'fireball.mp3', 'critical.mp3', 'critical-failure.mp3') GROUP BY game_id, file) d ON d.id = s.id SET s.code = SUBSTRING_INDEX(s.file, '.', 1)");
        // games missing one get it, on the shared file in public/uploads/sound
        foreach (['victory' => 'peace', 'levelup' => 'arrow-up', 'fireball' => 'fire', 'critical' => 'dice-6', 'critical-failure' => 'dice-1'] as $code => $icon) {
            $this->addSql("INSERT INTO sound (game_id, file, icon, code) SELECT g.id, '$code.mp3', '$icon', '$code' FROM game g WHERE NOT EXISTS (SELECT 1 FROM sound s WHERE s.game_id = g.id AND s.code = '$code')");
        }
        $this->addSql('CREATE UNIQUE INDEX UNIQ_F88EC384E48FD90577153098 ON sound (game_id, code)');

        $this->addSql("UPDATE player SET race = 'Draeneï' WHERE race IN ('Dranei', 'Draenei')");
        $this->addSql("UPDATE player SET race = 'Mécagnome' WHERE race = 'Mechagnome'");
    }

    public function down(Schema $schema): void
    {
        $this->addSql('DROP INDEX UNIQ_F88EC384E48FD90577153098 ON sound');
        $this->addSql('ALTER TABLE sound DROP code');
        $this->addSql('ALTER TABLE player ADD lvl INT DEFAULT NULL');
        $this->addSql('UPDATE player p JOIN game g ON g.id = p.game_id SET p.lvl = g.level');
        $this->addSql('ALTER TABLE game DROP level');
    }
}
