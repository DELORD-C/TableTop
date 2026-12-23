<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261223230000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Tokens replaced by WoW icons: players by their race / class / spec, PNJ by an icon picked by the MJ';
    }

    public function up(Schema $schema): void
    {
        $this->addSql("ALTER TABLE pnj ADD icon VARCHAR(64) DEFAULT 'inv_misc_monsterhead_01' NOT NULL");
        $this->addSql("UPDATE pnj p JOIN token t ON t.id = p.token_id SET p.icon = 'race_goblin_male' WHERE t.image = 'goblin.png'");
        foreach (['pnj', 'player'] as $table) {
            foreach ($this->connection->createSchemaManager()->listTableForeignKeys($table) as $key) {
                if ('token' === $key->getReferencedTableName()->toString()) {
                    $this->addSql(sprintf('ALTER TABLE %s DROP FOREIGN KEY %s', $table, $key->getObjectName()->getIdentifier()->getValue()));
                }
            }
            $this->addSql("ALTER TABLE $table DROP token_id");
        }
        $this->addSql('DROP TABLE token');
    }

    public function down(Schema $schema): void
    {
        $this->throwIrreversibleMigrationException('Tokens and their images are gone');
    }
}
