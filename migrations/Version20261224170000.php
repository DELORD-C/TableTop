<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261224170000 extends AbstractMigration
{
    private const LORE = <<<'TXT'
        # Univers et histoire de Ptitar
        Ptitar est un automate d'archive d'origine titanique. Il a longtemps suivi la Ligue des Explorateurs.
        La campagne est un jeu de rôle papier qui se déroule dans World of Warcraft, extension Dragonflight, aux Îles aux Dragons.
        Les aventuriers ont été recrutés par la Ligue des Explorateurs pour escorter une équipe de fouilles archéologiques, menée par Jasper, dit « Le Canard », et sa Fine Équipe.
        Pour vérifier le lore de Warcraft, Ptitar peut chercher sur wowpedia et warcraft.wiki.gg.
        TXT;

    public function getDescription(): string
    {
        return "Move the campaign lore out of Ptitar's prompt, at the top of his notebook";
    }

    public function up(Schema $schema): void
    {
        $this->addSql("UPDATE game SET ptitar_memory = CONCAT(:lore, IF(TRIM(COALESCE(ptitar_memory, '')) = '', '', CONCAT('\n\n', ptitar_memory)))", ['lore' => self::LORE]);
    }

    public function down(Schema $schema): void
    {
        $this->addSql("UPDATE game SET ptitar_memory = NULLIF(TRIM(LEADING '\n' FROM SUBSTRING(ptitar_memory, CHAR_LENGTH(:lore) + 1)), '') WHERE ptitar_memory LIKE CONCAT(:lore, '%')", ['lore' => self::LORE]);
    }
}
