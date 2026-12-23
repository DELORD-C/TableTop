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
 */

return [
    'Chaman' => [
        'levels' => [],
        'specs' => [
            'Élémentaire' => ['levels' => []],
            'Amélioration' => ['levels' => []],
            'Restauration' => ['levels' => []],
        ],
    ],
    'Chasseur' => [
        'levels' => [],
        'specs' => [
            'Maîtrise des bêtes' => ['levels' => []],
            'Précision' => ['levels' => []],
            'Survie' => ['levels' => []],
        ],
    ],
    'Chasseur de démons' => [
        'levels' => [],
        'specs' => [
            'Dévastation' => ['levels' => []],
            'Vengeance' => ['levels' => []],
            'Dévoreur' => ['levels' => []],
        ],
    ],
    'Chevalier de la mort' => [
        'levels' => [],
        'specs' => [
            'Sang' => ['levels' => []],
            'Givre' => ['levels' => []],
            'Impie' => ['levels' => []],
        ],
    ],
    'Druide' => [
        'levels' => [],
        'specs' => [
            'Équilibre' => ['levels' => []],
            'Farouche' => ['levels' => []],
            'Gardien' => ['levels' => []],
            'Restauration' => ['levels' => []],
        ],
    ],
    'Démoniste' => [
        'levels' => [],
        'specs' => [
            'Affliction' => ['levels' => []],
            'Démonologie' => ['levels' => []],
            'Destruction' => ['levels' => []],
        ],
    ],
    'Guerrier' => [
        'levels' => [],
        'specs' => [
            'Armes' => ['levels' => []],
            'Fureur' => ['levels' => []],
            'Protection' => ['levels' => []],
        ],
    ],
    'Mage' => [
        'levels' => [],
        'specs' => [
            'Arcanes' => ['levels' => []],
            'Feu' => ['levels' => []],
            'Givre' => ['levels' => []],
        ],
    ],
    'Moine' => [
        'levels' => [],
        'specs' => [
            'Maître brasseur' => ['levels' => []],
            'Tisse-brume' => ['levels' => []],
            'Marche-vent' => ['levels' => []],
        ],
    ],
    'Paladin' => [
        'levels' => [],
        'specs' => [
            'Sacré' => ['levels' => []],
            'Protection' => ['levels' => []],
            'Vindicte' => ['levels' => []],
        ],
    ],
    'Prêtre' => [
        'levels' => [],
        'specs' => [
            'Discipline' => ['levels' => []],
            'Sacré' => ['levels' => []],
            'Ombre' => ['levels' => []],
        ],
    ],
    'Voleur' => [
        'levels' => [],
        'specs' => [
            'Assassinat' => ['levels' => []],
            'Hors-la-loi' => ['levels' => []],
            'Finesse' => ['levels' => []],
        ],
    ],
    'Évocateur' => [
        'levels' => [],
        'specs' => [
            'Dévastation' => ['levels' => []],
            'Préservation' => ['levels' => []],
            'Augmentation' => ['levels' => []],
        ],
    ],
];
