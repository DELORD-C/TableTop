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
