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
    'Horde' => [
        'Orc' => [
            'grant' => ['orc-robustesse', 'orc-fureur-sanguinaire'],
            'stats' => ['PVM' => 3, 'speed' => 5, 'perception' => 5, 'social' => 5],
            'classes' => ['Chaman', 'Chasseur', 'Chevalier de la mort', 'Démoniste', 'Guerrier', 'Mage', 'Moine', 'Prêtre', 'Voleur'],
        ],
        'Troll' => [
            'grant' => ['troll-regeneration', 'troll-berserker'],
            'stats' => ['PVM' => 2, 'speed' => 15, 'perception' => 5, 'social' => 5],
            'classes' => [
                'Chaman',
                'Chasseur',
                'Chevalier de la mort',
                'Démoniste',
                'Druide',
                'Guerrier',
                'Mage',
                'Moine',
                'Prêtre',
                'Voleur',
            ],
        ],
        'Tauren' => [
            'grant' => ['tauren-endurance', 'tauren-choc-martial'],
            'stats' => ['PVM' => 3, 'perception' => 5, 'social' => 10],
            'classes' => [
                'Chaman',
                'Chasseur',
                'Chevalier de la mort',
                'Démoniste',
                'Druide',
                'Guerrier',
                'Mage',
                'Moine',
                'Paladin',
                'Prêtre',
                'Voleur',
            ],
        ],
        'Gobelin' => [
            'grant' => ['gobelin-meilleurs-prix', 'gobelin-barrage-fusees'],
            'stats' => ['PVM' => 1, 'speed' => 10, 'perception' => 5, 'social' => 20],
            'classes' => ['Chaman', 'Chasseur', 'Chevalier de la mort', 'Démoniste', 'Guerrier', 'Mage', 'Moine', 'Prêtre', 'Voleur'],
        ],
        'Sacrenuit' => [
            'grant' => ['sacrenuit-affinite', 'sacrenuit-pulsation'],
            'stats' => ['PVM' => 1, 'speed' => 5, 'perception' => 15, 'social' => 15],
            'classes' => ['Chasseur', 'Chevalier de la mort', 'Démoniste', 'Guerrier', 'Mage', 'Moine', 'Prêtre', 'Voleur'],
        ],
        'Vulpérin' => [
            'grant' => ['vulperin-flair', 'vulperin-sac-malices'],
            'stats' => ['PVM' => 1, 'speed' => 10, 'perception' => 15, 'social' => 15],
            'classes' => ['Chaman', 'Chasseur', 'Chevalier de la mort', 'Démoniste', 'Guerrier', 'Mage', 'Moine', 'Prêtre', 'Voleur'],
        ],
        'Mort-vivant' => [
            'grant' => ['mort-vivant-corps-sans-vie', 'mort-vivant-volonte'],
            'stats' => ['PVM' => 2, 'speed' => 5, 'perception' => 10],
            'classes' => ['Chasseur', 'Chevalier de la mort', 'Démoniste', 'Guerrier', 'Mage', 'Moine', 'Prêtre', 'Voleur'],
        ],
        'Orc mag\'har' => [
            'grant' => ['maghar-sang-sauvage', 'maghar-appel-ancestral'],
            'stats' => ['PVM' => 3, 'speed' => 5, 'perception' => 10, 'social' => 5],
            'classes' => ['Chaman', 'Chasseur', 'Chevalier de la mort', 'Démoniste', 'Guerrier', 'Mage', 'Moine', 'Prêtre', 'Voleur'],
        ],
        'Elfe de sang' => [
            'grant' => ['elfe-sang-affinite', 'elfe-sang-torrent'],
            'stats' => ['PVM' => 1, 'speed' => 10, 'perception' => 10, 'social' => 15],
            'classes' => [
                'Chasseur',
                'Chasseur de démons',
                'Chevalier de la mort',
                'Démoniste',
                'Guerrier',
                'Mage',
                'Moine',
                'Paladin',
                'Prêtre',
                'Voleur',
            ],
        ],
        'Troll zandalari' => [
            'grant' => ['zandalari-pique', 'zandalari-regeneration'],
            'stats' => ['PVM' => 3, 'speed' => 5, 'perception' => 5, 'social' => 10],
            'classes' => [
                'Chaman',
                'Chasseur',
                'Chevalier de la mort',
                'Démoniste',
                'Druide',
                'Guerrier',
                'Mage',
                'Moine',
                'Paladin',
                'Prêtre',
                'Voleur',
            ],
        ],
        'Tauren de Haut-Roc' => [
            'grant' => ['haut-roc-tenacite', 'haut-roc-charge'],
            'stats' => ['PVM' => 3, 'perception' => 10, 'social' => 10],
            'classes' => [
                'Chaman',
                'Chasseur',
                'Chevalier de la mort',
                'Démoniste',
                'Druide',
                'Guerrier',
                'Mage',
                'Moine',
                'Prêtre',
                'Voleur',
            ],
        ],
    ],
    'Neutre' => [
        'Haranir' => [
            'grant' => ['haranir-racines', 'haranir-etreinte'],
            'stats' => ['PVM' => 2, 'speed' => 5, 'perception' => 15, 'social' => 5],
            'classes' => ['Chaman', 'Chasseur', 'Démoniste', 'Druide', 'Guerrier', 'Mage', 'Moine', 'Prêtre', 'Voleur'],
        ],
        'Dracthyr' => [
            'grant' => ['dracthyr-envol', 'dracthyr-balayage'],
            'stats' => ['PVM' => 2, 'speed' => 10, 'perception' => 10, 'social' => 5],
            'classes' => ['Chasseur', 'Démoniste', 'Évocateur', 'Guerrier', 'Mage', 'Prêtre', 'Voleur'],
        ],
        'Pandaren' => [
            'grant' => ['pandaren-gourmet', 'pandaren-paume-vibratoire'],
            'stats' => ['PVM' => 2, 'speed' => 5, 'perception' => 5, 'social' => 15],
            'classes' => ['Chaman', 'Chasseur', 'Chevalier de la mort', 'Démoniste', 'Guerrier', 'Mage', 'Moine', 'Prêtre', 'Voleur'],
        ],
        'Terrestre' => [
            'grant' => ['terrestre-mineraux', 'terrestre-afflux'],
            'stats' => ['PVM' => 3],
            'classes' => ['Chaman', 'Chasseur', 'Démoniste', 'Guerrier', 'Mage', 'Moine', 'Paladin', 'Prêtre', 'Voleur'],
        ],
    ],
    'Alliance' => [
        'Nain' => [
            'grant' => ['nain-explorateur', 'nain-forme-de-pierre'],
            'stats' => ['PVM' => 3, 'perception' => 10, 'social' => 10],
            'classes' => [
                'Chaman',
                'Chasseur',
                'Chevalier de la mort',
                'Démoniste',
                'Guerrier',
                'Mage',
                'Moine',
                'Paladin',
                'Prêtre',
                'Voleur',
            ],
        ],
        'Gnome' => [
            'grant' => ['gnome-esprit-vif', 'gnome-maitre-evasion'],
            'stats' => ['PVM' => 1, 'speed' => 10, 'perception' => 5, 'social' => 10],
            'classes' => ['Chasseur', 'Chevalier de la mort', 'Démoniste', 'Guerrier', 'Mage', 'Moine', 'Prêtre', 'Voleur'],
        ],
        'Humain' => [
            'grant' => ['humain-esprit', 'humain-chacun-pour-soi'],
            'stats' => ['PVM' => 2, 'speed' => 5, 'perception' => 5, 'social' => 20],
            'classes' => ['Chasseur', 'Chevalier de la mort', 'Démoniste', 'Guerrier', 'Mage', 'Moine', 'Paladin', 'Prêtre', 'Voleur'],
        ],
        'Worgen' => [
            'grant' => ['worgen-flair', 'worgen-sombre-course'],
            'stats' => ['PVM' => 2, 'speed' => 10, 'perception' => 15, 'social' => 5],
            'classes' => ['Chasseur', 'Chevalier de la mort', 'Démoniste', 'Druide', 'Guerrier', 'Mage', 'Moine', 'Prêtre', 'Voleur'],
        ],
        'Draeneï' => [
            'grant' => ['draenei-presence-heroique', 'draenei-don-naaru'],
            'stats' => ['PVM' => 2, 'perception' => 10, 'social' => 15],
            'classes' => [
                'Chaman',
                'Chasseur',
                'Chevalier de la mort',
                'Démoniste',
                'Guerrier',
                'Mage',
                'Moine',
                'Paladin',
                'Prêtre',
                'Voleur',
            ],
        ],
        'Mécagnome' => [
            'grant' => ['mecagnome-rouage-secours', 'mecagnome-reparations'],
            'stats' => ['PVM' => 1, 'speed' => 5, 'perception' => 10],
            'classes' => ['Chasseur', 'Chevalier de la mort', 'Démoniste', 'Guerrier', 'Mage', 'Moine', 'Prêtre', 'Voleur'],
        ],
        'Elfe du Vide' => [
            'grant' => ['elfe-vide-murmures', 'elfe-vide-faille'],
            'stats' => ['PVM' => 1, 'speed' => 10, 'perception' => 10, 'social' => 10],
            'classes' => [
                'Chasseur',
                'Chasseur de démons',
                'Chevalier de la mort',
                'Démoniste',
                'Guerrier',
                'Mage',
                'Moine',
                'Prêtre',
                'Voleur',
            ],
        ],
        'Kultirassien' => [
            'grant' => ['kultirassien-pied-marin', 'kultirassien-direct'],
            'stats' => ['PVM' => 3, 'perception' => 5, 'social' => 15],
            'classes' => [
                'Chaman',
                'Chasseur',
                'Chevalier de la mort',
                'Démoniste',
                'Druide',
                'Guerrier',
                'Mage',
                'Moine',
                'Prêtre',
                'Voleur',
            ],
        ],
        'Nain Sombrefer' => [
            'grant' => ['sombrefer-forge-du-feu', 'sombrefer-sang-de-feu'],
            'stats' => ['PVM' => 3, 'perception' => 5, 'social' => 5],
            'classes' => [
                'Chaman',
                'Chasseur',
                'Chevalier de la mort',
                'Démoniste',
                'Guerrier',
                'Mage',
                'Moine',
                'Paladin',
                'Prêtre',
                'Voleur',
            ],
        ],
        'Elfe de la nuit' => [
            'grant' => ['elfe-nuit-rapidite', 'elfe-nuit-camouflage'],
            'stats' => ['PVM' => 2, 'speed' => 15, 'perception' => 10, 'social' => 10],
            'classes' => [
                'Chasseur',
                'Chasseur de démons',
                'Chevalier de la mort',
                'Démoniste',
                'Druide',
                'Guerrier',
                'Mage',
                'Moine',
                'Prêtre',
                'Voleur',
            ],
        ],
        'Draeneï sancteforge' => [
            'grant' => ['sancteforge-forge-lumiere', 'sancteforge-jugement'],
            'stats' => ['PVM' => 2, 'perception' => 5, 'social' => 10],
            'classes' => ['Chasseur', 'Chevalier de la mort', 'Démoniste', 'Guerrier', 'Mage', 'Moine', 'Paladin', 'Prêtre', 'Voleur'],
        ],
    ],
];
