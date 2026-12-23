<?php

/*
 * Règles des personnages par défaut d'une partie. Le MJ les modifie ensuite dans l'app (menu Règles), par partie :
 * ce fichier ne sert que pour une partie dont les règles n'ont jamais été touchées.
 *
 * Race, classe et spécialisation ont des stats de base ('stats' => ['PVM' => 8, 'strength' => 30]) qui s'additionnent,
 * puis, niveau par niveau (classe : 1 à 3, spécialisation : 4 et suivants, comptée à partir du niveau 4), une liste de choix.
 * Un seul choix : appliqué directement. Plusieurs : le joueur en prend un. Un choix peut contenir :
 *   'label'  => 'Voie du berserker'                  nom montré au joueur (facultatif)
 *   'stats'  => ['PVM' => 3, 'speed' => 5]           PVM / PMM / PCM (maxima), strength, intel, social, perception, speed (initiative)
 *   'grant'  => ['charge']                           capacités données (clés de abilities.php)
 *   'points' => 3                                    points à répartir entre Force, Intelligence et Social
 *   'create' => 1                                    capacités que le joueur écrit, le MJ valide
 *
 * Exemple :
 *   'Guerrier' => [
 *       'stats' => ['PVM' => 8, 'PCM' => 1, 'strength' => 30],
 *       'levels' => [
 *           1 => [['stats' => ['PVM' => 6, 'PCM' => 1], 'grant' => ['charge']]],
 *           2 => [
 *               ['label' => 'Brute', 'stats' => ['PVM' => 3], 'grant' => ['frappe-heroique']],
 *               ['label' => 'Vif', 'stats' => ['speed' => 5, 'perception' => 2]],
 *           ],
 *           3 => [['points' => 3, 'create' => 1]],
 *       ],
 *       'specs' => ['Armes' => ['levels' => [4 => [['grant' => ['frappe-mortelle']]]]]],
 *   ],
 * Une race n'a pas de niveaux : ses stats de base, ses capacités ('grant' => ['vision-nocturne']) et ses classes jouables :
 *   'Orc' => ['classes' => ['Guerrier'], 'stats' => ['PVM' => 4], 'grant' => []]
 */

return [
    'Alliance' => [
        'Humain' => ['classes' => ['Chasseur', 'Chevalier de la mort', 'Démoniste', 'Guerrier', 'Mage', 'Moine', 'Paladin', 'Prêtre', 'Voleur'], 'stats' => ['PVM' => 2], 'grant' => ['humain-esprit', 'humain-chacun-pour-soi']],
        'Nain' => ['classes' => ['Chaman', 'Chasseur', 'Chevalier de la mort', 'Démoniste', 'Guerrier', 'Mage', 'Moine', 'Paladin', 'Prêtre', 'Voleur'], 'stats' => ['PVM' => 3], 'grant' => ['nain-explorateur', 'nain-forme-de-pierre']],
        'Elfe de la nuit' => ['classes' => ['Chasseur', 'Chasseur de démons', 'Chevalier de la mort', 'Démoniste', 'Druide', 'Guerrier', 'Mage', 'Moine', 'Prêtre', 'Voleur'], 'stats' => ['PVM' => 2], 'grant' => ['elfe-nuit-rapidite', 'elfe-nuit-camouflage']],
        'Gnome' => ['classes' => ['Chasseur', 'Chevalier de la mort', 'Démoniste', 'Guerrier', 'Mage', 'Moine', 'Prêtre', 'Voleur'], 'stats' => ['PVM' => 1], 'grant' => ['gnome-esprit-vif', 'gnome-maitre-evasion']],
        'Draeneï' => ['classes' => ['Chaman', 'Chasseur', 'Chevalier de la mort', 'Démoniste', 'Guerrier', 'Mage', 'Moine', 'Paladin', 'Prêtre', 'Voleur'], 'stats' => ['PVM' => 2], 'grant' => ['draenei-presence-heroique', 'draenei-don-naaru']],
        'Worgen' => ['classes' => ['Chasseur', 'Chevalier de la mort', 'Démoniste', 'Druide', 'Guerrier', 'Mage', 'Moine', 'Prêtre', 'Voleur'], 'stats' => ['PVM' => 2], 'grant' => ['worgen-flair', 'worgen-sombre-course']],
        'Nain Sombrefer' => ['classes' => ['Chaman', 'Chasseur', 'Chevalier de la mort', 'Démoniste', 'Guerrier', 'Mage', 'Moine', 'Paladin', 'Prêtre', 'Voleur'], 'stats' => ['PVM' => 3], 'grant' => ['sombrefer-forge-du-feu', 'sombrefer-sang-de-feu']],
        'Kultirassien' => ['classes' => ['Chaman', 'Chasseur', 'Chevalier de la mort', 'Démoniste', 'Druide', 'Guerrier', 'Mage', 'Moine', 'Prêtre', 'Voleur'], 'stats' => ['PVM' => 3], 'grant' => ['kultirassien-pied-marin', 'kultirassien-direct']],
        'Draeneï sancteforge' => ['classes' => ['Chasseur', 'Chevalier de la mort', 'Démoniste', 'Guerrier', 'Mage', 'Moine', 'Paladin', 'Prêtre', 'Voleur'], 'stats' => ['PVM' => 2], 'grant' => ['sancteforge-forge-lumiere', 'sancteforge-jugement']],
        'Mécagnome' => ['classes' => ['Chasseur', 'Chevalier de la mort', 'Démoniste', 'Guerrier', 'Mage', 'Moine', 'Prêtre', 'Voleur'], 'stats' => ['PVM' => 1], 'grant' => ['mecagnome-rouage-secours', 'mecagnome-reparations']],
        'Elfe du Vide' => ['classes' => ['Chasseur', 'Chasseur de démons', 'Chevalier de la mort', 'Démoniste', 'Guerrier', 'Mage', 'Moine', 'Prêtre', 'Voleur'], 'stats' => ['PVM' => 1], 'grant' => ['elfe-vide-murmures', 'elfe-vide-faille']],
    ],
    'Horde' => [
        'Orc' => ['classes' => ['Chaman', 'Chasseur', 'Chevalier de la mort', 'Démoniste', 'Guerrier', 'Mage', 'Moine', 'Prêtre', 'Voleur'], 'stats' => ['PVM' => 3], 'grant' => ['orc-robustesse', 'orc-fureur-sanguinaire']],
        'Mort-vivant' => ['classes' => ['Chasseur', 'Chevalier de la mort', 'Démoniste', 'Guerrier', 'Mage', 'Moine', 'Prêtre', 'Voleur'], 'stats' => ['PVM' => 2], 'grant' => ['mort-vivant-corps-sans-vie', 'mort-vivant-volonte']],
        'Tauren' => ['classes' => ['Chaman', 'Chasseur', 'Chevalier de la mort', 'Démoniste', 'Druide', 'Guerrier', 'Mage', 'Moine', 'Paladin', 'Prêtre', 'Voleur'], 'stats' => ['PVM' => 3], 'grant' => ['tauren-endurance', 'tauren-choc-martial']],
        'Troll' => ['classes' => ['Chaman', 'Chasseur', 'Chevalier de la mort', 'Démoniste', 'Druide', 'Guerrier', 'Mage', 'Moine', 'Prêtre', 'Voleur'], 'stats' => ['PVM' => 2], 'grant' => ['troll-regeneration', 'troll-berserker']],
        'Elfe de sang' => ['classes' => ['Chasseur', 'Chasseur de démons', 'Chevalier de la mort', 'Démoniste', 'Guerrier', 'Mage', 'Moine', 'Paladin', 'Prêtre', 'Voleur'], 'stats' => ['PVM' => 1], 'grant' => ['elfe-sang-affinite', 'elfe-sang-torrent']],
        'Gobelin' => ['classes' => ['Chaman', 'Chasseur', 'Chevalier de la mort', 'Démoniste', 'Guerrier', 'Mage', 'Moine', 'Prêtre', 'Voleur'], 'stats' => ['PVM' => 1], 'grant' => ['gobelin-meilleurs-prix', 'gobelin-barrage-fusees']],
        'Tauren de Haut-Roc' => ['classes' => ['Chaman', 'Chasseur', 'Chevalier de la mort', 'Démoniste', 'Druide', 'Guerrier', 'Mage', 'Moine', 'Prêtre', 'Voleur'], 'stats' => ['PVM' => 3], 'grant' => ['haut-roc-tenacite', 'haut-roc-charge']],
        'Orc mag\'har' => ['classes' => ['Chaman', 'Chasseur', 'Chevalier de la mort', 'Démoniste', 'Guerrier', 'Mage', 'Moine', 'Prêtre', 'Voleur'], 'stats' => ['PVM' => 3], 'grant' => ['maghar-sang-sauvage', 'maghar-appel-ancestral']],
        'Sacrenuit' => ['classes' => ['Chasseur', 'Chevalier de la mort', 'Démoniste', 'Guerrier', 'Mage', 'Moine', 'Prêtre', 'Voleur'], 'stats' => ['PVM' => 1], 'grant' => ['sacrenuit-affinite', 'sacrenuit-pulsation']],
        'Vulpérin' => ['classes' => ['Chaman', 'Chasseur', 'Chevalier de la mort', 'Démoniste', 'Guerrier', 'Mage', 'Moine', 'Prêtre', 'Voleur'], 'stats' => ['PVM' => 1], 'grant' => ['vulperin-flair', 'vulperin-sac-malices']],
        'Troll zandalari' => ['classes' => ['Chaman', 'Chasseur', 'Chevalier de la mort', 'Démoniste', 'Druide', 'Guerrier', 'Mage', 'Moine', 'Paladin', 'Prêtre', 'Voleur'], 'stats' => ['PVM' => 3], 'grant' => ['zandalari-pique', 'zandalari-regeneration']],
    ],
    'Neutre' => [
        'Pandaren' => ['classes' => ['Chaman', 'Chasseur', 'Chevalier de la mort', 'Démoniste', 'Guerrier', 'Mage', 'Moine', 'Prêtre', 'Voleur'], 'stats' => ['PVM' => 2], 'grant' => ['pandaren-gourmet', 'pandaren-paume-vibratoire']],
        'Dracthyr' => ['classes' => ['Chasseur', 'Démoniste', 'Évocateur', 'Guerrier', 'Mage', 'Prêtre', 'Voleur'], 'stats' => ['PVM' => 2], 'grant' => ['dracthyr-envol', 'dracthyr-balayage']],
        'Terrestre' => ['classes' => ['Chaman', 'Chasseur', 'Démoniste', 'Guerrier', 'Mage', 'Moine', 'Paladin', 'Prêtre', 'Voleur'], 'stats' => ['PVM' => 3], 'grant' => ['terrestre-mineraux', 'terrestre-afflux']],
        'Haranir' => ['classes' => ['Chaman', 'Chasseur', 'Démoniste', 'Druide', 'Guerrier', 'Mage', 'Moine', 'Prêtre', 'Voleur'], 'stats' => ['PVM' => 2], 'grant' => ['haranir-racines', 'haranir-etreinte']],
    ],
];
