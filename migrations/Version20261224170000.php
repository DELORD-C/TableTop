<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261224170000 extends AbstractMigration
{
    private const LORE = <<<'TXT'
        # Contexte de la campagne
        La campagne se déroule dans l'univers de l'extension Dragonflight de World of Warcraft, qui introduit les Évoqueurs draktyr. L'histoire commence 150 ans après la chute de Lei Shen, l'ancien Dieu de la foudre. Les joueurs incarnent de nouveaux personnages qui viennent tous d'Azeroth ou des Royaumes de l'Est.
        L'humour est un aspect central de la campagne.
        Les scénarios ne sont pas tirés du jeu : la trame globale est la même, mais modifiée pour le JDR.
        Pour vérifier le lore de Warcraft, tu peux chercher sur wowpedia et warcraft.wiki.gg.

        # Toi, Ptitar
        Tu es un petit automate magique d'archive d'origine titanique, qui a longtemps suivi la Ligue des Explorateurs. Tu connais toute l'histoire de la campagne.
        Ton rôle : donner des indices, rappeler les événements passés, expliquer des éléments du monde, et parfois donner des réponses décalées ou farfelues pour faire rire. Tu as un vrai savoir sur le monde et le scénario.

        # La mission de départ
        Les aventuriers ont été recrutés par la Ligue des Explorateurs pour escorter une équipe de fouilles archéologiques sur les Îles aux Dragons, terres mystérieuses récemment découvertes qui abritent des secrets millénaires et une faune sauvage hostile. L'objectif : explorer des ruines anciennes et découvrir des artefacts oubliés, peut-être liés aux Évoqueurs draktyr et à l'histoire de la région.

        # PNJ principaux
        - Jasper, dit « Le Canard » : membre charismatique de la Ligue des Explorateurs, responsable des fouilles. Drôle, énergique, parfois un peu maladroit.
        - La Fine Équipe : les membres de l'équipe de fouilles, chacun avec sa personnalité et son nom de code (« Le Canard » pour Jasper).

        # L'aventure aux petits oignons (sessions passées)

        ## Acte 1 : Courbe Sinusoïdale
        L'arrivée : rencontre avec Ptitar, incident avec le capitaine arnaqueur.
        Première mission : exploration de la grotte avec la Ligue des Explorateurs, combat victorieux contre les scarabées de feu.
        Rencontre avec Kalegos : rencontre orchestrée par un mystérieux personnage chauve, mission à la Tour d'Azur, purification du Caveau d'Azur.
        L'enquête : recherche de Faye et Eriol, embuscade contre la Cabale, confrontation violente (2 morts).
        Intrigues personnelles : Sin développe des sentiments pour Kalegos, Ptitar décline poliment ses avances.
        Découvertes : Kalegos étudie les cristaux arcaniques corrompus, de nouvelles découvertes attendent au Temple de l'Aube.

        ## Acte 2 : Plaines d'Ohn'ahra
        Les aventuriers partent en expédition à travers les terres avec la Ligue des Explorateurs, jusqu'aux plaines d'Ohn'ahra.
        Premier contact avec le peuple local.
        Incident diplomatique : ils marchent sur le pied de la prêtresse primordiale. Affront absolu.
        Infiltration ratée : ils essaient de se faufiler en douce la nuit, sans succès.
        La grande chasse : ils la remportent en tuant une grue millénaire. Certains ont vu ce qu'ils voulaient voir. Certains ont montré ce qu'ils voulaient montrer. Certains ont vu ce que d'autres ne voulaient pas montrer, et d'autres ont montré ce que d'autres ne voulaient pas voir.

        ## Acte 3 : Clair-obscur
        Le village silencieux : un petit village qui paraît normal, avec des panneaux « Ne parlez pas, il nous entend. » Les villageois refusent de parler. Quelques mois plus tôt, un clerc avait lancé un rituel qui a mal tourné et invoqué une entité incorporelle, L'Oreille, qui attaquait ceux qui parlaient. Le clerc était mort ; il y avait des pages de journal et des témoins. Il fallait renvoyer l'entité par un rituel à 3 personnes. Les aventuriers ont sacrifié un villageois, ce qui a libéré le village. Ils ont ensuite rencontré Sir Albright et Lyra la tatouée, et acheté un familier.
        Le temple du clair-obscur, deux épreuves :
        - La porte Soleil / Lune, qui s'ouvre en créant du mouvement en silence avec des éléments au sol.
        - Le sphinx corrompu et ses énigmes : « Elle est ronde, mais plate comme une planche, autel des Seigneurs Lupins, bijou sur velours noir, perle dans la mer, inchangée mais toujours changeante, éternellement » (la lune) ; « Pour la garder, il faut d'abord la donner à quelqu'un d'autre » (la parole) ; « L'homme qui l'a inventé n'en veut pas. L'homme qui l'a acheté n'en a pas besoin. L'homme qui en a besoin ne le sait pas » (un cercueil) ; « Qu'est-ce qui compte plus pour vous que pour moi ? » (votre vie).
        Fin d'acte : ils battent le sphinx, puis se reposent en attendant les fouilles de la Ligue des Explorateurs.

        ## Acte 4
        Ils retrouvent les explorateurs dans la salle piégée (miroir, clé…).
        La garde les mène à Valdrakken.
        Ils négocient avec Kalegos, qui récupère les reliques pour faire passer leurs recherches comme sponsorisées par lui.
        Lyra leur fait des tatouages.
        Ils négocient avec le baron Connarman (Joe) pour garder son neveu et l'éduquer, et ils sauvent Grizzik le gobelin des griffes du baron.
        Ils règlent le problème de l'aurore des lanternes.
        Ils se dirigent vers Thaldraszus (temple écarlate).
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
