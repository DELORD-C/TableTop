<?php

/*
 * Catalogue des capacités, citées par leur clé dans races.php et classes.php ('grant' et 'choose').
 * clé => [type ('active' ou 'passive'), titre, description, effets]
 * effets (actives seulement) : PV / PM / PC (coût), dmgDice (d6 de dégâts), dmgFixed, daily (1 fois par jour)
 * Exemple : 'charge' => ['active', 'Charge', "Fonce sur un ennemi à portée : +1d6 dégâts au premier coup. 1 PC."],
 */

return [
    // Alliance
    'humain-esprit' => ['passive', 'Esprit humain', "Débrouillard et diplomate : +5 aux jets de Social."],
    'humain-chacun-pour-soi' => ['active', 'Chacun pour soi', "Se libère aussitôt d'un étourdissement, d'une entrave, d'une peur ou d'un charme.", ['daily' => 1]],
    'nain-explorateur' => ['passive', 'Explorateur', "+10 en Perception pour fouiller des ruines, repérer un passage secret ou estimer un trésor."],
    'nain-forme-de-pierre' => ['active', 'Forme de pierre', "Purge poisons, maladies et saignements ; -2 aux dégâts subis jusqu'à son prochain tour.", ['daily' => 1]],
    'elfe-nuit-rapidite' => ['passive', 'Rapidité', "Vif et léger : +5 en Initiative et pour esquiver."],
    'elfe-nuit-camouflage' => ['active', "Camouflage dans l'ombre", "Se fond dans l'ombre : tant qu'il reste immobile, les ennemis le perdent de vue et cessent de le cibler.", ['daily' => 1]],
    'gnome-esprit-vif' => ['passive', 'Esprit vif', "+5 aux jets d'Intelligence, +10 pour tout ce qui touche à la mécanique."],
    'gnome-maitre-evasion' => ['active', "Maître de l'évasion", "Se libère d'une entrave ou d'un ralentissement et quitte le contact d'un ennemi sans attaque d'opportunité.", ['daily' => 1]],
    'draenei-presence-heroique' => ['passive', 'Présence héroïque', "Une fois par combat, donne +5 au jet d'un allié à son contact."],
    'draenei-don-naaru' => ['active', 'Don des naaru', "Soigne 1d6 PV à lui-même ou à un allié au contact.", ['daily' => 1]],
    'worgen-flair' => ['passive', 'Flair', "+10 en Perception pour pister une proie ou sentir un danger."],
    'worgen-sombre-course' => ['active', 'Sombre course', "Bondit à quatre pattes : double son déplacement pendant un tour, pour rattraper ou fuir.", ['daily' => 1]],
    'sombrefer-forge-du-feu' => ['passive', 'Né de la forge', "-2 aux dégâts de feu subis."],
    'sombrefer-sang-de-feu' => ['active', 'Sang de feu', "Purge poisons, maladies, malédictions et magie ; +5 en Force jusqu'à la fin du tour.", ['daily' => 1]],
    'kultirassien-pied-marin' => ['passive', 'Pied marin', "Ne perd jamais l'équilibre : +10 pour nager, grimper ou rester debout face à une poussée."],
    'kultirassien-direct' => ['active', 'Direct du droit', "Un coup de poing qui étourdit la cible un tour et la repousse.", ['dmgDice' => 1, 'daily' => 1]],
    'sancteforge-forge-lumiere' => ['passive', 'Forgé dans la Lumière', "+2 aux dégâts contre les démons et les morts-vivants."],
    'sancteforge-jugement' => ['active', 'Jugement de la Lumière', "Appelle la Lumière sur une zone : elle s'abat au tour suivant et frappe tous ceux qui y sont.", ['dmgDice' => 2, 'daily' => 1]],
    'mecagnome-rouage-secours' => ['passive', 'Dispositif de secours', "Une fois par jour, quand il devrait tomber à 0 PV, il reste à 1 PV."],
    'mecagnome-reparations' => ['active', "Réparations d'urgence", "Se répare sur le champ : regagne 1d6 PV.", ['daily' => 1]],
    'elfe-vide-murmures' => ['passive', 'Murmures du Vide', "+10 en Perception pour sentir la magie et les présences de l'ombre."],
    'elfe-vide-faille' => ['active', 'Faille spatiale', "Ouvre une faille et s'y téléporte aussitôt, jusqu'à portée moyenne.", ['daily' => 1]],
    // Horde
    'orc-robustesse' => ['passive', 'Robustesse', "+10 pour résister aux étourdissements et aux mises au sol."],
    'orc-fureur-sanguinaire' => ['active', 'Fureur sanguinaire', "Rage : +1d6 aux dégâts de ses attaques jusqu'à la fin du tour.", ['daily' => 1]],
    'mort-vivant-corps-sans-vie' => ['passive', 'Corps sans vie', "Ne respire pas : reste sous l'eau sans limite, +10 contre poisons et maladies."],
    'mort-vivant-volonte' => ['active', 'Volonté des Réprouvés', "Se libère aussitôt d'une peur, d'un charme ou d'un sommeil.", ['daily' => 1]],
    'tauren-endurance' => ['passive', 'Endurance', "Fils de la Terre : +5 pour encaisser la fatigue, le poison ou une charge."],
    'tauren-choc-martial' => ['active', 'Choc martial', "Frappe le sol : tous les ennemis au contact sont étourdis un tour.", ['daily' => 1]],
    'troll-regeneration' => ['passive', 'Régénération', "Regagne 1 PV à la fin de chaque combat."],
    'troll-berserker' => ['active', 'Berserker', "Furie : +5 en Initiative et une attaque de plus ce tour.", ['daily' => 1]],
    'elfe-sang-affinite' => ['passive', 'Affinité arcanique', "+10 aux jets d'Intelligence pour comprendre ou ressentir la magie."],
    'elfe-sang-torrent' => ['active', 'Torrent arcanique', "Les ennemis au contact ne peuvent plus lancer de sort pendant un tour ; regagne 2 PM ou 2 PC.", ['daily' => 1]],
    'gobelin-meilleurs-prix' => ['passive', 'Le temps, c\'est de l\'argent', "+10 en Social pour marchander, toujours le meilleur prix."],
    'gobelin-barrage-fusees' => ['active', 'Barrage de fusées', "Tire les fusées de ses gants sur une cible à distance.", ['dmgDice' => 1, 'dmgFixed' => 2, 'daily' => 1]],
    'haut-roc-tenacite' => ['passive', 'Ténacité rugueuse', "-1 aux dégâts de chaque attaque subie."],
    'haut-roc-charge' => ['active', 'Charge du taureau', "Charge un ennemi à portée et le renverse.", ['dmgDice' => 1, 'daily' => 1]],
    'maghar-sang-sauvage' => ['passive', 'Sang sauvage', "+10 contre les poisons et les maladies."],
    'maghar-appel-ancestral' => ['active', 'Appel ancestral', "Un esprit ancien l'accompagne : 1d3 donne +5 en Force, Intelligence ou Perception jusqu'à la fin du combat.", ['daily' => 1]],
    'sacrenuit-affinite' => ['passive', 'Affinité magique', "+2 aux dégâts de ses sorts."],
    'sacrenuit-pulsation' => ['active', 'Pulsation arcanique', "Libère une onde d'arcane : frappe et ralentit tous les ennemis au contact.", ['dmgDice' => 1, 'daily' => 1]],
    'vulperin-flair' => ['passive', 'Nez pour les ennuis', "+10 en Perception pour repérer pièges et embuscades."],
    'vulperin-sac-malices' => ['active', 'Sac à malices', "Lance un bricolage : 1d6 dégâts à un ennemi, ou 1d6 PV soignés à un allié.", ['daily' => 1]],
    'zandalari-pique' => ['passive', 'Piqué du ptérreurdactyle', "Le loa le porte : ne subit jamais de dégâts de chute."],
    'zandalari-regeneration' => ['active', 'Régénératiooon', "Se concentre tout son tour pour regagner 2d6 PV.", ['daily' => 1]],
    // Neutre
    'pandaren-gourmet' => ['passive', 'Fin gourmet', "Les bonus de nourriture et de boisson comptent double. Rebondit : dégâts de chute divisés par deux."],
    'pandaren-paume-vibratoire' => ['active', 'Paume vibratoire', "Endort un humanoïde au contact pendant un tour, ou jusqu'à ce qu'il soit frappé.", ['daily' => 1]],
    'dracthyr-envol' => ['passive', 'Envol', "Plane depuis une hauteur et vole sur une courte distance."],
    'dracthyr-balayage' => ['active', 'Balayage de queue', "Repousse tous les ennemis au contact et les fait tomber.", ['dmgDice' => 1, 'daily' => 1]],
    'terrestre-mineraux' => ['passive', 'Ingestion minérale', "Se nourrit de gemmes et de minerai, +10 pour estimer pierres et métaux."],
    'terrestre-afflux' => ['active', "Afflux d'azérite", "Fait jaillir l'azérite de son corps : frappe tous les ennemis au contact.", ['dmgDice' => 1, 'daily' => 1]],
    'haranir-racines' => ['passive', 'Enracinés', "Parle aux plantes et aux champignons : +10 en Perception en forêt et sous terre."],
    'haranir-etreinte' => ['active', 'Étreinte des racines', "Des racines jaillissent et entravent un ennemi à portée pendant un tour.", ['daily' => 1]],
];
