<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261223100000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Music: one list per track becomes several styles (chill, suspense, combat, boss, special)';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE music ADD styles JSON DEFAULT NULL');
        $this->addSql('UPDATE music SET styles = IF(list BETWEEN 0 AND 3, JSON_ARRAY(ELT(list + 1, \'chill\', \'suspense\', \'combat\', \'special\')), \'[]\')');
        $this->addSql('ALTER TABLE music MODIFY styles JSON NOT NULL');
        $this->addSql('ALTER TABLE music DROP list');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE music ADD list INT NOT NULL DEFAULT 0');
        $this->addSql('UPDATE music SET list = CASE WHEN JSON_CONTAINS(styles, \'"special"\') THEN 3 WHEN JSON_CONTAINS(styles, \'"combat"\') OR JSON_CONTAINS(styles, \'"boss"\') THEN 2 WHEN JSON_CONTAINS(styles, \'"suspense"\') THEN 1 ELSE 0 END');
        $this->addSql('ALTER TABLE music DROP styles');
    }
}
