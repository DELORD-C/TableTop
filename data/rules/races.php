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
