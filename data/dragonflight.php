<?php

/*
 * Bestiaire, rencontres et butins des Îles aux Dragons, chargés par `app:seed:dragonflight`.
 *
 * Équilibrage (4 joueurs niveau 1 : ~10-17 PV, 1d6 à 3d6 de dégâts, ~45 % de toucher) :
 * le groupe inflige ~9 dégâts par round. Un combat commun vaut ~30-45 PV d'ennemis (3-4 rounds),
 * un combat unique ~60-90 PV (6-8 rounds). Paliers d'un monstre :
 *   Sbire  4-5 PV,  1d6 ou 2 fixes, 30-40 %      Soldat  8-10 PV, 1d6, 40-45 %
 *   Brute 14-16 PV, 1d6+2, 40 %                   Élite  20-22 PV, 2d6, 45-50 %
 *   Boss  40-60 PV, 2d6+2, 55 %, une capacité de zone tous les 2-3 rounds.
 * Les combats montent ces valeurs au groupe (PNJ::scaledPVM) : +25 % de PV par niveau au-dessus de 1, +20 % par joueur
 * au-delà de 4 (-20 % en dessous), +2 % pour toucher par niveau, +1 dégât fixe tous les 2 niveaux.
 * Dans les notes, « +N » marque les dégâts qui suivent ce même bonus (1d6+N à tous) : la fiche du PNJ affiche la valeur du groupe.
 */

return [
    // nom, PV, initiative, dés (d6), dégâts fixes, toucher %, force, intelligence, social, perception, note
    'monsters' => [
        // Rivage de l'Éveil : patrouille djaradine
        ['Chien de lave', 5, 45, 1, 0, 35, 35, 5, 5, 50, "Sbire · Rivage de l'Éveil. Chien de roche en fusion dressé par les djaradins. Mord et s'accroche : la cible a -10 en Physique pour fuir."],
        ['Djaradin pilleur', 9, 30, 1, 0, 45, 50, 15, 15, 30, "Soldat · Rivage de l'Éveil. Géant de lave qui hait les dragons. Masse d'obsidienne."],
        ['Djaradin lance-magma', 8, 35, 1, 0, 45, 40, 20, 15, 45, "Soldat · Rivage de l'Éveil. Attaque à distance (javelot de magma). Reste en retrait derrière les autres."],
        ['Brute djaradine', 15, 20, 1, 2, 40, 65, 10, 10, 25, "Brute · Rivage de l'Éveil. Bouclier de basalte : la première attaque qui la touche chaque round fait 2 dégâts de moins."],
        ['Chaman de magma djaradin', 9, 30, 1, 0, 45, 30, 45, 20, 40, "Soldat · Rivage de l'Éveil. Peut renoncer à attaquer pour rendre 1d6 PV à un djaradin."],

        // Rivage de l'Éveil : nid de proto-drakes
        ['Dragonnet proto-drake', 4, 55, 1, 0, 30, 25, 5, 5, 45, "Sbire · Rivage de l'Éveil. Petit, vif, piaille pour appeler les adultes."],
        ['Proto-drake sauvage', 10, 45, 1, 0, 45, 45, 10, 5, 45, "Soldat · Rivage de l'Éveil. Drake primitif aux écailles ternes. Vol : ne peut être attaqué au corps à corps s'il réussit un test de Force."],
        ['Proto-drake cuirassé', 16, 30, 1, 2, 40, 60, 10, 5, 35, "Brute · Rivage de l'Éveil. Écailles épaisses comme des plaques. Coup de queue : touche aussi une 2e cible adjacente."],
        ['Couveuse proto-drake', 22, 35, 2, 0, 45, 60, 15, 5, 50, "Élite · Rivage de l'Éveil. Défend ses œufs avec fureur : +10 % de toucher si un dragonnet est tué."],
        ['Dompteur primaliste', 9, 35, 1, 0, 45, 40, 30, 30, 45, "Soldat · Toutes zones. Primaliste qui capture des proto-drakes. Fouet : la cible perd son prochain déplacement."],

        // Rivage de l'Éveil : la Faille brûlante
        ['Étincelle vivante', 4, 60, 0, 2, 40, 10, 20, 5, 40, "Sbire · Rivage de l'Éveil. Fragment de flamme élémentaire. Explose en mourant : 1 dégât aux adjacents."],
        ['Élémentaire de magma', 10, 25, 1, 0, 45, 50, 15, 5, 30, "Soldat · Rivage de l'Éveil. Coulée de roche fondue. Toucher à mains nues : 1 dégât de brûlure à l'attaquant."],
        ["Fragment d'obsidienne", 8, 40, 1, 0, 45, 45, 10, 5, 35, "Soldat · Rivage de l'Éveil. Éclat tranchant animé. Les armes contondantes lui font +2 dégâts."],
        ['Colosse de basalte', 16, 15, 1, 2, 40, 70, 5, 5, 20, "Brute · Rivage de l'Éveil. Lent et massif : agit en dernier quoi qu'il arrive."],
        ['Élémentaire de feu déchaîné', 20, 50, 2, 0, 45, 40, 40, 5, 40, "Élite · Rivage de l'Éveil. Tous les 3 rounds, vague de chaleur : 1d4+N dégâts à tous les joueurs proches."],

        // Rivage de l'Éveil : gorlocs de la côte
        ['Crabe des marées', 5, 35, 1, 0, 35, 40, 5, 5, 35, "Sbire · Côtes. Carapace dure, pinces sèches."],
        ['Gorloc', 5, 45, 1, 0, 35, 30, 10, 10, 40, "Sbire · Côtes. Créature amphibie gloutonne qui attaque en grappe."],
        ['Gorloc chasse-coquilles', 9, 40, 1, 0, 45, 45, 15, 10, 45, "Soldat · Côtes. Harpon d'os : peut attaquer à distance courte."],
        ['Oracle gorloc', 8, 30, 1, 0, 45, 25, 40, 15, 40, "Soldat · Côtes. Crachat de vase : la cible a -10 à son prochain jet."],
        ['Gorloc ventru', 15, 20, 1, 2, 40, 60, 5, 5, 25, "Brute · Côtes. Peut avaler un sbire allié pour récupérer 1d6 PV."],

        // Plaines d'Ohn'ahra : clan Nokhud
        ['Bakar de guerre', 5, 50, 1, 0, 35, 40, 5, 5, 60, "Sbire · Plaines d'Ohn'ahra. Chien centaure dressé à la chasse. Flaire les joueurs cachés."],
        ['Archer nokhud', 8, 45, 1, 0, 45, 40, 15, 15, 55, "Soldat · Plaines d'Ohn'ahra. Tire en galopant : impossible à engager au corps à corps le round où il recule."],
        ['Lancier nokhud', 10, 40, 1, 0, 45, 55, 10, 15, 40, "Soldat · Plaines d'Ohn'ahra. Charge au premier round : +2 dégâts."],
        ['Mystique nokhud', 8, 30, 1, 0, 45, 30, 45, 25, 45, "Soldat · Plaines d'Ohn'ahra. Appel du vent : une fois par combat, un allié rejoue son tour."],
        ['Champion nokhud', 21, 40, 2, 0, 50, 65, 20, 30, 45, "Élite · Plaines d'Ohn'ahra. Défie un joueur : +10 % de toucher contre lui tant qu'il est debout."],

        // Plaines d'Ohn'ahra : prédateurs des herbes hautes
        ['Ohuna de proie', 4, 60, 1, 0, 35, 20, 10, 5, 60, "Sbire · Plaines d'Ohn'ahra. Oiseau rapace des steppes, plonge en piqué."],
        ['Ohuna géant', 9, 50, 1, 0, 45, 40, 10, 5, 55, "Soldat · Plaines d'Ohn'ahra. Peut emporter un petit objet (sac, arme légère) sur un 01-10."],
        ['Serpent des herbes', 8, 45, 1, 0, 45, 35, 10, 5, 50, "Soldat · Plaines d'Ohn'ahra. Venin : 1 dégât au début des 2 prochains tours de la cible."],
        ['Argali enragé', 15, 35, 1, 2, 40, 60, 5, 5, 40, "Brute · Plaines d'Ohn'ahra. Coup de cornes : la cible tombe si elle rate un test de Physique."],
        ['Rôdeur de la steppe', 20, 55, 2, 0, 50, 55, 15, 5, 65, "Élite · Plaines d'Ohn'ahra. Grand félin des herbes. Attaque toujours en premier le premier round."],

        // Plaines d'Ohn'ahra : primalistes de la tempête
        ['Initié primaliste', 5, 35, 1, 0, 35, 30, 25, 20, 30, "Sbire · Toutes zones. Fanatique fraîchement recruté. Fuit si le combat tourne mal."],
        ["Invocateur d'orage primaliste", 9, 35, 1, 0, 45, 25, 50, 25, 40, "Soldat · Plaines d'Ohn'ahra. Éclair à distance. Peut invoquer une Étincelle vivante au lieu d'attaquer."],
        ['Élémentaire de foudre', 9, 55, 1, 0, 45, 35, 30, 5, 45, "Soldat · Plaines d'Ohn'ahra. Les armures métalliques lui donnent +10 % de toucher."],
        ["Garde-orage primaliste", 15, 30, 1, 2, 40, 60, 25, 20, 35, "Brute · Plaines d'Ohn'ahra. Protège un invocateur : les attaques contre lui ont -10 %."],
        ['Tempestaire primaliste', 21, 45, 2, 0, 50, 35, 60, 35, 50, "Élite · Plaines d'Ohn'ahra. Tous les 3 rounds, bourrasque : tous les joueurs reculent et perdent leur action de déplacement."],

        // Plaines d'Ohn'ahra : esprits des tertres (nuit)
        ['Feu follet hanté', 4, 55, 0, 2, 40, 5, 30, 5, 50, "Sbire · Plaines d'Ohn'ahra, nuit. Lumière pâle qui égare les voyageurs."],
        ['Ancêtre centaure tourmenté', 9, 40, 1, 0, 45, 45, 25, 20, 40, "Soldat · Plaines d'Ohn'ahra, nuit. Esprit lié à un tertre profané. Les armes non magiques font -1 dégât."],
        ['Hurleur des tertres', 8, 45, 1, 0, 45, 30, 30, 5, 50, "Soldat · Plaines d'Ohn'ahra, nuit. Cri : un joueur à 35 ou moins en Mental perd son prochain tour."],
        ['Gardien funéraire corrompu', 15, 25, 1, 2, 40, 60, 25, 10, 30, "Brute · Plaines d'Ohn'ahra, nuit. Disparaît si on rend l'offrande volée au tertre."],
        ['Esprit de la Grande Chasse', 20, 50, 2, 0, 50, 50, 40, 30, 60, "Élite · Plaines d'Ohn'ahra, nuit. Écho de la grue millénaire. Peut être apaisé (test Social à -20) au lieu d'être vaincu."],

        // Travée d'Azur : gnolls Rohzor
        ['Petit gnoll', 5, 45, 1, 0, 35, 30, 10, 5, 45, "Sbire · Travée d'Azur. Ricane, mord, vole tout ce qui brille."],
        ['Gnoll écorcheur', 9, 40, 1, 0, 45, 50, 15, 10, 40, "Soldat · Travée d'Azur. Hachette rouillée : sur un 01-05, la blessure saigne (1 dégât par tour, 2 tours)."],
        ['Mystique gnoll', 8, 30, 1, 0, 45, 25, 40, 15, 40, "Soldat · Travée d'Azur. Totem d'os : les gnolls proches ont +5 % de toucher."],
        ['Gnoll brute', 15, 30, 1, 2, 40, 60, 10, 5, 30, "Brute · Travée d'Azur. Ivre de sang : +2 dégâts quand il est sous la moitié de ses PV."],
        ['Chef de meute gnoll', 21, 45, 2, 0, 50, 55, 25, 20, 45, "Élite · Travée d'Azur. Les gnolls fuient dès qu'il tombe."],

        // Travée d'Azur : arcane sauvage
        ['Fragment arcanique', 4, 55, 0, 2, 40, 10, 40, 5, 40, "Sbire · Travée d'Azur. Éclat de cristal corrompu qui flotte. Lien avec les cristaux étudiés par Kalecgos."],
        ["Élémentaire d'arcane instable", 9, 45, 1, 0, 45, 25, 50, 5, 40, "Soldat · Travée d'Azur. Sur un toucher de 01-05, il se téléporte derrière un autre joueur."],
        ['Wyrm de mana', 8, 50, 1, 0, 45, 30, 45, 5, 50, "Soldat · Travée d'Azur. Morsure : la cible perd 1 PM."],
        ["Gardien d'azur corrompu", 16, 30, 1, 2, 40, 55, 45, 20, 40, "Brute · Travée d'Azur. Ancien protecteur du Caveau d'Azur rendu fou par les cristaux."],
        ['Golem arcanique errant', 22, 25, 2, 0, 45, 65, 30, 5, 35, "Élite · Travée d'Azur. Insensible aux effets mentaux. Un test de Mental à -10 sur ses runes le désactive 1 round."],

        // Travée d'Azur : bêtes de la toundra
        ['Corbeau des neiges', 4, 60, 0, 2, 40, 15, 15, 5, 60, "Sbire · Travée d'Azur. Vise les yeux. Fuit au premier coup reçu."],
        ['Loup de givre', 9, 50, 1, 0, 45, 45, 10, 5, 55, "Soldat · Travée d'Azur. Chasse en meute : +5 % de toucher par autre loup sur la même cible."],
        ['Lynx des neiges', 8, 55, 1, 0, 45, 40, 10, 5, 60, "Soldat · Travée d'Azur. Invisible dans la neige : attaque surprise au premier round."],
        ['Ours des glaces', 16, 30, 1, 2, 40, 70, 10, 5, 40, "Brute · Travée d'Azur. Étreinte : la cible est immobilisée jusqu'à un test de Physique réussi."],
        ['Mammouth laineux', 22, 20, 2, 0, 45, 75, 10, 5, 35, "Élite · Travée d'Azur. Piétinement : touche 2 joueurs adjacents. Peut être calmé par un druide ou un chasseur (test Social)."],

        // Travée d'Azur : primalistes du givre
        ['Initié du givre', 5, 35, 1, 0, 35, 30, 25, 15, 30, "Sbire · Travée d'Azur. Cultiste de Vyranoth, mains bleuies par le froid."],
        ['Élémentaire de glace', 10, 30, 1, 0, 45, 50, 20, 5, 35, "Soldat · Travée d'Azur. Son toucher ralentit : la cible agit en dernier au round suivant."],
        ['Lieur de givre primaliste', 9, 35, 1, 0, 45, 25, 50, 25, 40, "Soldat · Travée d'Azur. Prison de glace : une fois par combat, un joueur perd son tour."],
        ['Géant de givre', 16, 20, 1, 2, 40, 70, 15, 10, 30, "Brute · Travée d'Azur. Le feu lui fait +2 dégâts."],
        ["Matriarche de l'hiver", 21, 40, 2, 0, 50, 40, 60, 40, 45, "Élite · Travée d'Azur. Tous les 3 rounds, blizzard : 1d4+N dégâts à tous et -10 % de toucher pour les joueurs ce round."],

        // Thaldraszus : vol de l'Infini
        ['Dragonnet infini', 5, 55, 1, 0, 35, 25, 30, 5, 45, "Sbire · Thaldraszus. Petit dragon de bronze terni, aux écailles qui scintillent hors du temps."],
        ["Agent de l'Infini", 9, 45, 1, 0, 45, 40, 40, 35, 45, "Soldat · Thaldraszus. Humanoïde au visage flou. Peut rejouer une attaque ratée une fois par combat."],
        ["Wyrm temporel de l'Infini", 9, 50, 1, 0, 45, 35, 45, 5, 45, "Soldat · Thaldraszus. Ralentissement : la cible ne peut pas utiliser de capacité au prochain tour."],
        ['Anomalie temporelle', 15, 35, 1, 2, 40, 40, 50, 5, 40, "Brute · Thaldraszus. Chaque round, lancer 1d6 : sur 6, elle revient à ses PV du round précédent."],
        ["Chronodrake de l'Infini", 21, 50, 2, 0, 50, 55, 55, 20, 50, "Élite · Thaldraszus. Souffle du temps : une fois, annule les dégâts du dernier coup reçu."],

        // Valdrakken et routes : la Cabale
        ['Coupe-jarret de la Cabale', 5, 50, 1, 0, 35, 35, 15, 20, 45, "Sbire · Valdrakken, routes. Voyou payé pour harceler. Se rend facilement (test Social)."],
        ['Assassin de la Cabale', 9, 55, 1, 1, 45, 45, 25, 30, 55, "Soldat · Valdrakken, routes. Lame empoisonnée. Attaque surprise si le groupe ne réussit pas un test de Perception."],
        ['Mage renégat de la Cabale', 8, 40, 1, 0, 45, 20, 55, 35, 45, "Soldat · Valdrakken, routes. Trait de givre ou de feu à distance. Porte souvent des notes chiffrées."],
        ['Exécuteur de la Cabale', 15, 30, 1, 2, 40, 65, 20, 25, 35, "Brute · Valdrakken, routes. Hache à deux mains. Vise toujours le joueur le plus blessé."],
        ['Lieutenant de la Cabale', 21, 45, 2, 0, 50, 50, 45, 50, 50, "Élite · Valdrakken, routes. Connaît une partie des plans de la Cabale. Préfère fuir que mourir (sous 5 PV)."],

        // Thaldraszus : gardiens titans déréglés
        ['Rouage gardien', 4, 50, 0, 2, 40, 30, 10, 5, 40, "Sbire · Thaldraszus. Petit automate titan qui grince. Cousin lointain de Ptitar."],
        ['Mécanisme de garde', 9, 35, 1, 0, 45, 50, 25, 5, 40, "Soldat · Thaldraszus. Répète « Intrus » en titanique. Un test de Mental à -20 peut le remettre en veille."],
        ['Tourelle titanique', 8, 45, 1, 0, 45, 30, 30, 5, 60, "Soldat · Thaldraszus. Fixe, tire à distance. Désactivable par un test de Mental sur son socle."],
        ['Construct de pierre', 16, 20, 1, 2, 40, 70, 10, 5, 30, "Brute · Thaldraszus. Insensible au poison et au saignement."],
        ['Sentinelle titanique déréglée', 22, 35, 2, 0, 50, 60, 45, 5, 50, "Élite · Thaldraszus. Rayon de purge : tous les 3 rounds, 2d6+N sur un joueur, la moitié en réussissant un test de Physique."],

        // Valdrakken : bas-fonds et tavernes
        ['Tire-laine', 4, 60, 0, 2, 35, 25, 25, 40, 55, "Sbire · Valdrakken. Préfère voler une bourse (1d6 po) que se battre."],
        ['Bagarreur de taverne', 9, 30, 1, 0, 45, 55, 10, 25, 25, "Soldat · Valdrakken. Ivre, se bat aux poings et à la chaise. Ne cherche pas à tuer."],
        ['Mercenaire gobelin', 8, 50, 1, 1, 45, 35, 35, 40, 45, "Soldat · Valdrakken. Tromblon : 1d6+1+N à distance. Change de camp contre 20 po (test Social)."],
        ['Videur ogre', 16, 20, 1, 2, 40, 75, 5, 15, 25, "Brute · Valdrakken. Attrape un joueur et le jette dehors : il quitte le combat 1 round."],
        ['Duelliste dracthyr renégat', 21, 55, 2, 0, 50, 55, 40, 35, 50, "Élite · Valdrakken. Riposte : une fois par round, quand un joueur le rate au corps à corps, il le frappe aussitôt (1d6+N)."],

        // Confins Interdits : ruines dracthyres
        ['Esprit dracthyr égaré', 5, 50, 0, 2, 40, 15, 35, 20, 45, "Sbire · Confins Interdits. Murmure des noms oubliés de l'Éveil."],
        ['Sentinelle dracthyre déchue', 10, 40, 1, 0, 45, 55, 30, 15, 45, "Soldat · Confins Interdits. Armure d'écailles noires, garde des ruines depuis des millénaires."],
        ['Dragonide corrompu', 9, 40, 1, 0, 45, 50, 25, 15, 40, "Soldat · Confins Interdits. Serviteur noir du temps de Neltharion. Frénésie sous 4 PV : +2 dégâts."],
        ['Gardien des cendres', 15, 25, 1, 2, 40, 65, 20, 5, 30, "Brute · Confins Interdits. Statue animée. Libère un nuage de cendres en mourant : -10 en Perception pour tous 1 round."],
        ['Évocateur fou', 20, 45, 2, 0, 50, 40, 65, 20, 50, "Élite · Confins Interdits. Souffle désintégrant en ligne : touche 2 joueurs alignés."],

        // Gouffre de Zaralek : niffens hostiles
        ['Niffen chapardeur', 4, 55, 0, 2, 35, 25, 20, 30, 55, "Sbire · Gouffre de Zaralek. Petit mole-taupe kleptomane. Fuit avec un objet sur un 01-10."],
        ['Niffen fouisseur', 9, 35, 1, 0, 45, 50, 20, 20, 45, "Soldat · Gouffre de Zaralek. Creuse : peut disparaître sous terre 1 round et ressortir derrière un joueur."],
        ['Niffen lance-pierres', 8, 45, 1, 0, 45, 35, 20, 20, 55, "Soldat · Gouffre de Zaralek. Tire des cailloux de lave refroidie à distance."],
        ['Contremaître niffen', 15, 30, 1, 2, 40, 55, 35, 40, 40, "Brute · Gouffre de Zaralek. Pioche géante. Négocie volontiers (test Social) si on lui laisse son butin."],
        ['Chef de tunnel niffen', 20, 40, 2, 0, 50, 50, 45, 45, 50, "Élite · Gouffre de Zaralek. Peut provoquer un éboulement une fois : 1d6+N à tous, test de Physique pour éviter."],

        // Gouffre de Zaralek : bêtes des profondeurs
        ['Papillon cendré', 4, 60, 0, 2, 35, 10, 10, 5, 50, "Sbire · Gouffre de Zaralek. Ses écailles brûlent les yeux : -5 de toucher à la cible."],
        ['Escargot de lave', 10, 15, 1, 0, 45, 45, 5, 5, 25, "Soldat · Gouffre de Zaralek. Lent. Sa trace brûle : 1 dégât à qui passe derrière lui."],
        ['Rampeur des profondeurs', 8, 45, 1, 0, 45, 45, 10, 5, 50, "Soldat · Gouffre de Zaralek. Insecte géant à multiples pattes. Grimpe aux parois."],
        ['Scarabée de feu', 15, 30, 1, 2, 40, 60, 5, 5, 35, "Brute · Gouffre de Zaralek, grottes. Même espèce que ceux de la grotte de la Ligue, en plus gros."],
        ['Ver des cavernes géant', 22, 25, 2, 0, 45, 70, 5, 5, 40, "Élite · Gouffre de Zaralek. Surgit du sol : attaque surprise. Avale un joueur sur un 01-05 (2d6+N de plus au round suivant s'il n'est pas libéré)."],

        // Toutes zones : fidèles de la Flamme (cultes de Fyrakk)
        ['Acolyte de la Flamme', 5, 40, 1, 0, 35, 30, 30, 20, 35, "Sbire · Toutes zones. Cultiste encapuchonné, marque d'une flamme noire sur la main."],
        ['Pyromancien de la Flamme', 8, 40, 1, 1, 45, 25, 55, 30, 40, "Soldat · Toutes zones. Boule de feu : 1d6+1+N à distance."],
        ['Dragonide de la Flamme', 10, 40, 1, 0, 45, 55, 20, 15, 40, "Soldat · Toutes zones. Dragonide enflammé, sert le culte par la peur."],
        ['Écorce-brûlée', 16, 20, 1, 2, 40, 65, 20, 5, 35, "Brute · Toutes zones. Ancien protecteur sylvestre corrompu par la flamme. Le givre lui fait +2 dégâts."],
        ['Porte-flamme', 21, 45, 2, 0, 50, 45, 55, 40, 45, "Élite · Toutes zones. Tous les 3 rounds, enflamme le sol : 1d4+N à tous les joueurs au contact."],

        // Rencontres uniques : boss
        ['Seigneur de guerre Sargha', 50, 40, 2, 2, 55, 70, 40, 40, 50, "Boss · Rivage de l'Éveil. Cheffe djaradine qui pille les œufs de dragons. Tous les 3 rounds, Fléau de lave : 1d6+N à tous. À la moitié de ses PV, appelle 1d2 Chien de lave. Butin : Hache de Sargha."],
        ['Balakar Khan', 55, 50, 2, 2, 55, 70, 35, 50, 55, "Boss · Plaines d'Ohn'ahra. Khan du clan Nokhud, a juré de soumettre les centaures. Charge (round 1 et sous 50 % PV) : 2d6+4+N. Défi du khan : si un joueur l'affronte seul 2 rounds, les lanciers reculent."],
        ['Erkhart Veine-d\'orage', 45, 50, 2, 2, 55, 40, 70, 45, 55, "Boss · Plaines d'Ohn'ahra. Haut primaliste de la tempête. Tous les 2 rounds, Chaîne d'éclairs : 1d6+N sur 3 joueurs. Bouclier d'orage tant qu'un Élémentaire de foudre est en vie : -2 dégâts reçus."],
        ['Kragg Croc-Noir', 50, 45, 2, 2, 55, 70, 25, 30, 50, "Boss · Travée d'Azur. Roi de guerre des gnolls Rohzor. Hurlement (1 fois par combat) : les gnolls rejouent leur tour. Sous 15 PV, fuit si un chemin est libre."],
        ['Écho de Leymor', 45, 35, 2, 2, 55, 50, 70, 5, 50, "Boss · Travée d'Azur. Reflet corrompu de l'antique gardien des lignes telluriques du Caveau d'Azur. Tous les 3 rounds, Explosion tellurique : 1d6+N à tous. Chaque Fragment arcanique en vie lui rend 2 PV par round."],
        ['Chronikar', 55, 55, 2, 2, 55, 55, 75, 30, 60, "Boss · Thaldraszus. Dragonne du vol de l'Infini qui veut réécrire l'Éveil. Tous les 3 rounds, Sable du temps : un joueur rejoue le round précédent (ses PV reviennent à leur valeur d'alors). Butin : Sablier fêlé de l'Infini."],
        ['Vexmoor, maître-espion de la Cabale', 45, 60, 2, 2, 55, 50, 55, 70, 70, "Boss · Valdrakken. Tête visible de la Cabale. Fumigène (1 fois) : disparaît 1 round et revient derrière le joueur le plus faible, +2d6+N. Parle beaucoup : un test Social réussi lui arrache une information sur les commanditaires."],
        ['Kurog Totem-Sinistre', 60, 45, 2, 3, 55, 75, 65, 40, 50, "Boss · Thaldraszus, fin d'acte. Tauren primaliste qui a dérobé le pouvoir des quatre éléments. Change d'élément tous les 2 rounds (1d4) : 1 Feu (1d6+N à tous), 2 Givre (un joueur perd son tour), 3 Terre (-2 dégâts reçus), 4 Foudre (2d6+N sur un joueur). Prévu pour un groupe de niveau 3+."],
        ['Grondeterre, le ver ancien', 60, 25, 2, 3, 55, 80, 10, 5, 45, "Boss · Gouffre de Zaralek. Ver millénaire qui creuse les tunnels du Gouffre. Tous les 2 rounds, s'enfouit puis ressurgit : 2d6+N au joueur le plus proche, test de Physique pour moitié. Ses Rampeurs viennent de ses œufs."],
        ['Hydre des Confins', 60, 40, 2, 2, 55, 70, 20, 5, 55, "Boss · Confins Interdits. Hydre noire à trois têtes, résultat d'une expérience de Neltharion. Attaque 3 fois par round (une par tête, 1d6+2+N chacune) : chaque tête a 20 PV, l'hydre meurt quand les trois tombent. Une tête tranchée par une arme de feu ne repousse pas, sinon elle repousse avec 10 PV au bout de 2 rounds."],
    ],

    // nom, rareté (1-5), tags, composition, description [, disposition, menace par défaut]
    'encounters' => [
        ['Patrouille djaradine', 1, ['rivage'], "1d2 Chien de lave\n1 Djaradin pilleur\n1 Djaradin lance-magma\n1 Chaman de magma djaradin\n1 Brute djaradine", "Des pillards djaradins descendent des volcans à la recherche d'œufs de dragons. Le chaman reste derrière la brute. Butin conseillé : minerai de sérévite, essence de feu."],
        ['Nid de proto-drakes', 1, ['rivage'], "1d3 Dragonnet proto-drake\n1 Proto-drake sauvage\n1 Proto-drake cuirassé\n1 Couveuse proto-drake\n1 Dompteur primaliste", "Un primaliste tente de voler des œufs dans un nid. Les drakes attaquent tout ce qui bouge, primaliste compris : les joueurs peuvent laisser les deux camps s'affaiblir. Butin : écailles de proto-drake, œuf de proto-drake (rare)."],
        ['La Faille brûlante', 2, ['rivage'], "1d3 Étincelle vivante\n1 Élémentaire de magma\n1 Fragment d'obsidienne\n1 Colosse de basalte\n1 Élémentaire de feu déchaîné", "Une faille s'ouvre et crache des élémentaires. Fermer la faille (test de Mental à -20, 2 réussites) fait disparaître les sbires. Butin : essence de feu, obsidienne."],
        ['Embuscade gorloc', 1, ['rivage', 'côte', 'azur'], "1d3 Gorloc\n1 Crabe des marées\n1 Gorloc chasse-coquilles\n1 Oracle gorloc\n1 Gorloc ventru", "Sur une plage, des gorlocs affamés jaillissent du sable mouillé. Ils lâchent prise si on leur jette de la nourriture (1 ration = 1 gorloc). Butin : poisson, perles."],
        ['Raid nokhud', 1, ['ohnahra'], "1d2 Bakar de guerre\n1 Archer nokhud\n1 Lancier nokhud\n1 Mystique nokhud\n1 Champion nokhud", "Des cavaliers du clan Nokhud fondent sur un campement. Les centaures Maruuk locaux peuvent aider si les joueurs ont réparé l'affront fait à la prêtresse. Butin : flèches, cuir résilient."],
        ['Les herbes hautes', 1, ['ohnahra'], "1d2 Ohuna de proie\n1 Ohuna géant\n1 Serpent des herbes\n1 Argali enragé\n1 Rôdeur de la steppe", "La faune des plaines n'apprécie pas les intrus. Le rôdeur observe d'abord : un test de Perception réussi le repère avant l'attaque. Butin : cuir, plumes, viande."],
        ['Cercle de tempête', 2, ['ohnahra'], "1d2 Initié primaliste\n1 Invocateur d'orage primaliste\n1 Élémentaire de foudre\n1 Garde-orage primaliste\n1 Tempestaire primaliste", "Des primalistes chargent une pierre-tempête au sommet d'une colline. Briser la pierre (15 PV, aucune attaque) dissipe les élémentaires. Butin : essence d'air, ordres primalistes."],
        ['Les tertres hantés', 2, ['ohnahra', 'nuit'], "1d2 Feu follet hanté\n1 Ancêtre centaure tourmenté\n1 Hurleur des tertres\n1 Gardien funéraire corrompu\n1 Esprit de la Grande Chasse", "La nuit, les morts des tertres se lèvent depuis la grande chasse. Rendre l'offrande volée ou mener un rituel d'apaisement (Social) peut éviter le combat. Butin : encens, amulette funéraire."],
        ['Camp de gnolls', 1, ['azur'], "1d3 Petit gnoll\n1 Gnoll écorcheur\n1 Mystique gnoll\n1 Gnoll brute\n1 Chef de meute gnoll", "Un camp Rohzor plein d'objets volés aux tuskarrs. Tuer le chef fait fuir les autres. Butin : bourse, objets tuskarrs (à rendre pour de la réputation)."],
        ['Cristaux corrompus', 2, ['azur', 'arcane'], "1d3 Fragment arcanique\n1 Élémentaire d'arcane instable\n1 Wyrm de mana\n1 Gardien d'azur corrompu\n1 Golem arcanique errant", "Des cristaux arcaniques corrompus pulsent dans une clairière. Kalecgos paierait pour un échantillon intact. Butin : poussière arcanique, cristal corrompu (rare)."],
        ['Prédateurs de la toundra', 1, ['azur', 'neige'], "1d2 Corbeau des neiges\n1 Loup de givre\n1 Lynx des neiges\n1 Ours des glaces\n1 Mammouth laineux", "Le mammouth n'est pas hostile au départ : il charge seulement si on attaque un animal près de lui. Butin : fourrure dense, viande de mammouth."],
        ['Autel de givre', 2, ['azur', 'neige'], "1d2 Initié du givre\n1 Élémentaire de glace\n1 Lieur de givre primaliste\n1 Géant de givre\n1 Matriarche de l'hiver", "Des fidèles de Vyranoth gèlent une rivière pour couper la route des tuskarrs. Le feu fait fondre l'autel en 2 rounds. Butin : essence de givre, cristal de givre."],
        ['Faille du vol de l\'Infini', 2, ['thaldraszus', 'temps'], "1d2 Dragonnet infini\n1 Agent de l'Infini\n1 Wyrm temporel de l'Infini\n1 Anomalie temporelle\n1 Chronodrake de l'Infini", "Une déchirure temporelle laisse passer le vol de l'Infini. Le vol de bronze récompense ceux qui la referment. Butin : sable du temps, écaille de bronze."],
        ['Guet-apens de la Cabale', 2, ['valdrakken', 'route'], "1d2 Coupe-jarret de la Cabale\n1 Assassin de la Cabale\n1 Mage renégat de la Cabale\n1 Exécuteur de la Cabale\n1 Lieutenant de la Cabale", "La Cabale n'a pas oublié l'embuscade de l'acte 1. Le lieutenant porte une lettre qui mène à Vexmoor. Butin : poison, lettre chiffrée, bourse."],
        ['Gardiens déréglés', 2, ['thaldraszus', 'ruines'], "1d3 Rouage gardien\n1 Mécanisme de garde\n1 Tourelle titanique\n1 Construct de pierre\n1 Sentinelle titanique déréglée", "Une salle titanique se réveille. Ptitar peut tenter de leur parler (test Mental à -10) : en cas de réussite, les constructs se calment. Butin : rouages, noyau titanique."],
        ['Bagarre à Valdrakken', 1, ['valdrakken', 'ville'], "1d2 Tire-laine\n1 Bagarreur de taverne\n1 Mercenaire gobelin\n1 Videur ogre\n1 Duelliste dracthyr renégat", "Une bagarre de taverne qui dégénère. Personne ne meurt : à 0 PV on est assommé. La garde arrive au round 5. Butin : bourse, chope, réputation douteuse."],
        ['Ruines dracthyres', 2, ['confins', 'ruines'], "1d2 Esprit dracthyr égaré\n1 Sentinelle dracthyre déchue\n1 Dragonide corrompu\n1 Gardien des cendres\n1 Évocateur fou", "Dans les Confins Interdits, des ruines où dormaient les dracthyrs. L'évocateur garde un journal sur les expériences de Neltharion. Butin : fragment de journal, écailles noires."],
        ['Tunnel niffen', 1, ['zaralek', 'grotte'], "1d3 Niffen chapardeur\n1 Niffen fouisseur\n1 Niffen lance-pierres\n1 Contremaître niffen\n1 Chef de tunnel niffen", "Les niffens défendent leur trésor. Un échange (objets brillants, nourriture) peut tout arrêter. Butin : minerai, babioles brillantes."],
        ['Le ventre du Gouffre', 2, ['zaralek', 'grotte'], "1d2 Papillon cendré\n1 Escargot de lave\n1 Rampeur des profondeurs\n1 Scarabée de feu\n1 Ver des cavernes géant", "Le sol tremble. Le ver surgit au round 2 si personne ne l'a repéré (Perception). Butin : chitine, glande de lave."],
        ['Rite de la Flamme', 2, [], "1d2 Acolyte de la Flamme\n1 Pyromancien de la Flamme\n1 Dragonide de la Flamme\n1 Écorce-brûlée\n1 Porte-flamme", "Un rituel de la Flamme dans une clairière brûlée. Interrompre le rite (Mental) avant le round 4 empêche le Porte-flamme d'agir deux fois. Butin : braise noire, essence de feu."],

        ['Le pillage de Sargha', 3, ['rivage'], "1 Seigneur de guerre Sargha\n1 Djaradin lance-magma\n1 Brute djaradine", "Sargha attaque un nid du vol rouge. Si les joueurs sauvent au moins 2 œufs, Alexstrasza en entend parler. Butin : Hache de Sargha, faveur du vol rouge."],
        ['Le défi de Balakar Khan', 4, ['ohnahra'], "1 Balakar Khan\n2 Lancier nokhud\n1 Mystique nokhud", "Balakar provoque le groupe en duel devant le clan. Le combat peut se faire en duel pur (un champion contre le khan) ou en mêlée. Butin : Lance du khan, réputation Maruuk."],
        ['La colère d\'Erkhart', 3, ['ohnahra'], "1 Erkhart Veine-d'orage\n2 Élémentaire de foudre\n1 Initié primaliste", "Au sommet d'une tour d'orage, Erkhart prépare l'arrivée de Raszageth. Tuer les élémentaires d'abord fait tomber son bouclier. Butin : Bâton de la tempête captive."],
        ['Le roi des Rohzor', 3, ['azur'], "1 Kragg Croc-Noir\n1d2 Petit gnoll\n1 Gnoll brute", "Kragg retient des tuskarrs prisonniers. Libérer les prisonniers pendant le combat (Physique) leur fait rejoindre la mêlée. Butin : Collier de crocs du roi, réputation tuskarre."],
        ['Le Caveau d\'Azur s\'éveille', 4, ['azur', 'arcane'], "1 Écho de Leymor\n1d3 Fragment arcanique", "La purification de l'acte 1 n'a pas tout réglé : un reflet de Leymor se forme dans les profondeurs du Caveau d'Azur. Kalecgos veut savoir ce qui l'a corrompu. Butin : Cœur de cristal purifié."],
        ['Chronikar et la fin des temps', 4, ['thaldraszus', 'temps'], "1 Chronikar\n2 Dragonnet infini\n1 Agent de l'Infini", "Chronikar tente de détourner une ligne temporelle autour du Temple. Nozdormu envoie le groupe à travers une faille. Butin : Sablier fêlé de l'Infini."],
        ['Le maître-espion', 4, ['valdrakken'], "1 Vexmoor, maître-espion de la Cabale\n1 Assassin de la Cabale\n1 Exécuteur de la Cabale", "Le groupe remonte jusqu'à la planque de la Cabale sous Valdrakken. Vexmoor préfère négocier s'il est sous la moitié de ses PV. Butin : Dagues jumelles de Vexmoor, registre de la Cabale."],
        ['Kurog, seigneur des éléments', 5, ['thaldraszus'], "1 Kurog Totem-Sinistre\n1 Initié primaliste\n1 Élémentaire de foudre\n1 Élémentaire de glace", "Combat de fin d'acte au cœur d'un caveau primaliste. Prévu pour un groupe de niveau 3+ : sinon, donner aux joueurs un allié (Lyra, Sir Albright) ou retirer les adds. Butin : Totem des quatre vents."],
        ['Le ver ancien', 4, ['zaralek', 'grotte'], "1 Grondeterre, le ver ancien\n1d2 Rampeur des profondeurs", "Les niffens demandent de l'aide : un ver énorme dévore leurs galeries. Les stalactites peuvent être abattues sur lui (Physique, 2d6). Butin : Dent de Grondeterre."],
        ['L\'hydre des Confins', 5, ['confins'], "1 Hydre des Confins", "Dans un laboratoire inondé des Confins Interdits, la dernière création de Neltharion. Prévu pour un groupe de niveau 3+. Couper les têtes au feu : torches, sorts ou huile. Butin : Écaille de l'hydre, notes de Neltharion."],
        // Rencontres amicales (pas de composition : les PNJ sont décrits, le MJ les joue)
        ['Caravane tuskarre', 1, ['azur', 'côte'], null, "Une famille tuskarre d'Iskaara tire un traîneau de poissons. Ils vendent ragoût tuskarr et fourrure dense, et paient 1 po les 5 crocs de gnoll. Si le groupe les escorte jusqu'au village, ils offrent un repas et un hamac pour la nuit.", 'friendly'],
        ['Chasseurs maruuk', 1, ['ohnahra'], null, "Trois cavaliers maruuk et leur bakar suivent une piste d'argali. Si l'affront à la prêtresse a été réparé, ils invitent le groupe à chasser (test de Physique : 1d3 galettes de Maruuk et du cuir). Sinon, regards froids et silence.", 'friendly'],
        ['Camp de la Ligue des Explorateurs', 1, [], null, "Un petit camp de la Ligue : tentes, cartes, un nain qui jure contre sa boussole. Ils échangent un repos sûr contre un rapport sur la zone, et vendent bandages, torches et baume de la Ligue. Ils ont peut-être des nouvelles de Faye et Eriol.", 'friendly'],
        ['Expédition Écaille-de-Dragon', 1, ['rivage', 'confins'], null, "Des cartographes de l'expédition, ravitaillés par des gobelins, cherchent des volontaires pour poser une balise sur un sommet (test de Physique). Récompense : 15 po et une boussole de la Ligue.", 'friendly'],
        ['Marchande de Valdrakken', 1, ['valdrakken', 'ville'], null, "Une vulpérine du Consortium des artisans tient un étal de potions et d'élixirs. Elle rachète herbes et minerais à bon prix (+10 % avec un test Social réussi) et connaît toutes les rumeurs du marché.", 'friendly'],
        ['Dragonnet égaré', 1, ['rivage', 'thaldraszus'], null, "Un dragonnet rouge, à peine éclos, piaille sous un rocher. Le ramener à un nid du vol rouge (une demi-journée) vaut la gratitude d'une gardienne : une grande potion de soin chacun.", 'friendly'],
        ['Troqueur niffen', 1, ['zaralek', 'grotte'], null, "Un niffen avec un sac plus gros que lui veut échanger. Il donne n'importe quoi pour un objet brillant (gemme, anneau, pièce polie) : minerai de draconium, champignons, ou une carte des tunnels.", 'friendly'],
        ['Pêcheurs d\'Iskaara', 1, ['azur', 'côte'], null, "Des tuskarrs relèvent leurs filets sur un lac gelé. Ils apprennent à pêcher à qui veut (test de Mental) : 1d4 poissons. Un vieux pêcheur raconte avoir vu des primalistes sur l'autre rive.", 'friendly'],
        ['Druidesse du Rêve', 2, ['ohnahra'], null, "Une druidesse elfe de la nuit veille sur un bosquet du Sanctuaire ombragé. Elle soigne gratuitement (tous les PV) ceux qui ont respecté la steppe, et peut parler aux esprits des tertres pour le groupe.", 'friendly'],
        ['Patrouille de la garde de Valdrakken', 1, ['valdrakken', 'thaldraszus', 'route'], null, "Des drakonides de la garde en patrouille. Polis mais méfiants si le groupe a fait du grabuge en ville. Ils escortent jusqu'à Valdrakken et signalent les attaques de la Cabale sur la route.", 'friendly'],
        ['Envoyé de Kalecgos', 2, ['azur', 'arcane'], null, "Un jeune dragon bleu sous forme d'elfe apporte un message de Kalecgos : il paie 40 po par cristal arcanique corrompu intact et propose d'enchanter une arme (+1 aux dégâts) pour 3 poussières arcaniques.", 'friendly'],
        ['Le gardien de bronze', 3, ['thaldraszus', 'temps'], null, "Un vieux dragon de bronze assis au bord d'une falaise regarde l'horizon. Il parle par énigmes, connaît la date de choses qui ne sont pas encore arrivées, et avertit le groupe d'un danger proche (le MJ donne un indice sur le prochain combat).", 'friendly'],
        ['Barde de taverne', 1, ['valdrakken', 'ville'], null, "Un barde pandaren cherche une histoire pour sa prochaine chanson. Raconter les exploits du groupe (test Social) leur vaut une tournée, 5 po et une réputation qui les précède : +5 en Social dans la ville jusqu'à la fin de la session.", 'friendly'],
        ['Forgeron itinérant', 1, [], null, "Un nain sombrefer avec une enclume sur un chariot. Il répare les armures, fabrique une arme en sérévite contre 3 minerais de sérévite et 5 po, ou en draconium contre 3 minerais de draconium et 15 po.", 'friendly'],
        ['Cuisinière tuskarre', 1, ['azur', 'côte'], null, "Une cuisinière célèbre d'Iskaara cherche de la viande de mammouth. Contre une portion, elle prépare un festin de mammouth rôti pour tout le groupe et donne sa recette.", 'friendly'],
        ['Dracthyr en quête de mémoire', 2, ['confins', 'rivage'], null, "Une évocatrice dracthyre, réveillée récemment, cherche des traces de son passé dans les ruines. Elle accompagne le groupe une journée (soins 1d6 une fois par combat) s'il l'aide à retrouver un fragment de journal.", 'friendly'],
        ['Centaure blessé', 1, ['ohnahra'], null, "Un jeune centaure teivaan a une flèche nokhud dans le flanc. Le soigner (test de Mental ou bandage) le sauve : il indique un raccourci et l'emplacement d'un camp nokhud.", 'friendly'],
        ['Contrebandier gobelin', 2, ['valdrakken', 'route', 'côte'], null, "Grizzik connaît du monde : un cousin gobelin vend sans poser de questions potions d'ombre, grenades à éclats et parchemins de téléportation, 20 % plus cher. Si le groupe a sauvé Grizzik du baron, prix normaux.", 'friendly'],
        ['Ptitar retrouve un cousin', 3, ['thaldraszus', 'ruines'], null, "Un vieil automate titan, à moitié enterré, réagit à la présence de Ptitar. Le réparer (test de Mental, 2 rouages titaniques) lui rend la parole : il connaît l'entrée cachée d'une salle titanique.", 'friendly'],
        ['Fête des lanternes', 2, ['valdrakken', 'nuit'], null, "Depuis que le groupe a réglé le problème de l'aurore des lanternes, un quartier entier organise une fête en leur honneur. Repas, musique, repos complet, et un habitant reconnaissant offre une potion de vitesse.", 'friendly'],
    ],

    // nom, rareté (1-5), quantité, catégorie, tags, description [, or]
    'loots' => [
        // Herbes
        ['Hochenblume', 1, '1d4', 'Composants', [], "Herbe commune des Îles aux Dragons. Base des potions de soin."],
        ['Saxifrage', 1, '1d3', 'Composants', ['rivage', 'thaldraszus'], "Fleur des rochers. Sert aux potions de mana et aux élixirs."],
        ['Coquelibulle', 1, '1d3', 'Composants', ['ohnahra', 'azur'], "Fleur aux pétales gonflés d'air. Ingrédient des potions de souffle."],
        ['Tordécorce', 1, '1d3', 'Composants', ['azur', 'ohnahra'], "Écorce noueuse. Sert aux potions de résistance."],
        ['Lotus de fièvre', 2, '1', 'Composants', ['rivage'], "Pousse près des coulées de lave. Ingrédient des élixirs de feu."],
        ['Fleur de givre', 2, '1d2', 'Composants', ['azur', 'neige'], "Fleur glacée qui ne fond jamais. Ingrédient des élixirs de givre."],
        ['Mousse luisante', 1, '1d4', 'Composants', ['zaralek', 'grotte'], "Éclaire faiblement. Une poignée éclaire comme une bougie pendant une heure."],
        ['Pétale de l\'Aube', 3, '1', 'Composants', ['thaldraszus'], "Fleur sacrée du Temple de l'Aube. Ingrédient des potions rares."],
        // Minerais et gemmes
        ['Minerai de sérévite', 1, '1d4', 'Composants', [], "Minerai le plus courant des îles. Base de l'équipement en sérévite."],
        ['Minerai de draconium', 2, '1d3', 'Composants', ['rivage', 'zaralek'], "Métal imprégné de magie draconique. Sert aux armes de qualité."],
        ['Minerai de khaz\'gorite', 3, '1d2', 'Composants', ['zaralek', 'confins'], "Métal titanique très dur. Pour les armes et armures supérieures."],
        ['Obsidienne', 1, '1d3', 'Composants', ['rivage'], "Verre volcanique tranchant."],
        ['Ysémeraude', 2, '1', 'Gemmes', [], "Gemme verte du vol d'émeraude. Vaut 25 po."],
        ['Neltharite', 2, '1', 'Gemmes', ['rivage', 'confins'], "Gemme noire. Vaut 25 po. Certains disent qu'elle murmure."],
        ['Alexstraszite', 3, '1', 'Gemmes', ['rivage'], "Gemme rouge du vol de la vie. Vaut 50 po."],
        ['Malygite', 3, '1', 'Gemmes', ['azur'], "Gemme bleue du vol d'azur. Vaut 50 po. Kalecgos s'y intéresse."],
        ['Nozdorite', 3, '1', 'Gemmes', ['thaldraszus'], "Gemme dorée du vol de bronze. Vaut 50 po."],
        // Cuirs, tissus, parties de monstres
        ['Cuir résilient', 1, '1d3', 'Composants', [], "Cuir épais de bête des îles."],
        ['Écailles de proto-drake', 1, '1d4', 'Composants', ['rivage'], "Écailles dures. 10 écailles = une pièce d'armure."],
        ['Fourrure dense', 1, '1d3', 'Composants', ['azur', 'neige'], "Garde au chaud. Indispensable dans la Travée d'Azur."],
        ['Étoffe sauvage', 1, '1d4', 'Composants', [], "Tissu des îles. Base des bandages et des habits."],
        ['Plumes d\'ohuna', 1, '1d4', 'Composants', ['ohnahra'], "Pour les flèches et les parures centaures."],
        ['Chitine de rampeur', 1, '1d3', 'Composants', ['zaralek', 'grotte'], "Plaque d'insecte légère et solide."],
        ['Glande de lave', 2, '1', 'Composants', ['zaralek', 'rivage'], "Explose si on la lance : 1d6 de dégâts à une cible. Instable."],
        ['Œuf de proto-drake', 3, '1', 'Butin', ['rivage'], "Encore tiède. Éclot en 1d6 semaines si on le garde au chaud : un compagnon fidèle, ou 60 po chez un éleveur."],
        ['Croc de gnoll', 1, '1d4', 'Composants', ['azur'], "Les tuskarrs paient 1 po les 5 crocs (prime)."],
        ['Rouage titanique', 2, '1d2', 'Composants', ['thaldraszus', 'ruines'], "Pièce d'un construct. Ptitar en serait ravi."],
        ['Sable du temps', 3, '1', 'Composants', ['thaldraszus', 'temps'], "Sable qui coule vers le haut. Le vol de bronze le rachète 30 po."],
        // Essences élémentaires
        ['Essence de feu', 1, '1d2', 'Composants', ['rivage'], "Flamme élémentaire capturée dans un bocal."],
        ['Essence de givre', 1, '1d2', 'Composants', ['azur', 'neige'], "Toujours froide au toucher."],
        ['Essence d\'air', 1, '1d2', 'Composants', ['ohnahra'], "Une brise prisonnière d'une fiole."],
        ['Essence de terre', 1, '1d2', 'Composants', ['zaralek'], "Un caillou qui pèse trois fois son poids."],
        ['Essence d\'ordre', 2, '1', 'Composants', ['thaldraszus'], "Énergie titanique pure. Rare et recherchée."],
        ['Poussière arcanique', 1, '1d4', 'Composants', ['azur', 'arcane'], "Reste d'un objet magique ou d'un cristal brisé."],
        ['Cristal arcanique corrompu', 3, '1', 'Composants', ['azur', 'arcane'], "Pulse d'une lueur malsaine. Kalecgos paie 40 po pour un spécimen intact."],
        // Soins
        ['Potion de soin rafraîchissante', 1, '1', 'Consommables', [], "Rend 1d6+2 PV. Boire prend l'action du tour."],
        ['Grande potion de soin', 2, '1', 'Consommables', [], "Rend 2d6+2 PV."],
        ['Potion de soin suprême', 4, '1', 'Consommables', [], "Rend tous les PV."],
        ['Potion de mana', 1, '1', 'Consommables', [], "Rend 1d4 PM (ou ressource de classe)."],
        ['Grande potion de mana', 2, '1', 'Consommables', [], "Rend 2d4 PM."],
        ['Bandage en étoffe sauvage', 1, '1d2', 'Consommables', [], "Hors combat : rend 1d4 PV. Une fois par blessé et par repos."],
        ['Baume de la Ligue', 2, '1', 'Consommables', [], "Préparé par les explorateurs. Soigne poison, saignement ou brûlure."],
        ['Herbes de veille', 1, '1d2', 'Consommables', [], "À mâcher. Pas de malus de fatigue pour une nuit sans sommeil."],
        // Élixirs et potions d'effet
        ['Élixir de puissance', 2, '1', 'Consommables', [], "+10 en Physique pour un combat."],
        ['Élixir de clarté', 2, '1', 'Consommables', [], "+10 en Mental pour un combat."],
        ['Élixir d\'éloquence', 2, '1', 'Consommables', [], "+10 en Social pour une scène."],
        ['Potion de résistance au feu', 2, '1', 'Consommables', ['rivage', 'zaralek'], "Divise par deux les dégâts de feu pendant un combat."],
        ['Potion de résistance au givre', 2, '1', 'Consommables', ['azur', 'neige'], "Divise par deux les dégâts de givre pendant un combat."],
        ['Potion de souffle aérien', 2, '1', 'Consommables', ['ohnahra'], "Chute ralentie pendant une minute. Parfait du haut des falaises."],
        ['Potion d\'ombre', 3, '1', 'Consommables', [], "Invisible pendant 3 rounds ou une scène courte. Attaquer brise l'effet."],
        ['Potion de vitesse', 3, '1', 'Consommables', [], "Une action en plus au prochain tour."],
        ['Fiole de sang de dragon', 4, '1', 'Consommables', [], "Rend 2d6 PV et donne +10 à tous les tests pendant un combat. Offerte, jamais vendue."],
        // Nourriture
        ['Ration de voyage', 1, '1d4', 'Nourriture', [], "Pain dur, viande séchée. Un repas."],
        ['Brochette de proto-drake', 1, '1d2', 'Nourriture', ['rivage'], "Repas chaud : +2 PV au prochain repos."],
        ['Ragoût tuskarr', 1, '1d2', 'Nourriture', ['azur', 'côte'], "Poisson et racines. Repas chaud : protège du froid une journée."],
        ['Galette de Maruuk', 1, '1d3', 'Nourriture', ['ohnahra'], "Galette centaure au lait de jument. Les Maruuk l'offrent aux invités."],
        ['Pâtisserie de Valdrakken', 1, '1d2', 'Nourriture', ['valdrakken'], "Douceur dorée. +5 en Social lors du prochain échange avec un dragon (ils adorent ça)."],
        ['Festin de mammouth rôti', 2, '1', 'Nourriture', ['azur'], "Nourrit tout le groupe : chacun récupère 1d4 PV au repos."],
        ['Miel de Thaldraszus', 2, '1', 'Nourriture', ['thaldraszus'], "Une cuillère rend 1 PM."],
        ['Champignons de Zaralek', 1, '1d4', 'Nourriture', ['zaralek', 'grotte'], "Comestibles. La plupart du temps."],
        ['Thé de la Grande Chasse', 2, '1', 'Nourriture', ['ohnahra'], "Pendant une heure, voit les esprits et les traces récentes (+10 Perception)."],
        // Objets utiles
        ['Torche', 1, '1d3', 'Équipement', [], "Une heure de lumière. Enflammée, frappe pour 1d6 de feu."],
        ['Corde de soie d\'araignée', 1, '1', 'Équipement', [], "20 mètres, très solide."],
        ['Grappin gnome', 2, '1', 'Équipement', [], "+10 aux tests d'escalade."],
        ['Huile inflammable', 1, '1d2', 'Équipement', [], "Lancée puis enflammée : 1d6 à une cible et ses voisins proches."],
        ['Grenade à éclats', 2, '1d2', 'Équipement', [], "Ingénierie gobeline. 1d6 à 1d3 ennemis proches les uns des autres."],
        ['Parchemin de téléportation : Valdrakken', 3, '1', 'Équipement', [], "Ramène une personne à Valdrakken. Usage unique."],
        ['Boussole de la Ligue', 2, '1', 'Équipement', [], "Pointe vers le dernier lieu que l'on a marqué. Pratique en grotte."],
        ['Kit d\'outils de crochetage', 1, '1', 'Équipement', [], "+10 pour crocheter une serrure."],
        ['Pierre à aiguiser', 1, '1d2', 'Équipement', [], "Avant un combat : +1 dégât à la première attaque réussie."],
        ['Sifflet de dragon', 3, '1', 'Équipement', [], "Appelle un drake ami (si on en a un). Une fois par jour."],
        // Armes et armures de base
        ['Épée en sérévite', 1, '1', 'Armes', [], "Arme de base des îles. +1 aux dégâts."],
        ['Hache en sérévite', 1, '1', 'Armes', [], "+1 aux dégâts. Sert aussi à couper du bois."],
        ['Dague en sérévite', 1, '1', 'Armes', [], "+1 aux dégâts. Se cache facilement (+10 pour la dissimuler)."],
        ['Arc en tordécorce', 1, '1', 'Armes', ['ohnahra', 'azur'], "Arc de chasse. +1 aux dégâts à distance."],
        ['Bâton de saule d\'azur', 1, '1', 'Armes', ['azur'], "Bâton de lanceur de sorts. +1 aux dégâts des sorts."],
        ['Masse en draconium', 2, '1', 'Armes', [], "+2 aux dégâts."],
        ['Lance nokhud', 2, '1', 'Armes', ['ohnahra'], "+1 aux dégâts, +2 de plus à la charge (premier round)."],
        ['Fusil gobelin bricolé', 2, '1', 'Armes', [], "+2 aux dégâts à distance. Sur un 96-00, il s'enraye pour le combat."],
        ['Lame en khaz\'gorite', 3, '1', 'Armes', [], "+2 aux dégâts et +5 au toucher."],
        ['Bâton de la tempête captive', 4, '1', 'Armes', ['ohnahra'], "Butin d'Erkhart. +2 aux dégâts des sorts. Une fois par combat, éclair sur 2 cibles (1d6 chacune)."],
        ['Hache de Sargha', 4, '1', 'Armes', ['rivage'], "Butin de Sargha. +3 aux dégâts, +2 de plus contre les créatures de givre."],
        ['Dagues jumelles de Vexmoor', 4, '1', 'Armes', ['valdrakken'], "Butin de Vexmoor. +2 aux dégâts. Attaque surprise : +1d6."],
        ['Cuirasse en écailles de proto-drake', 2, '1', 'Armures', ['rivage'], "-1 dégât reçu par coup."],
        ['Manteau de fourrure dense', 1, '1', 'Armures', ['azur', 'neige'], "Protège du froid, aucun malus en terrain gelé."],
        ['Brigandine en cuir résilient', 1, '1', 'Armures', [], "-1 dégât reçu une fois par round."],
        ['Bouclier de bois cerclé', 1, '1', 'Armures', [], "Une fois par combat, annule une attaque qui vient de toucher."],
        ['Robe tissée de vent', 2, '1', 'Armures', [], "+5 en Mental. Légère."],
        ['Harnois en khaz\'gorite', 3, '1', 'Armures', [], "-2 dégâts reçus par coup. -5 en Physique pour la discrétion."],
        // Bijoux et objets rares
        ['Anneau de sérévite', 1, '1', 'Bijoux', [], "Bijou simple. Vaut 5 po."],
        ['Amulette funéraire centaure', 2, '1', 'Bijoux', ['ohnahra', 'nuit'], "+5 en Mental. Les esprits des tertres n'attaquent pas son porteur en premier."],
        ['Collier de crocs du roi', 3, '1', 'Bijoux', ['azur'], "Butin de Kragg. +10 en Social avec les gnolls et les tuskarrs (peur pour les uns, respect pour les autres)."],
        ['Cœur de cristal purifié', 4, '1', 'Bijoux', ['azur', 'arcane'], "+1 PM max. Kalecgos peut l'enchanter."],
        ['Sablier fêlé de l\'Infini', 4, '1', 'Bijoux', ['thaldraszus', 'temps'], "Une fois par session, relancer un jet de dés (le sien ou celui d'un allié)."],
        ['Totem des quatre vents', 5, '1', 'Bijoux', ['thaldraszus'], "Butin de Kurog. Une fois par combat, choisir un élément : feu (1d6 à tous les ennemis), givre (un ennemi perd son tour), terre (-2 dégâts reçus 2 rounds) ou foudre (2d6 sur une cible)."],
        ['Écaille d\'Aspect', 5, '1', 'Bijoux', [], "Une écaille tombée d'un Aspect. Donne 1 point de destin (PD) supplémentaire, une seule fois."],
        // Or
        ['Bourse légère', 1, '2d6', 'Butin', [], "Quelques pièces.", true],
        ['Bourse de pillard', 2, '3d6', 'Butin', [], "Le butin d'un brigand.", true],
        ['Coffret de la Cabale', 3, '3d6x5', 'Butin', ['valdrakken'], "La paie des agents de la Cabale.", true],
        ['Trésor de dragon', 4, '2d6x10', 'Butin', [], "Une poignée d'un trésor de dragon. Il vaudrait mieux que le dragon ne s'en aperçoive pas.", true],
    ],
];
