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
        'Humain' => ['classes' => ['Chasseur', 'Chevalier de la mort', 'Démoniste', 'Guerrier', 'Mage', 'Moine', 'Paladin', 'Prêtre', 'Voleur']],
        'Nain' => ['classes' => ['Chaman', 'Chasseur', 'Chevalier de la mort', 'Démoniste', 'Guerrier', 'Mage', 'Moine', 'Paladin', 'Prêtre', 'Voleur']],
        'Elfe de la nuit' => ['classes' => ['Chasseur', 'Chasseur de démons', 'Chevalier de la mort', 'Démoniste', 'Druide', 'Guerrier', 'Mage', 'Moine', 'Prêtre', 'Voleur']],
        'Gnome' => ['classes' => ['Chasseur', 'Chevalier de la mort', 'Démoniste', 'Guerrier', 'Mage', 'Moine', 'Prêtre', 'Voleur']],
        'Draeneï' => ['classes' => ['Chaman', 'Chasseur', 'Chevalier de la mort', 'Démoniste', 'Guerrier', 'Mage', 'Moine', 'Paladin', 'Prêtre', 'Voleur']],
        'Worgen' => ['classes' => ['Chasseur', 'Chevalier de la mort', 'Démoniste', 'Druide', 'Guerrier', 'Mage', 'Moine', 'Prêtre', 'Voleur']],
        'Nain Sombrefer' => ['classes' => ['Chaman', 'Chasseur', 'Chevalier de la mort', 'Démoniste', 'Guerrier', 'Mage', 'Moine', 'Paladin', 'Prêtre', 'Voleur']],
        'Kultirassien' => ['classes' => ['Chaman', 'Chasseur', 'Chevalier de la mort', 'Démoniste', 'Druide', 'Guerrier', 'Mage', 'Moine', 'Prêtre', 'Voleur']],
        'Draeneï sancteforge' => ['classes' => ['Chasseur', 'Chevalier de la mort', 'Démoniste', 'Guerrier', 'Mage', 'Moine', 'Paladin', 'Prêtre', 'Voleur']],
        'Mécagnome' => ['classes' => ['Chasseur', 'Chevalier de la mort', 'Démoniste', 'Guerrier', 'Mage', 'Moine', 'Prêtre', 'Voleur']],
        'Elfe du Vide' => ['classes' => ['Chasseur', 'Chasseur de démons', 'Chevalier de la mort', 'Démoniste', 'Guerrier', 'Mage', 'Moine', 'Prêtre', 'Voleur']],
    ],
    'Horde' => [
        'Orc' => ['classes' => ['Chaman', 'Chasseur', 'Chevalier de la mort', 'Démoniste', 'Guerrier', 'Mage', 'Moine', 'Prêtre', 'Voleur']],
        'Mort-vivant' => ['classes' => ['Chasseur', 'Chevalier de la mort', 'Démoniste', 'Guerrier', 'Mage', 'Moine', 'Prêtre', 'Voleur']],
        'Tauren' => ['classes' => ['Chaman', 'Chasseur', 'Chevalier de la mort', 'Démoniste', 'Druide', 'Guerrier', 'Mage', 'Moine', 'Paladin', 'Prêtre', 'Voleur']],
        'Troll' => ['classes' => ['Chaman', 'Chasseur', 'Chevalier de la mort', 'Démoniste', 'Druide', 'Guerrier', 'Mage', 'Moine', 'Prêtre', 'Voleur']],
        'Elfe de sang' => ['classes' => ['Chasseur', 'Chasseur de démons', 'Chevalier de la mort', 'Démoniste', 'Guerrier', 'Mage', 'Moine', 'Paladin', 'Prêtre', 'Voleur']],
        'Gobelin' => ['classes' => ['Chaman', 'Chasseur', 'Chevalier de la mort', 'Démoniste', 'Guerrier', 'Mage', 'Moine', 'Prêtre', 'Voleur']],
        'Tauren de Haut-Roc' => ['classes' => ['Chaman', 'Chasseur', 'Chevalier de la mort', 'Démoniste', 'Druide', 'Guerrier', 'Mage', 'Moine', 'Prêtre', 'Voleur']],
        'Orc mag\'har' => ['classes' => ['Chaman', 'Chasseur', 'Chevalier de la mort', 'Démoniste', 'Guerrier', 'Mage', 'Moine', 'Prêtre', 'Voleur']],
        'Sacrenuit' => ['classes' => ['Chasseur', 'Chevalier de la mort', 'Démoniste', 'Guerrier', 'Mage', 'Moine', 'Prêtre', 'Voleur']],
        'Vulpérin' => ['classes' => ['Chaman', 'Chasseur', 'Chevalier de la mort', 'Démoniste', 'Guerrier', 'Mage', 'Moine', 'Prêtre', 'Voleur']],
        'Troll zandalari' => ['classes' => ['Chaman', 'Chasseur', 'Chevalier de la mort', 'Démoniste', 'Druide', 'Guerrier', 'Mage', 'Moine', 'Paladin', 'Prêtre', 'Voleur']],
    ],
    'Neutre' => [
        'Pandaren' => ['classes' => ['Chaman', 'Chasseur', 'Chevalier de la mort', 'Démoniste', 'Guerrier', 'Mage', 'Moine', 'Prêtre', 'Voleur']],
        'Dracthyr' => ['classes' => ['Chasseur', 'Démoniste', 'Évocateur', 'Guerrier', 'Mage', 'Prêtre', 'Voleur']],
        'Terrestre' => ['classes' => ['Chaman', 'Chasseur', 'Démoniste', 'Guerrier', 'Mage', 'Moine', 'Paladin', 'Prêtre', 'Voleur']],
        'Haranir' => ['classes' => ['Chaman', 'Chasseur', 'Démoniste', 'Druide', 'Guerrier', 'Mage', 'Moine', 'Prêtre', 'Voleur']],
    ],
];
