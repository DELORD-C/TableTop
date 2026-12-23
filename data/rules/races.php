<?php

/*
 * Règles des personnages (lues par App\DataClass\Rules, vérifiées par tests/Service/RulesTest.php).
 *
 * Race, classe et spécialisation donnent chacune des récompenses niveau par niveau, dans 'levels' :
 *   niveau => [
 *     'stats'  => ['PVM' => 3, 'speed' => 5],         gains automatiques
 *     'grant'  => ['charge'],                         capacités données (clés de abilities.php)
 *     'choose' => ['frappe', 'cri', ['PVM' => 3]],    un choix parmi 2 à 4 : une capacité ou des stats
 *     'points' => 3,                                  points à répartir entre Force, Intelligence et Social
 *     'create' => 1,                                  capacités que le joueur écrit, le MJ valide
 *   ]
 * Stats : PVM (PV max), PMM (PM max), PCM (PC max), strength (Force), intel (Intelligence), social, perception, speed (Initiative).
 * Le niveau 1 est la création. Tout s'ajoute à la base commune d'un nouveau perso (PlayerClass : 10 PV, 1 PC, 0 PM, 10 partout).
 * Les spécialisations commencent au niveau 4 : leurs niveaux vont de 4 à ...
 *
 * Exemple :
 *   'Guerrier' => [
 *       'levels' => [
 *           1 => ['stats' => ['PVM' => 6, 'PCM' => 1, 'strength' => 5], 'grant' => ['charge']],
 *           2 => ['choose' => ['frappe-heroique', 'cri-de-guerre', ['PVM' => 3], ['speed' => 5]]],
 *           3 => ['points' => 3, 'stats' => ['perception' => 2]],
 *       ],
 *       'specs' => [
 *           'Armes' => ['levels' => [4 => ['grant' => ['frappe-mortelle'], 'create' => 1]]],
 *       ],
 *   ],
 * Les races ont en plus la liste des classes jouables : 'Orc' => ['classes' => ['Guerrier'], 'levels' => [...]]
 */

return [
    'Alliance' => [
        'Humain' => ['classes' => ['Chasseur', 'Chevalier de la mort', 'Démoniste', 'Guerrier', 'Mage', 'Moine', 'Paladin', 'Prêtre', 'Voleur'], 'levels' => []],
        'Nain' => ['classes' => ['Chaman', 'Chasseur', 'Chevalier de la mort', 'Démoniste', 'Guerrier', 'Mage', 'Moine', 'Paladin', 'Prêtre', 'Voleur'], 'levels' => []],
        'Elfe de la nuit' => ['classes' => ['Chasseur', 'Chasseur de démons', 'Chevalier de la mort', 'Démoniste', 'Druide', 'Guerrier', 'Mage', 'Moine', 'Prêtre', 'Voleur'], 'levels' => []],
        'Gnome' => ['classes' => ['Chasseur', 'Chevalier de la mort', 'Démoniste', 'Guerrier', 'Mage', 'Moine', 'Prêtre', 'Voleur'], 'levels' => []],
        'Draeneï' => ['classes' => ['Chaman', 'Chasseur', 'Chevalier de la mort', 'Démoniste', 'Guerrier', 'Mage', 'Moine', 'Paladin', 'Prêtre', 'Voleur'], 'levels' => []],
        'Worgen' => ['classes' => ['Chasseur', 'Chevalier de la mort', 'Démoniste', 'Druide', 'Guerrier', 'Mage', 'Moine', 'Prêtre', 'Voleur'], 'levels' => []],
        'Nain Sombrefer' => ['classes' => ['Chaman', 'Chasseur', 'Chevalier de la mort', 'Démoniste', 'Guerrier', 'Mage', 'Moine', 'Paladin', 'Prêtre', 'Voleur'], 'levels' => []],
        'Kultirassien' => ['classes' => ['Chaman', 'Chasseur', 'Chevalier de la mort', 'Démoniste', 'Druide', 'Guerrier', 'Mage', 'Moine', 'Prêtre', 'Voleur'], 'levels' => []],
        'Draeneï sancteforge' => ['classes' => ['Chasseur', 'Chevalier de la mort', 'Démoniste', 'Guerrier', 'Mage', 'Moine', 'Paladin', 'Prêtre', 'Voleur'], 'levels' => []],
        'Mécagnome' => ['classes' => ['Chasseur', 'Chevalier de la mort', 'Démoniste', 'Guerrier', 'Mage', 'Moine', 'Prêtre', 'Voleur'], 'levels' => []],
        'Elfe du Vide' => ['classes' => ['Chasseur', 'Chasseur de démons', 'Chevalier de la mort', 'Démoniste', 'Guerrier', 'Mage', 'Moine', 'Prêtre', 'Voleur'], 'levels' => []],
    ],
    'Horde' => [
        'Orc' => ['classes' => ['Chaman', 'Chasseur', 'Chevalier de la mort', 'Démoniste', 'Guerrier', 'Mage', 'Moine', 'Prêtre', 'Voleur'], 'levels' => []],
        'Mort-vivant' => ['classes' => ['Chasseur', 'Chevalier de la mort', 'Démoniste', 'Guerrier', 'Mage', 'Moine', 'Prêtre', 'Voleur'], 'levels' => []],
        'Tauren' => ['classes' => ['Chaman', 'Chasseur', 'Chevalier de la mort', 'Démoniste', 'Druide', 'Guerrier', 'Mage', 'Moine', 'Paladin', 'Prêtre', 'Voleur'], 'levels' => []],
        'Troll' => ['classes' => ['Chaman', 'Chasseur', 'Chevalier de la mort', 'Démoniste', 'Druide', 'Guerrier', 'Mage', 'Moine', 'Prêtre', 'Voleur'], 'levels' => []],
        'Elfe de sang' => ['classes' => ['Chasseur', 'Chasseur de démons', 'Chevalier de la mort', 'Démoniste', 'Guerrier', 'Mage', 'Moine', 'Paladin', 'Prêtre', 'Voleur'], 'levels' => []],
        'Gobelin' => ['classes' => ['Chaman', 'Chasseur', 'Chevalier de la mort', 'Démoniste', 'Guerrier', 'Mage', 'Moine', 'Prêtre', 'Voleur'], 'levels' => []],
        'Tauren de Haut-Roc' => ['classes' => ['Chaman', 'Chasseur', 'Chevalier de la mort', 'Démoniste', 'Druide', 'Guerrier', 'Mage', 'Moine', 'Prêtre', 'Voleur'], 'levels' => []],
        'Orc mag\'har' => ['classes' => ['Chaman', 'Chasseur', 'Chevalier de la mort', 'Démoniste', 'Guerrier', 'Mage', 'Moine', 'Prêtre', 'Voleur'], 'levels' => []],
        'Sacrenuit' => ['classes' => ['Chasseur', 'Chevalier de la mort', 'Démoniste', 'Guerrier', 'Mage', 'Moine', 'Prêtre', 'Voleur'], 'levels' => []],
        'Vulpérin' => ['classes' => ['Chaman', 'Chasseur', 'Chevalier de la mort', 'Démoniste', 'Guerrier', 'Mage', 'Moine', 'Prêtre', 'Voleur'], 'levels' => []],
        'Troll zandalari' => ['classes' => ['Chaman', 'Chasseur', 'Chevalier de la mort', 'Démoniste', 'Druide', 'Guerrier', 'Mage', 'Moine', 'Paladin', 'Prêtre', 'Voleur'], 'levels' => []],
    ],
    'Neutre' => [
        'Pandaren' => ['classes' => ['Chaman', 'Chasseur', 'Chevalier de la mort', 'Démoniste', 'Guerrier', 'Mage', 'Moine', 'Prêtre', 'Voleur'], 'levels' => []],
        'Dracthyr' => ['classes' => ['Chasseur', 'Démoniste', 'Évocateur', 'Guerrier', 'Mage', 'Prêtre', 'Voleur'], 'levels' => []],
        'Terrestre' => ['classes' => ['Chaman', 'Chasseur', 'Démoniste', 'Guerrier', 'Mage', 'Moine', 'Paladin', 'Prêtre', 'Voleur'], 'levels' => []],
        'Haranir' => ['classes' => ['Chaman', 'Chasseur', 'Démoniste', 'Druide', 'Guerrier', 'Mage', 'Moine', 'Prêtre', 'Voleur'], 'levels' => []],
    ],
];
