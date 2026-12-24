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
    'Mage' => [
        'grant' => ['base-mage'],
        'specs' => [
            'Feu' => [
                'grant' => ['base-feu'],
                'stats' => ['PVM' => 2, 'PMM' => 3, 'intel' => 15, 'speed' => 5],
                'levels' => [
                    4 => [
                        [
                            'grant' => ['feu-pyro', 'feu-chaleur'],
                            'stats' => ['PVM' => 2, 'PMM' => 1],
                            'label' => 'Pyromancien',
                        ],
                    ],
                    5 => [
                        [
                            'grant' => ['feu-choc'],
                            'label' => 'Voie du brasier',
                            'stats' => ['intel' => 5],
                        ],
                        [
                            'grant' => ['feu-combustion'],
                            'label' => 'Voie du phénix',
                            'stats' => ['speed' => 5],
                        ],
                    ],
                    6 => [
                        [
                            'label' => 'Signature',
                            'stats' => ['PVM' => 2, 'PMM' => 1, 'intel' => 5, 'speed' => 5],
                            'grant' => ['feu-trait'],
                        ],
                    ],
                    7 => [
                        [
                            'label' => 'Inspiration',
                            'stats' => ['PVM' => 2, 'intel' => 5],
                            'create' => 1,
                        ],
                    ],
                    8 => [
                        [
                            'label' => 'Voie de la bombe',
                            'stats' => ['intel' => 5],
                            'grant' => ['feu-bombe-vivante'],
                        ],
                        [
                            'label' => 'Voie du dragon',
                            'stats' => ['speed' => 5],
                            'grant' => ['feu-souffle-dragon'],
                        ],
                    ],
                    9 => [
                        [
                            'label' => 'Maîtrise',
                            'stats' => ['PVM' => 2, 'PMM' => 1, 'intel' => 5, 'speed' => 5, 'perception' => 5],
                            'grant' => ['feu-maitrise'],
                        ],
                    ],
                    10 => [
                        [
                            'label' => 'Furie-solaire',
                            'stats' => ['intel' => 5],
                            'grant' => ['feu-ailes-phenix'],
                        ],
                        [
                            'label' => 'Givrefeu',
                            'stats' => ['PMM' => 1],
                            'grant' => ['feu-meteore-givrefeu'],
                        ],
                    ],
                ],
            ],
            'Givre' => [
                'grant' => ['base-givre-mage'],
                'stats' => ['PVM' => 2, 'PMM' => 3, 'intel' => 15, 'speed' => 5],
                'levels' => [
                    4 => [
                        [
                            'grant' => ['givrem-orbe', 'givrem-barriere'],
                            'stats' => ['PVM' => 2, 'PMM' => 1],
                            'label' => 'Cryomancien',
                        ],
                    ],
                    5 => [
                        [
                            'grant' => ['givrem-bloc'],
                            'label' => 'Voie de la banquise',
                            'stats' => ['PVM' => 2],
                        ],
                        [
                            'grant' => ['givrem-blizzard'],
                            'label' => 'Voie du blizzard',
                            'stats' => ['intel' => 5],
                        ],
                    ],
                    6 => [
                        [
                            'label' => 'Signature',
                            'stats' => ['PVM' => 2, 'PMM' => 1, 'intel' => 5, 'speed' => 5],
                            'grant' => ['givrem-rafale'],
                        ],
                    ],
                    7 => [
                        [
                            'label' => 'Inspiration',
                            'stats' => ['PVM' => 2, 'intel' => 5],
                            'create' => 1,
                        ],
                    ],
                    8 => [
                        [
                            'label' => 'Voie de la pointe',
                            'stats' => ['intel' => 5],
                            'grant' => ['givrem-pointe'],
                        ],
                        [
                            'label' => 'Voie de l\'élémentaire',
                            'stats' => ['PVM' => 3],
                            'grant' => ['givrem-elementaire'],
                        ],
                    ],
                    9 => [
                        [
                            'label' => 'Maîtrise',
                            'stats' => ['PVM' => 2, 'PMM' => 1, 'intel' => 5, 'speed' => 5, 'perception' => 5],
                            'grant' => ['givrem-maitrise'],
                        ],
                    ],
                    10 => [
                        [
                            'label' => 'Lance-sorts',
                            'stats' => ['intel' => 5],
                            'grant' => ['givrem-veines'],
                        ],
                        [
                            'label' => 'Givrefeu',
                            'stats' => ['PMM' => 1],
                            'grant' => ['givrem-cometes'],
                        ],
                    ],
                ],
            ],
            'Arcanes' => [
                'grant' => ['base-arcanes'],
                'stats' => ['PVM' => 2, 'PMM' => 3, 'intel' => 15, 'speed' => 5],
                'levels' => [
                    4 => [
                        [
                            'grant' => ['arca-barrage', 'arca-transfert'],
                            'stats' => ['PVM' => 2, 'PMM' => 1],
                            'label' => 'Arcaniste',
                        ],
                    ],
                    5 => [
                        [
                            'grant' => ['arca-deferlante'],
                            'label' => 'Voie de la puissance',
                            'stats' => ['intel' => 5],
                        ],
                        [
                            'grant' => ['arca-evocation'],
                            'label' => 'Voie du savoir',
                            'stats' => ['PMM' => 1],
                        ],
                    ],
                    6 => [
                        [
                            'label' => 'Signature',
                            'stats' => ['PVM' => 2, 'PMM' => 1, 'intel' => 5, 'speed' => 5],
                            'grant' => ['arca-barrage-arcanes'],
                        ],
                    ],
                    7 => [
                        [
                            'label' => 'Inspiration',
                            'stats' => ['PVM' => 2, 'intel' => 5],
                            'create' => 1,
                        ],
                    ],
                    8 => [
                        [
                            'label' => 'Voie du toucher',
                            'stats' => ['intel' => 5],
                            'grant' => ['arca-toucher'],
                        ],
                        [
                            'label' => 'Voie de l\'esprit',
                            'stats' => ['speed' => 5],
                            'grant' => ['arca-presence'],
                        ],
                    ],
                    9 => [
                        [
                            'label' => 'Maîtrise',
                            'stats' => ['PVM' => 2, 'PMM' => 1, 'intel' => 5, 'speed' => 5, 'perception' => 5],
                            'grant' => ['arca-maitrise'],
                        ],
                    ],
                    10 => [
                        [
                            'label' => 'Furie-solaire',
                            'stats' => ['intel' => 5],
                            'grant' => ['arca-surpuissance'],
                        ],
                        [
                            'label' => 'Lance-sorts',
                            'stats' => ['PMM' => 1],
                            'grant' => ['arca-distorsion'],
                        ],
                    ],
                ],
            ],
        ],
        'stats' => ['PMM' => 2, 'PVM' => 6, 'speed' => 20, 'perception' => 20, 'social' => 10],
        'levels' => [
            1 => [
                [
                    'grant' => ['mage-boule-de-feu', 'mage-metamorphose', 'mage-erudit'],
                ],
            ],
            2 => [
                [
                    'stats' => ['PVM' => 1],
                    'create' => 1,
                ],
            ],
            3 => [
                [
                    'grant' => ['mage-nova'],
                    'label' => 'Voie du givre',
                    'stats' => ['PMM' => 1],
                ],
                [
                    'grant' => ['mage-contresort'],
                    'label' => 'Voie des arcanes',
                    'stats' => ['PMM' => 1],
                ],
            ],
        ],
    ],
    'Moine' => [
        'grant' => ['base-moine'],
        'specs' => [
            'Marche-vent' => [
                'grant' => ['base-marche-vent'],
                'stats' => ['PVM' => 3, 'PCM' => 3, 'strength' => 15, 'speed' => 15],
                'levels' => [
                    4 => [
                        [
                            'grant' => ['vent-serpent', 'vent-pied-leger'],
                            'stats' => ['PVM' => 3, 'PCM' => 1],
                            'label' => 'Poing du vent',
                        ],
                    ],
                    5 => [
                        [
                            'grant' => ['vent-toucher'],
                            'label' => 'Voie de la mort douce',
                            'stats' => ['strength' => 5],
                        ],
                        [
                            'grant' => ['vent-paralysie'],
                            'label' => 'Voie de la tempête',
                            'stats' => ['speed' => 5],
                        ],
                    ],
                    6 => [
                        [
                            'label' => 'Signature',
                            'stats' => ['PVM' => 3, 'PCM' => 1, 'strength' => 5, 'speed' => 10],
                            'grant' => ['vent-seigneur'],
                        ],
                    ],
                    7 => [
                        [
                            'label' => 'Inspiration',
                            'stats' => ['PVM' => 2, 'strength' => 5],
                            'create' => 1,
                        ],
                    ],
                    8 => [
                        [
                            'label' => 'Voie du dragon',
                            'stats' => ['strength' => 5],
                            'grant' => ['vent-dragon'],
                        ],
                        [
                            'label' => 'Voie du karma',
                            'stats' => ['speed' => 5],
                            'grant' => ['vent-karma'],
                        ],
                    ],
                    9 => [
                        [
                            'label' => 'Maîtrise',
                            'stats' => ['PVM' => 3, 'PCM' => 1, 'strength' => 5, 'speed' => 5, 'perception' => 5],
                            'grant' => ['vent-maitrise'],
                        ],
                    ],
                    10 => [
                        [
                            'label' => 'Pandashan',
                            'stats' => ['strength' => 5],
                            'grant' => ['vent-rafale'],
                        ],
                        [
                            'label' => 'Vecteur des Célestes',
                            'stats' => ['speed' => 5],
                            'grant' => ['vent-xuen'],
                        ],
                    ],
                ],
            ],
            'Tisse-brume' => [
                'grant' => ['base-tisse-brume'],
                'stats' => ['PVM' => 2, 'PMM' => 3, 'intel' => 15, 'speed' => 5],
                'levels' => [
                    4 => [
                        [
                            'grant' => ['brume-renouveau', 'brume-enseignement'],
                            'stats' => ['PVM' => 2, 'PMM' => 1],
                            'label' => 'Guérisseur des brumes',
                        ],
                    ],
                    5 => [
                        [
                            'grant' => ['brume-revitaliser'],
                            'label' => 'Voie de la grue',
                            'stats' => ['PMM' => 1],
                        ],
                        [
                            'grant' => ['brume-cocon'],
                            'label' => 'Voie du serpent de jade',
                            'stats' => ['social' => 5],
                        ],
                    ],
                    6 => [
                        [
                            'label' => 'Signature',
                            'stats' => ['PVM' => 2, 'PMM' => 1, 'intel' => 5, 'speed' => 5],
                            'grant' => ['brume-vivification'],
                        ],
                    ],
                    7 => [
                        [
                            'label' => 'Inspiration',
                            'stats' => ['PVM' => 2, 'intel' => 5],
                            'create' => 1,
                        ],
                    ],
                    8 => [
                        [
                            'label' => 'Voie du thé',
                            'stats' => ['intel' => 5],
                            'grant' => ['brume-the-mana'],
                        ],
                        [
                            'label' => 'Voie du chi',
                            'stats' => ['PMM' => 1],
                            'grant' => ['brume-onde-chi'],
                        ],
                    ],
                    9 => [
                        [
                            'label' => 'Maîtrise',
                            'stats' => ['PVM' => 2, 'PMM' => 1, 'intel' => 5, 'speed' => 5, 'perception' => 5],
                            'grant' => ['brume-maitrise'],
                        ],
                    ],
                    10 => [
                        [
                            'label' => 'Maître de l\'harmonie',
                            'stats' => ['intel' => 5],
                            'grant' => ['brume-harmonie'],
                        ],
                        [
                            'label' => 'Vecteur des Célestes',
                            'stats' => ['PMM' => 1],
                            'grant' => ['brume-chiji'],
                        ],
                    ],
                ],
            ],
            'Maître brasseur' => [
                'grant' => ['base-brasseur'],
                'stats' => ['PVM' => 8, 'PCM' => 2, 'strength' => 10],
                'levels' => [
                    4 => [
                        [
                            'grant' => ['brass-tonneau', 'brass-report'],
                            'stats' => ['PVM' => 4, 'PCM' => 1],
                            'label' => 'Ivrogne invincible',
                        ],
                    ],
                    5 => [
                        [
                            'grant' => ['brass-souffle'],
                            'label' => 'Voie du feu de brasserie',
                            'stats' => ['strength' => 5],
                        ],
                        [
                            'grant' => ['brass-boisson'],
                            'label' => 'Voie de la sérénité',
                            'stats' => ['PVM' => 3],
                        ],
                    ],
                    6 => [
                        [
                            'label' => 'Signature',
                            'stats' => ['PVM' => 4, 'PCM' => 1, 'strength' => 5],
                            'grant' => ['brass-celeste'],
                        ],
                    ],
                    7 => [
                        [
                            'label' => 'Inspiration',
                            'stats' => ['PVM' => 3, 'strength' => 5],
                            'create' => 1,
                        ],
                    ],
                    8 => [
                        [
                            'label' => 'Voie du tonneau',
                            'stats' => ['strength' => 5],
                            'grant' => ['brass-tonneau-explosif'],
                        ],
                        [
                            'label' => 'Voie du buffle',
                            'stats' => ['PVM' => 3],
                            'grant' => ['brass-buffle-noir'],
                        ],
                    ],
                    9 => [
                        [
                            'label' => 'Maîtrise',
                            'stats' => ['PVM' => 4, 'PCM' => 1, 'strength' => 5, 'speed' => 5, 'perception' => 5],
                            'grant' => ['brass-maitrise'],
                        ],
                    ],
                    10 => [
                        [
                            'label' => 'Pandashan',
                            'stats' => ['strength' => 5],
                            'grant' => ['brass-garde-pandashan'],
                        ],
                        [
                            'label' => 'Maître de l\'harmonie',
                            'stats' => ['PVM' => 3],
                            'grant' => ['brass-niuzao'],
                        ],
                    ],
                ],
            ],
        ],
        'stats' => ['PCM' => 2, 'PVM' => 8, 'speed' => 20, 'perception' => 20, 'social' => 15],
        'levels' => [
            1 => [
                [
                    'grant' => ['moine-soleil-levant', 'moine-roulade'],
                ],
            ],
            2 => [
                [
                    'stats' => ['PVM' => 2],
                    'create' => 1,
                ],
            ],
            3 => [
                [
                    'grant' => ['moine-breuvage'],
                    'label' => 'Voie du brasseur',
                    'stats' => ['PVM' => 2],
                ],
                [
                    'grant' => ['moine-poings-fureur'],
                    'label' => 'Voie du vent',
                    'stats' => ['speed' => 5],
                ],
            ],
        ],
    ],
    'Chaman' => [
        'grant' => ['base-chaman'],
        'specs' => [
            'Restauration' => [
                'grant' => ['base-restauration-chaman'],
                'stats' => ['PVM' => 2, 'PMM' => 3, 'intel' => 15, 'speed' => 5],
                'levels' => [
                    4 => [
                        [
                            'grant' => ['resto-cham-remous', 'resto-cham-bouclier-eau'],
                            'stats' => ['PVM' => 2, 'PMM' => 1],
                            'label' => 'Gardien des eaux',
                        ],
                    ],
                    5 => [
                        [
                            'grant' => ['resto-cham-pluie'],
                            'label' => 'Voie des marées',
                            'stats' => ['PMM' => 1],
                        ],
                        [
                            'grant' => ['resto-cham-lien'],
                            'label' => 'Voie des ancêtres',
                            'stats' => ['social' => 5],
                        ],
                    ],
                    6 => [
                        [
                            'label' => 'Signature',
                            'stats' => ['PVM' => 2, 'PMM' => 1, 'intel' => 5, 'speed' => 5],
                            'grant' => ['resto-cham-salve'],
                        ],
                    ],
                    7 => [
                        [
                            'label' => 'Inspiration',
                            'stats' => ['PVM' => 2, 'intel' => 5],
                            'create' => 1,
                        ],
                    ],
                    8 => [
                        [
                            'label' => 'Voie du flux',
                            'stats' => ['intel' => 5],
                            'grant' => ['resto-cham-flux'],
                        ],
                        [
                            'label' => 'Voie des ancêtres protecteurs',
                            'stats' => ['PMM' => 1],
                            'grant' => ['resto-cham-vigueur'],
                        ],
                    ],
                    9 => [
                        [
                            'label' => 'Maîtrise',
                            'stats' => ['PVM' => 2, 'PMM' => 1, 'intel' => 5, 'speed' => 5, 'perception' => 5],
                            'grant' => ['resto-cham-maitrise'],
                        ],
                    ],
                    10 => [
                        [
                            'label' => 'Long-voyant',
                            'stats' => ['intel' => 5],
                            'grant' => ['resto-cham-ascendance'],
                        ],
                        [
                            'label' => 'Totémique',
                            'stats' => ['PMM' => 1],
                            'grant' => ['resto-cham-haute-maree'],
                        ],
                    ],
                ],
            ],
            'Amélioration' => [
                'grant' => ['base-amelioration'],
                'stats' => ['PVM' => 3, 'PCM' => 3, 'strength' => 15, 'speed' => 5],
                'levels' => [
                    4 => [
                        [
                            'grant' => ['amel-fouet-lave', 'amel-arme-furie'],
                            'stats' => ['PVM' => 3, 'PCM' => 1],
                            'label' => 'Lame de la tempête',
                        ],
                    ],
                    5 => [
                        [
                            'grant' => ['amel-esprit-farouche'],
                            'label' => 'Voie des esprits',
                            'stats' => ['speed' => 5],
                        ],
                        [
                            'grant' => ['amel-frappe-foudroyante'],
                            'label' => 'Voie de l\'orage',
                            'stats' => ['strength' => 5],
                        ],
                    ],
                    6 => [
                        [
                            'label' => 'Signature',
                            'stats' => ['PVM' => 3, 'PCM' => 1, 'strength' => 5, 'speed' => 5],
                            'grant' => ['amel-fracas'],
                        ],
                    ],
                    7 => [
                        [
                            'label' => 'Inspiration',
                            'stats' => ['PVM' => 2, 'strength' => 5],
                            'create' => 1,
                        ],
                    ],
                    8 => [
                        [
                            'label' => 'Voie du maelström',
                            'stats' => ['strength' => 5],
                            'grant' => ['amel-maelstrom'],
                        ],
                        [
                            'label' => 'Voie des vents funestes',
                            'stats' => ['speed' => 5],
                            'grant' => ['amel-vents-funestes'],
                        ],
                    ],
                    9 => [
                        [
                            'label' => 'Maîtrise',
                            'stats' => ['PVM' => 3, 'PCM' => 1, 'strength' => 5, 'speed' => 5, 'perception' => 5],
                            'grant' => ['amel-maitrise'],
                        ],
                    ],
                    10 => [
                        [
                            'label' => 'Porte-tempête',
                            'stats' => ['strength' => 5],
                            'grant' => ['amel-ascendance'],
                        ],
                        [
                            'label' => 'Totémique',
                            'stats' => ['speed' => 5],
                            'grant' => ['amel-totem-deferlant'],
                        ],
                    ],
                ],
            ],
            'Élémentaire' => [
                'grant' => ['base-elementaire'],
                'stats' => ['PVM' => 2, 'PMM' => 3, 'intel' => 15, 'speed' => 5],
                'levels' => [
                    4 => [
                        [
                            'grant' => ['elem-fracas', 'elem-surcharge'],
                            'stats' => ['PVM' => 2, 'PMM' => 1],
                            'label' => 'Voix des éléments',
                        ],
                    ],
                    5 => [
                        [
                            'grant' => ['elem-gardien-tempetes'],
                            'label' => 'Voie de la tempête',
                            'stats' => ['PMM' => 1],
                        ],
                        [
                            'grant' => ['elem-totem-feu'],
                            'label' => 'Voie du feu',
                            'stats' => ['intel' => 5],
                        ],
                    ],
                    6 => [
                        [
                            'label' => 'Signature',
                            'stats' => ['PVM' => 2, 'PMM' => 1, 'intel' => 5, 'speed' => 5],
                            'grant' => ['elem-seisme'],
                        ],
                    ],
                    7 => [
                        [
                            'label' => 'Inspiration',
                            'stats' => ['PVM' => 2, 'intel' => 5],
                            'create' => 1,
                        ],
                    ],
                    8 => [
                        [
                            'label' => 'Voie de la lave',
                            'stats' => ['intel' => 5],
                            'grant' => ['elem-onde-primordiale'],
                        ],
                        [
                            'label' => 'Voie de la glace',
                            'stats' => ['PVM' => 3],
                            'grant' => ['elem-fureur-glaciale'],
                        ],
                    ],
                    9 => [
                        [
                            'label' => 'Maîtrise',
                            'stats' => ['PVM' => 2, 'PMM' => 1, 'intel' => 5, 'speed' => 5, 'perception' => 5],
                            'grant' => ['elem-maitrise'],
                        ],
                    ],
                    10 => [
                        [
                            'label' => 'Long-voyant',
                            'stats' => ['intel' => 5],
                            'grant' => ['elem-ancetres'],
                        ],
                        [
                            'label' => 'Porte-tempête',
                            'stats' => ['PMM' => 1],
                            'grant' => ['elem-tempete-primordiale'],
                        ],
                    ],
                ],
            ],
        ],
        'stats' => ['PMM' => 2, 'PVM' => 8, 'speed' => 20, 'perception' => 20, 'social' => 15],
        'levels' => [
            1 => [
                [
                    'grant' => ['chaman-horion', 'chaman-vague', 'chaman-esprits'],
                ],
            ],
            2 => [
                [
                    'stats' => ['PVM' => 1],
                    'create' => 1,
                ],
            ],
            3 => [
                [
                    'grant' => ['chaman-salve'],
                    'label' => 'Voie des éléments',
                    'stats' => ['PMM' => 1],
                ],
                [
                    'grant' => ['chaman-totem'],
                    'label' => 'Voie des totems',
                    'stats' => ['PVM' => 1],
                ],
            ],
        ],
    ],
    'Druide' => [
        'grant' => ['base-druide'],
        'specs' => [
            'Gardien' => [
                'grant' => ['base-gardien'],
                'stats' => ['PVM' => 8, 'PCM' => 2, 'strength' => 10],
                'levels' => [
                    4 => [
                        [
                            'grant' => ['gard-ecorce', 'gard-fourrure'],
                            'stats' => ['PVM' => 4, 'PCM' => 1],
                            'label' => 'Ours ancestral',
                        ],
                    ],
                    5 => [
                        [
                            'grant' => ['gard-rossee'],
                            'label' => 'Voie de l\'ursoc',
                            'stats' => ['strength' => 5],
                        ],
                        [
                            'grant' => ['gard-regen'],
                            'label' => 'Voie de la régénération',
                            'stats' => ['PVM' => 3],
                        ],
                    ],
                    6 => [
                        [
                            'label' => 'Signature',
                            'stats' => ['PVM' => 4, 'PCM' => 1, 'strength' => 5],
                            'grant' => ['gard-pulveriser'],
                        ],
                    ],
                    7 => [
                        [
                            'label' => 'Inspiration',
                            'stats' => ['PVM' => 3, 'strength' => 5],
                            'create' => 1,
                        ],
                    ],
                    8 => [
                        [
                            'label' => 'Voie du dormeur',
                            'stats' => ['strength' => 5],
                            'grant' => ['gard-rage-dormeur'],
                        ],
                        [
                            'label' => 'Voie de la survie',
                            'stats' => ['PVM' => 3],
                            'grant' => ['gard-instincts'],
                        ],
                    ],
                    9 => [
                        [
                            'label' => 'Maîtrise',
                            'stats' => ['PVM' => 4, 'PCM' => 1, 'strength' => 5, 'speed' => 5, 'perception' => 5],
                            'grant' => ['gard-maitrise'],
                        ],
                    ],
                    10 => [
                        [
                            'label' => 'Druide de la griffe',
                            'stats' => ['strength' => 5],
                            'grant' => ['gard-incarnation'],
                        ],
                        [
                            'label' => 'Élu d\'Élune',
                            'stats' => ['PVM' => 3],
                            'grant' => ['gard-rayon-lunaire'],
                        ],
                    ],
                ],
            ],
            'Farouche' => [
                'grant' => ['base-farouche'],
                'stats' => ['PVM' => 3, 'PCM' => 3, 'strength' => 15, 'speed' => 15, 'perception' => 5],
                'levels' => [
                    4 => [
                        [
                            'grant' => ['farou-griffure', 'farou-rodeur'],
                            'stats' => ['PVM' => 3, 'PCM' => 1],
                            'label' => 'Félin prédateur',
                        ],
                    ],
                    5 => [
                        [
                            'grant' => ['farou-morsure'],
                            'label' => 'Voie du prédateur',
                            'stats' => ['strength' => 5],
                        ],
                        [
                            'grant' => ['farou-berserk'],
                            'label' => 'Voie de la traque',
                            'stats' => ['speed' => 5],
                        ],
                    ],
                    6 => [
                        [
                            'label' => 'Signature',
                            'stats' => ['PVM' => 3, 'PCM' => 1, 'strength' => 5, 'speed' => 10, 'perception' => 5],
                            'grant' => ['farou-dechirure'],
                        ],
                    ],
                    7 => [
                        [
                            'label' => 'Inspiration',
                            'stats' => ['PVM' => 2, 'strength' => 5],
                            'create' => 1,
                        ],
                    ],
                    8 => [
                        [
                            'label' => 'Voie du tigre',
                            'stats' => ['strength' => 5],
                            'grant' => ['farou-fureur-tigre'],
                        ],
                        [
                            'label' => 'Voie de la frénésie',
                            'stats' => ['speed' => 5],
                            'grant' => ['farou-frenesie'],
                        ],
                    ],
                    9 => [
                        [
                            'label' => 'Maîtrise',
                            'stats' => ['PVM' => 3, 'PCM' => 1, 'strength' => 5, 'speed' => 5, 'perception' => 5],
                            'grant' => ['farou-maitrise'],
                        ],
                    ],
                    10 => [
                        [
                            'label' => 'Druide de la griffe',
                            'stats' => ['strength' => 5],
                            'grant' => ['farou-ravage'],
                        ],
                        [
                            'label' => 'Traqueur sauvage',
                            'stats' => ['speed' => 5],
                            'grant' => ['farou-convocation'],
                        ],
                    ],
                ],
            ],
            'Équilibre' => [
                'grant' => ['base-equilibre'],
                'stats' => ['PVM' => 2, 'PMM' => 3, 'intel' => 15, 'speed' => 5],
                'levels' => [
                    4 => [
                        [
                            'grant' => ['equi-eruption', 'equi-eclipse'],
                            'stats' => ['PVM' => 2, 'PMM' => 1],
                            'label' => 'Lune et soleil',
                        ],
                    ],
                    5 => [
                        [
                            'grant' => ['equi-rayon-solaire'],
                            'label' => 'Voie du soleil',
                            'stats' => ['intel' => 5],
                        ],
                        [
                            'grant' => ['equi-alignement'],
                            'label' => 'Voie de la lune',
                            'stats' => ['perception' => 5],
                        ],
                    ],
                    6 => [
                        [
                            'label' => 'Signature',
                            'stats' => ['PVM' => 2, 'PMM' => 1, 'intel' => 5, 'speed' => 5],
                            'grant' => ['equi-deferlante'],
                        ],
                    ],
                    7 => [
                        [
                            'label' => 'Inspiration',
                            'stats' => ['PVM' => 2, 'intel' => 5],
                            'create' => 1,
                        ],
                    ],
                    8 => [
                        [
                            'label' => 'Voie de la nouvelle lune',
                            'stats' => ['intel' => 5],
                            'grant' => ['equi-nouvelle-lune'],
                        ],
                        [
                            'label' => 'Voie de la forêt',
                            'stats' => ['speed' => 5],
                            'grant' => ['equi-force-nature'],
                        ],
                    ],
                    9 => [
                        [
                            'label' => 'Maîtrise',
                            'stats' => ['PVM' => 2, 'PMM' => 1, 'intel' => 5, 'speed' => 5, 'perception' => 5],
                            'grant' => ['equi-maitrise'],
                        ],
                    ],
                    10 => [
                        [
                            'label' => 'Élu d\'Élune',
                            'stats' => ['intel' => 5],
                            'grant' => ['equi-fureur-elune'],
                        ],
                        [
                            'label' => 'Gardien du bosquet',
                            'stats' => ['PMM' => 1],
                            'grant' => ['equi-pouvoir-bosquet'],
                        ],
                    ],
                ],
            ],
            'Restauration' => [
                'grant' => ['base-restauration-druide'],
                'stats' => ['PVM' => 2, 'PMM' => 3, 'intel' => 15, 'speed' => 5],
                'levels' => [
                    4 => [
                        [
                            'grant' => ['resto-dru-croissance', 'resto-dru-don'],
                            'stats' => ['PVM' => 2, 'PMM' => 1],
                            'label' => 'Cœur de la forêt',
                        ],
                    ],
                    5 => [
                        [
                            'grant' => ['resto-dru-tranquillite'],
                            'label' => 'Voie de l\'arbre',
                            'stats' => ['PMM' => 1],
                        ],
                        [
                            'grant' => ['resto-dru-ecorce'],
                            'label' => 'Voie du gardien du bosquet',
                            'stats' => ['social' => 5],
                        ],
                    ],
                    6 => [
                        [
                            'label' => 'Signature',
                            'stats' => ['PVM' => 2, 'PMM' => 1, 'intel' => 5, 'speed' => 5],
                            'grant' => ['resto-dru-prompte'],
                        ],
                    ],
                    7 => [
                        [
                            'label' => 'Inspiration',
                            'stats' => ['PVM' => 2, 'intel' => 5],
                            'create' => 1,
                        ],
                    ],
                    8 => [
                        [
                            'label' => 'Voie de l\'efflorescence',
                            'stats' => ['intel' => 5],
                            'grant' => ['resto-dru-efflorescence'],
                        ],
                        [
                            'label' => 'Voie de la fleur',
                            'stats' => ['PMM' => 1],
                            'grant' => ['resto-dru-fleur-vie'],
                        ],
                    ],
                    9 => [
                        [
                            'label' => 'Maîtrise',
                            'stats' => ['PVM' => 2, 'PMM' => 1, 'intel' => 5, 'speed' => 5, 'perception' => 5],
                            'grant' => ['resto-dru-maitrise'],
                        ],
                    ],
                    10 => [
                        [
                            'label' => 'Gardien du bosquet',
                            'stats' => ['intel' => 5],
                            'grant' => ['resto-dru-arbre'],
                        ],
                        [
                            'label' => 'Traqueur sauvage',
                            'stats' => ['PMM' => 1],
                            'grant' => ['resto-dru-floraison'],
                        ],
                    ],
                ],
            ],
        ],
        'stats' => ['PCM' => 1, 'PMM' => 1, 'PVM' => 8, 'speed' => 20, 'perception' => 25, 'social' => 10],
        'levels' => [
            1 => [
                [
                    'grant' => ['druide-forme', 'druide-recuperation', 'druide-nature'],
                ],
            ],
            2 => [
                [
                    'stats' => ['PVM' => 1],
                    'create' => 1,
                ],
            ],
            3 => [
                [
                    'grant' => ['druide-lacerer'],
                    'label' => 'Voie de la griffe',
                    'stats' => ['PCM' => 1],
                ],
                [
                    'grant' => ['druide-sarments'],
                    'label' => 'Voie du cercle',
                    'stats' => ['PMM' => 1],
                ],
            ],
        ],
    ],
    'Voleur' => [
        'grant' => ['base-voleur'],
        'specs' => [
            'Finesse' => [
                'grant' => ['base-finesse'],
                'stats' => ['PVM' => 3, 'PCM' => 3, 'strength' => 15, 'speed' => 15],
                'levels' => [
                    4 => [
                        [
                            'grant' => ['fines-pas', 'fines-maitre'],
                            'stats' => ['PVM' => 3, 'PCM' => 1],
                            'label' => 'Lame de l\'ombre',
                        ],
                    ],
                    5 => [
                        [
                            'grant' => ['fines-danse'],
                            'label' => 'Voie de la danse',
                            'stats' => ['speed' => 5],
                        ],
                        [
                            'grant' => ['fines-symboles'],
                            'label' => 'Voie de l\'éviscération',
                            'stats' => ['perception' => 5],
                        ],
                    ],
                    6 => [
                        [
                            'label' => 'Signature',
                            'stats' => ['PVM' => 3, 'PCM' => 1, 'strength' => 5, 'speed' => 10],
                            'grant' => ['fines-evisceration'],
                        ],
                    ],
                    7 => [
                        [
                            'label' => 'Inspiration',
                            'stats' => ['PVM' => 2, 'strength' => 5],
                            'create' => 1,
                        ],
                    ],
                    8 => [
                        [
                            'label' => 'Voie des lames',
                            'stats' => ['strength' => 5],
                            'grant' => ['fines-lames-ombre'],
                        ],
                        [
                            'label' => 'Voie du shuriken',
                            'stats' => ['speed' => 5],
                            'grant' => ['fines-shurikens'],
                        ],
                    ],
                    9 => [
                        [
                            'label' => 'Maîtrise',
                            'stats' => ['PVM' => 3, 'PCM' => 1, 'strength' => 5, 'speed' => 5, 'perception' => 5],
                            'grant' => ['fines-maitrise'],
                        ],
                    ],
                    10 => [
                        [
                            'label' => 'Traqueur de la mort',
                            'stats' => ['strength' => 5],
                            'grant' => ['fines-marque-traqueur'],
                        ],
                        [
                            'label' => 'Fourbe',
                            'stats' => ['speed' => 5],
                            'grant' => ['fines-illusion'],
                        ],
                    ],
                ],
            ],
            'Assassinat' => [
                'grant' => ['base-assassinat'],
                'stats' => ['PVM' => 3, 'PCM' => 3, 'strength' => 15, 'speed' => 5, 'perception' => 5],
                'levels' => [
                    4 => [
                        [
                            'grant' => ['assa-garrot', 'assa-venin'],
                            'stats' => ['PVM' => 3, 'PCM' => 1],
                            'label' => 'Empoisonneur',
                        ],
                    ],
                    5 => [
                        [
                            'grant' => ['assa-rupture'],
                            'label' => 'Voie du sang',
                            'stats' => ['speed' => 5],
                        ],
                        [
                            'grant' => ['assa-vendetta'],
                            'label' => 'Voie du contrat',
                            'stats' => ['perception' => 5],
                        ],
                    ],
                    6 => [
                        [
                            'label' => 'Signature',
                            'stats' => ['PVM' => 3, 'PCM' => 1, 'strength' => 5, 'speed' => 5, 'perception' => 5],
                            'grant' => ['assa-envenimer'],
                        ],
                    ],
                    7 => [
                        [
                            'label' => 'Inspiration',
                            'stats' => ['PVM' => 2, 'strength' => 5],
                            'create' => 1,
                        ],
                    ],
                    8 => [
                        [
                            'label' => 'Voie du roi',
                            'stats' => ['strength' => 5],
                            'grant' => ['assa-fleau-rois'],
                        ],
                        [
                            'label' => 'Voie de l\'éventail',
                            'stats' => ['perception' => 5],
                            'grant' => ['assa-eventail'],
                        ],
                    ],
                    9 => [
                        [
                            'label' => 'Maîtrise',
                            'stats' => ['PVM' => 3, 'PCM' => 1, 'strength' => 5, 'speed' => 5, 'perception' => 5],
                            'grant' => ['assa-maitrise'],
                        ],
                    ],
                    10 => [
                        [
                            'label' => 'Traqueur de la mort',
                            'stats' => ['strength' => 5],
                            'grant' => ['assa-marque-mort'],
                        ],
                        [
                            'label' => 'Lié au destin',
                            'stats' => ['perception' => 5],
                            'grant' => ['assa-pile-face'],
                        ],
                    ],
                ],
            ],
            'Hors-la-loi' => [
                'grant' => ['base-hors-la-loi'],
                'stats' => ['PVM' => 3, 'PCM' => 3, 'social' => 15, 'speed' => 5],
                'levels' => [
                    4 => [
                        [
                            'grant' => ['horsla-entre-yeux', 'horsla-bagou'],
                            'stats' => ['PVM' => 3, 'PCM' => 1],
                            'label' => 'Corsaire',
                        ],
                    ],
                    5 => [
                        [
                            'grant' => ['horsla-deluge'],
                            'label' => 'Voie du flibustier',
                            'stats' => ['speed' => 5],
                        ],
                        [
                            'grant' => ['horsla-des'],
                            'label' => 'Voie du parieur',
                            'stats' => ['social' => 5],
                        ],
                    ],
                    6 => [
                        [
                            'label' => 'Signature',
                            'stats' => ['PVM' => 3, 'PCM' => 1, 'social' => 5, 'speed' => 5],
                            'grant' => ['horsla-coup-grace'],
                        ],
                    ],
                    7 => [
                        [
                            'label' => 'Inspiration',
                            'stats' => ['PVM' => 2, 'social' => 5],
                            'create' => 1,
                        ],
                    ],
                    8 => [
                        [
                            'label' => 'Voie de l\'adrénaline',
                            'stats' => ['social' => 5],
                            'grant' => ['horsla-adrenaline'],
                        ],
                        [
                            'label' => 'Voie du grappin',
                            'stats' => ['speed' => 5],
                            'grant' => ['horsla-grappin'],
                        ],
                    ],
                    9 => [
                        [
                            'label' => 'Maîtrise',
                            'stats' => ['PVM' => 3, 'PCM' => 1, 'social' => 5, 'speed' => 5, 'perception' => 5],
                            'grant' => ['horsla-maitrise'],
                        ],
                    ],
                    10 => [
                        [
                            'label' => 'Lié au destin',
                            'stats' => ['social' => 5],
                            'grant' => ['horsla-chance'],
                        ],
                        [
                            'label' => 'Fourbe',
                            'stats' => ['speed' => 5],
                            'grant' => ['horsla-serie'],
                        ],
                    ],
                ],
            ],
        ],
        'stats' => ['PCM' => 2, 'PVM' => 7, 'speed' => 20, 'perception' => 25, 'social' => 20],
        'levels' => [
            1 => [
                [
                    'grant' => ['voleur-attaque-sournoise', 'voleur-furtivite'],
                ],
            ],
            2 => [
                [
                    'stats' => ['PVM' => 2],
                    'create' => 1,
                ],
            ],
            3 => [
                [
                    'grant' => ['voleur-disparition'],
                    'label' => 'Voie de l\'ombre',
                    'stats' => ['PCM' => 1],
                ],
                [
                    'grant' => ['voleur-poisons'],
                    'label' => 'Voie du poison',
                    'stats' => ['speed' => 5],
                ],
            ],
        ],
    ],
    'Paladin' => [
        'grant' => ['base-paladin'],
        'specs' => [
            'Sacré' => [
                'grant' => ['base-sacre-paladin'],
                'stats' => ['PVM' => 3, 'PMM' => 3, 'intel' => 15],
                'levels' => [
                    4 => [
                        [
                            'grant' => ['sacp-aube', 'sacp-guide'],
                            'stats' => ['PVM' => 3, 'PMM' => 1],
                            'label' => 'Lumière incarnée',
                        ],
                    ],
                    5 => [
                        [
                            'grant' => ['sacp-protection'],
                            'label' => 'Voie du bénisseur',
                            'stats' => ['social' => 5],
                        ],
                        [
                            'grant' => ['sacp-lumiere-sacree'],
                            'label' => 'Voie du martyr',
                            'stats' => ['PMM' => 1],
                        ],
                    ],
                    6 => [
                        [
                            'label' => 'Signature',
                            'stats' => ['PVM' => 3, 'PMM' => 1, 'intel' => 5],
                            'grant' => ['sacp-mot-gloire'],
                        ],
                    ],
                    7 => [
                        [
                            'label' => 'Inspiration',
                            'stats' => ['PVM' => 2, 'intel' => 5],
                            'create' => 1,
                        ],
                    ],
                    8 => [
                        [
                            'label' => 'Voie du glas',
                            'stats' => ['intel' => 5],
                            'grant' => ['sacp-glas'],
                        ],
                        [
                            'label' => 'Voie du sacrifice',
                            'stats' => ['PVM' => 3],
                            'grant' => ['sacp-sacrifice'],
                        ],
                    ],
                    9 => [
                        [
                            'label' => 'Maîtrise',
                            'stats' => ['PVM' => 3, 'PMM' => 1, 'intel' => 5, 'speed' => 5, 'perception' => 5],
                            'grant' => ['sacp-maitrise'],
                        ],
                    ],
                    10 => [
                        [
                            'label' => 'Héraut du soleil',
                            'stats' => ['intel' => 5],
                            'grant' => ['sacp-aube-eternelle'],
                        ],
                        [
                            'label' => 'Forgeur de lumière',
                            'stats' => ['PMM' => 1],
                            'grant' => ['sacp-arme-sacree'],
                        ],
                    ],
                ],
            ],
            'Vindicte' => [
                'grant' => ['base-vindicte'],
                'stats' => ['PVM' => 3, 'PCM' => 3, 'strength' => 15, 'speed' => 5],
                'levels' => [
                    4 => [
                        [
                            'grant' => ['vind-tempete', 'vind-dessein'],
                            'stats' => ['PVM' => 3, 'PCM' => 1],
                            'label' => 'Croisé vengeur',
                        ],
                    ],
                    5 => [
                        [
                            'grant' => ['vind-courroux'],
                            'label' => 'Voie du courroux',
                            'stats' => ['strength' => 5],
                        ],
                        [
                            'grant' => ['vind-sentence'],
                            'label' => 'Voie de la sentence',
                            'stats' => ['social' => 5],
                        ],
                    ],
                    6 => [
                        [
                            'label' => 'Signature',
                            'stats' => ['PVM' => 3, 'PCM' => 1, 'strength' => 5, 'speed' => 5],
                            'grant' => ['vind-lame-justice'],
                        ],
                    ],
                    7 => [
                        [
                            'label' => 'Inspiration',
                            'stats' => ['PVM' => 2, 'strength' => 5],
                            'create' => 1,
                        ],
                    ],
                    8 => [
                        [
                            'label' => 'Voie des cendres',
                            'stats' => ['strength' => 5],
                            'grant' => ['vind-cendres'],
                        ],
                        [
                            'label' => 'Voie du marteau',
                            'stats' => ['PVM' => 3],
                            'grant' => ['vind-marteau-courroux'],
                        ],
                    ],
                    9 => [
                        [
                            'label' => 'Maîtrise',
                            'stats' => ['PVM' => 3, 'PCM' => 1, 'strength' => 5, 'speed' => 5, 'perception' => 5],
                            'grant' => ['vind-maitrise'],
                        ],
                    ],
                    10 => [
                        [
                            'label' => 'Templier',
                            'stats' => ['strength' => 5],
                            'grant' => ['vind-jugement-dernier'],
                        ],
                        [
                            'label' => 'Héraut du soleil',
                            'stats' => ['PVM' => 3],
                            'grant' => ['vind-croisade'],
                        ],
                    ],
                ],
            ],
            'Protection' => [
                'grant' => ['base-protection-paladin'],
                'stats' => ['PVM' => 8, 'PCM' => 2, 'strength' => 10],
                'levels' => [
                    4 => [
                        [
                            'grant' => ['protp-consecration', 'protp-egide'],
                            'stats' => ['PVM' => 4, 'PCM' => 1],
                            'label' => 'Bouclier de la Lumière',
                        ],
                    ],
                    5 => [
                        [
                            'grant' => ['protp-defenseur'],
                            'label' => 'Voie du gardien',
                            'stats' => ['PVM' => 3],
                        ],
                        [
                            'grant' => ['protp-marteau'],
                            'label' => 'Voie du juge',
                            'stats' => ['strength' => 5],
                        ],
                    ],
                    6 => [
                        [
                            'label' => 'Signature',
                            'stats' => ['PVM' => 4, 'PCM' => 1, 'strength' => 5],
                            'grant' => ['protp-bouclier-vertueux'],
                        ],
                    ],
                    7 => [
                        [
                            'label' => 'Inspiration',
                            'stats' => ['PVM' => 3, 'strength' => 5],
                            'create' => 1,
                        ],
                    ],
                    8 => [
                        [
                            'label' => 'Voie de Tyr',
                            'stats' => ['strength' => 5],
                            'grant' => ['protp-oeil-tyr'],
                        ],
                        [
                            'label' => 'Voie des rois',
                            'stats' => ['PVM' => 3],
                            'grant' => ['protp-anciens-rois'],
                        ],
                    ],
                    9 => [
                        [
                            'label' => 'Maîtrise',
                            'stats' => ['PVM' => 4, 'PCM' => 1, 'strength' => 5, 'speed' => 5, 'perception' => 5],
                            'grant' => ['protp-maitrise'],
                        ],
                    ],
                    10 => [
                        [
                            'label' => 'Templier',
                            'stats' => ['strength' => 5],
                            'grant' => ['protp-marteau-lumiere'],
                        ],
                        [
                            'label' => 'Forgeur de lumière',
                            'stats' => ['PVM' => 3],
                            'grant' => ['protp-bouclier-forge'],
                        ],
                    ],
                ],
            ],
        ],
        'stats' => ['PCM' => 1, 'PMM' => 1, 'PVM' => 10, 'speed' => 20, 'perception' => 20, 'social' => 20],
        'levels' => [
            1 => [
                [
                    'grant' => ['paladin-jugement', 'paladin-lumiere', 'paladin-aura'],
                ],
            ],
            2 => [
                [
                    'stats' => ['PVM' => 2],
                    'create' => 1,
                ],
            ],
            3 => [
                [
                    'grant' => ['paladin-bouclier'],
                    'label' => 'Voie du protecteur',
                    'stats' => ['PVM' => 2],
                ],
                [
                    'grant' => ['paladin-imposition'],
                    'label' => 'Voie de la Lumière',
                    'stats' => ['PMM' => 1],
                ],
            ],
        ],
    ],
    'Prêtre' => [
        'grant' => ['base-pretre'],
        'specs' => [
            'Ombre' => [
                'grant' => ['base-ombre'],
                'stats' => ['PVM' => 2, 'PMM' => 3, 'intel' => 15, 'speed' => 5],
                'levels' => [
                    4 => [
                        [
                            'grant' => ['ombre-explosion', 'ombre-apparitions'],
                            'stats' => ['PVM' => 2, 'PMM' => 1],
                            'label' => 'Voix du Vide',
                        ],
                    ],
                    5 => [
                        [
                            'grant' => ['ombre-peste'],
                            'label' => 'Voie de la folie',
                            'stats' => ['intel' => 5],
                        ],
                        [
                            'grant' => ['ombre-ombrefiel'],
                            'label' => 'Voie de l\'abîme',
                            'stats' => ['PMM' => 1],
                        ],
                    ],
                    6 => [
                        [
                            'label' => 'Signature',
                            'stats' => ['PVM' => 2, 'PMM' => 1, 'intel' => 5, 'speed' => 5],
                            'grant' => ['ombre-toucher-vampirique'],
                        ],
                    ],
                    7 => [
                        [
                            'label' => 'Inspiration',
                            'stats' => ['PVM' => 2, 'intel' => 5],
                            'create' => 1,
                        ],
                    ],
                    8 => [
                        [
                            'label' => 'Voie du torrent',
                            'stats' => ['intel' => 5],
                            'grant' => ['ombre-torrent'],
                        ],
                        [
                            'label' => 'Voie de la dispersion',
                            'stats' => ['PVM' => 3],
                            'grant' => ['ombre-dispersion'],
                        ],
                    ],
                    9 => [
                        [
                            'label' => 'Maîtrise',
                            'stats' => ['PVM' => 2, 'PMM' => 1, 'intel' => 5, 'speed' => 5, 'perception' => 5],
                            'grant' => ['ombre-maitrise'],
                        ],
                    ],
                    10 => [
                        [
                            'label' => 'Archonte',
                            'stats' => ['intel' => 5],
                            'grant' => ['ombre-halo'],
                        ],
                        [
                            'label' => 'Tisse-Vide',
                            'stats' => ['PMM' => 1],
                            'grant' => ['ombre-forme-vide'],
                        ],
                    ],
                ],
            ],
            'Sacré' => [
                'grant' => ['base-sacre-pretre'],
                'stats' => ['PVM' => 2, 'PMM' => 3, 'intel' => 15, 'speed' => 5],
                'levels' => [
                    4 => [
                        [
                            'grant' => ['sacpr-priere', 'sacpr-renovation'],
                            'stats' => ['PVM' => 2, 'PMM' => 1],
                            'label' => 'Gardien de la Lumière',
                        ],
                    ],
                    5 => [
                        [
                            'grant' => ['sacpr-esprit'],
                            'label' => 'Voie de l\'ange',
                            'stats' => ['PMM' => 1],
                        ],
                        [
                            'grant' => ['sacpr-resurrection'],
                            'label' => 'Voie du rédempteur',
                            'stats' => ['social' => 5],
                        ],
                    ],
                    6 => [
                        [
                            'label' => 'Signature',
                            'stats' => ['PVM' => 2, 'PMM' => 1, 'intel' => 5, 'speed' => 5],
                            'grant' => ['sacpr-serenite'],
                        ],
                    ],
                    7 => [
                        [
                            'label' => 'Inspiration',
                            'stats' => ['PVM' => 2, 'intel' => 5],
                            'create' => 1,
                        ],
                    ],
                    8 => [
                        [
                            'label' => 'Voie de la prière',
                            'stats' => ['intel' => 5],
                            'grant' => ['sacpr-priere-guerison'],
                        ],
                        [
                            'label' => 'Voie du cercle',
                            'stats' => ['PMM' => 1],
                            'grant' => ['sacpr-cercle'],
                        ],
                    ],
                    9 => [
                        [
                            'label' => 'Maîtrise',
                            'stats' => ['PVM' => 2, 'PMM' => 1, 'intel' => 5, 'speed' => 5, 'perception' => 5],
                            'grant' => ['sacpr-maitrise'],
                        ],
                    ],
                    10 => [
                        [
                            'label' => 'Archonte',
                            'stats' => ['intel' => 5],
                            'grant' => ['sacpr-apotheose'],
                        ],
                        [
                            'label' => 'Oracle',
                            'stats' => ['PMM' => 1],
                            'grant' => ['sacpr-hymne'],
                        ],
                    ],
                ],
            ],
            'Discipline' => [
                'grant' => ['base-discipline'],
                'stats' => ['PVM' => 2, 'PMM' => 3, 'intel' => 15, 'speed' => 5],
                'levels' => [
                    4 => [
                        [
                            'grant' => ['disci-radiance', 'disci-expiation'],
                            'stats' => ['PVM' => 2, 'PMM' => 1],
                            'label' => 'Bouclier de foi',
                        ],
                    ],
                    5 => [
                        [
                            'grant' => ['disci-suppression'],
                            'label' => 'Voie du rempart',
                            'stats' => ['PMM' => 1],
                        ],
                        [
                            'grant' => ['disci-infusion'],
                            'label' => 'Voie du zèle',
                            'stats' => ['social' => 5],
                        ],
                    ],
                    6 => [
                        [
                            'label' => 'Signature',
                            'stats' => ['PVM' => 2, 'PMM' => 1, 'intel' => 5, 'speed' => 5],
                            'grant' => ['disci-schisme'],
                        ],
                    ],
                    7 => [
                        [
                            'label' => 'Inspiration',
                            'stats' => ['PVM' => 2, 'intel' => 5],
                            'create' => 1,
                        ],
                    ],
                    8 => [
                        [
                            'label' => 'Voie de l\'extase',
                            'stats' => ['intel' => 5],
                            'grant' => ['disci-extase'],
                        ],
                        [
                            'label' => 'Voie de la barrière',
                            'stats' => ['PMM' => 1],
                            'grant' => ['disci-barriere'],
                        ],
                    ],
                    9 => [
                        [
                            'label' => 'Maîtrise',
                            'stats' => ['PVM' => 2, 'PMM' => 1, 'intel' => 5, 'speed' => 5, 'perception' => 5],
                            'grant' => ['disci-maitrise'],
                        ],
                    ],
                    10 => [
                        [
                            'label' => 'Tisse-Vide',
                            'stats' => ['intel' => 5],
                            'grant' => ['disci-faille'],
                        ],
                        [
                            'label' => 'Oracle',
                            'stats' => ['PMM' => 1],
                            'grant' => ['disci-evangelisation'],
                        ],
                    ],
                ],
            ],
        ],
        'stats' => ['PMM' => 2, 'PVM' => 6, 'speed' => 20, 'perception' => 20, 'social' => 20],
        'levels' => [
            1 => [
                [
                    'grant' => ['pretre-soins', 'pretre-chatiment', 'pretre-foi'],
                ],
            ],
            2 => [
                [
                    'stats' => ['PVM' => 1],
                    'create' => 1,
                ],
            ],
            3 => [
                [
                    'grant' => ['pretre-douleur'],
                    'label' => 'Voie de l\'ombre',
                    'stats' => ['PMM' => 1],
                ],
                [
                    'grant' => ['pretre-bouclier'],
                    'label' => 'Voie sacrée',
                    'stats' => ['PMM' => 1],
                ],
            ],
        ],
    ],
    'Chasseur' => [
        'grant' => ['base-chasseur'],
        'specs' => [
            'Survie' => [
                'grant' => ['base-survie'],
                'stats' => ['PVM' => 3, 'PCM' => 3, 'strength' => 15, 'speed' => 5, 'perception' => 5],
                'levels' => [
                    4 => [
                        [
                            'grant' => ['surv-bombe', 'surv-instinct'],
                            'stats' => ['PVM' => 3, 'PCM' => 1],
                            'label' => 'Coureur des terres sauvages',
                        ],
                    ],
                    5 => [
                        [
                            'grant' => ['surv-piege'],
                            'label' => 'Voie du piégeur',
                            'stats' => ['perception' => 5],
                        ],
                        [
                            'grant' => ['surv-morsure'],
                            'label' => 'Voie du traqueur',
                            'stats' => ['strength' => 5],
                        ],
                    ],
                    6 => [
                        [
                            'label' => 'Signature',
                            'stats' => ['PVM' => 3, 'PCM' => 1, 'strength' => 5, 'speed' => 5, 'perception' => 5],
                            'grant' => ['surv-harpon'],
                        ],
                    ],
                    7 => [
                        [
                            'label' => 'Inspiration',
                            'stats' => ['PVM' => 2, 'strength' => 5],
                            'create' => 1,
                        ],
                    ],
                    8 => [
                        [
                            'label' => 'Voie de la boucherie',
                            'stats' => ['strength' => 5],
                            'grant' => ['surv-boucherie'],
                        ],
                        [
                            'label' => 'Voie de l\'aigle',
                            'stats' => ['perception' => 5],
                            'grant' => ['surv-aspect-aigle'],
                        ],
                    ],
                    9 => [
                        [
                            'label' => 'Maîtrise',
                            'stats' => ['PVM' => 3, 'PCM' => 1, 'strength' => 5, 'speed' => 5, 'perception' => 5],
                            'grant' => ['surv-maitrise'],
                        ],
                    ],
                    10 => [
                        [
                            'label' => 'Chef de meute',
                            'stats' => ['strength' => 5],
                            'grant' => ['surv-assaut-coordonne'],
                        ],
                        [
                            'label' => 'Sentinelle',
                            'stats' => ['perception' => 5],
                            'grant' => ['surv-oeil-sentinelle'],
                        ],
                    ],
                ],
            ],
            'Précision' => [
                'grant' => ['base-precision'],
                'stats' => ['PVM' => 2, 'PCM' => 3, 'perception' => 15, 'speed' => 5],
                'levels' => [
                    4 => [
                        [
                            'grant' => ['prec-visee', 'prec-oeil-faucon'],
                            'stats' => ['PVM' => 2, 'PCM' => 1],
                            'label' => 'Tireur d\'élite',
                        ],
                    ],
                    5 => [
                        [
                            'grant' => ['prec-tir-mortel'],
                            'label' => 'Voie du tireur embusqué',
                            'stats' => ['perception' => 5],
                        ],
                        [
                            'grant' => ['prec-rafale'],
                            'label' => 'Voie de la salve',
                            'stats' => ['speed' => 5],
                        ],
                    ],
                    6 => [
                        [
                            'label' => 'Signature',
                            'stats' => ['PVM' => 2, 'PCM' => 1, 'perception' => 5, 'speed' => 5],
                            'grant' => ['prec-tir-rapide'],
                        ],
                    ],
                    7 => [
                        [
                            'label' => 'Inspiration',
                            'stats' => ['PVM' => 2],
                            'create' => 1,
                        ],
                    ],
                    8 => [
                        [
                            'label' => 'Voie de la poudre',
                            'stats' => ['perception' => 5],
                            'grant' => ['prec-tir-explosif'],
                        ],
                        [
                            'label' => 'Voie du guetteur',
                            'stats' => ['speed' => 5],
                            'grant' => ['prec-camouflage'],
                        ],
                    ],
                    9 => [
                        [
                            'label' => 'Maîtrise',
                            'stats' => ['PVM' => 2, 'PCM' => 1, 'perception' => 5, 'speed' => 5],
                            'grant' => ['prec-maitrise'],
                        ],
                    ],
                    10 => [
                        [
                            'label' => 'Sentinelle',
                            'stats' => ['perception' => 5],
                            'grant' => ['prec-salve'],
                        ],
                        [
                            'label' => 'Forestier noir',
                            'stats' => ['speed' => 5],
                            'grant' => ['prec-fleche-noire'],
                        ],
                    ],
                ],
            ],
            'Maîtrise des bêtes' => [
                'grant' => ['base-maitrise-betes'],
                'stats' => ['PVM' => 2, 'PCM' => 3, 'social' => 15, 'speed' => 5, 'perception' => 5],
                'levels' => [
                    4 => [
                        [
                            'grant' => ['bm-tir-barbele', 'bm-maitre-betes'],
                            'stats' => ['PVM' => 2, 'PCM' => 1],
                            'label' => 'Maître des fauves',
                        ],
                    ],
                    5 => [
                        [
                            'grant' => ['bm-ruee'],
                            'label' => 'Voie de la meute',
                            'stats' => ['social' => 5],
                        ],
                        [
                            'grant' => ['bm-courroux'],
                            'label' => 'Voie du fauve',
                            'stats' => ['PVM' => 2],
                        ],
                    ],
                    6 => [
                        [
                            'label' => 'Signature',
                            'stats' => ['PVM' => 2, 'PCM' => 1, 'social' => 5, 'speed' => 5, 'perception' => 5],
                            'grant' => ['bm-bete-sauvage'],
                        ],
                    ],
                    7 => [
                        [
                            'label' => 'Inspiration',
                            'stats' => ['PVM' => 2, 'social' => 5],
                            'create' => 1,
                        ],
                    ],
                    8 => [
                        [
                            'label' => 'Voie du second fauve',
                            'stats' => ['social' => 5],
                            'grant' => ['bm-second-fauve'],
                        ],
                        [
                            'label' => 'Voie du soigneur',
                            'stats' => ['PVM' => 3],
                            'grant' => ['bm-guerison-familier'],
                        ],
                    ],
                    9 => [
                        [
                            'label' => 'Maîtrise',
                            'stats' => ['PVM' => 2, 'PCM' => 1, 'social' => 5, 'speed' => 5, 'perception' => 5],
                            'grant' => ['bm-maitrise'],
                        ],
                    ],
                    10 => [
                        [
                            'label' => 'Chef de meute',
                            'stats' => ['social' => 5],
                            'grant' => ['bm-appel-nature'],
                        ],
                        [
                            'label' => 'Forestier noir',
                            'stats' => ['PVM' => 3],
                            'grant' => ['bm-fleau-noir'],
                        ],
                    ],
                ],
            ],
        ],
        'stats' => ['PCM' => 2, 'PVM' => 8, 'speed' => 20, 'perception' => 25, 'social' => 5],
        'levels' => [
            1 => [
                [
                    'grant' => ['chasseur-tir-assure', 'chasseur-compagnon'],
                ],
            ],
            2 => [
                [
                    'stats' => ['PVM' => 2],
                    'create' => 1,
                ],
            ],
            3 => [
                [
                    'grant' => ['chasseur-ordre-tuer'],
                    'label' => 'Voie de la bête',
                    'stats' => ['PVM' => 1],
                ],
                [
                    'grant' => ['chasseur-fleches-multiples'],
                    'label' => 'Voie du tireur',
                    'stats' => ['perception' => 5],
                ],
            ],
        ],
    ],
    'Guerrier' => [
        'grant' => ['base-guerrier'],
        'specs' => [
            'Armes' => [
                'grant' => ['base-armes'],
                'stats' => ['PVM' => 3, 'PCM' => 3, 'strength' => 15, 'speed' => 5],
                'levels' => [
                    4 => [
                        [
                            'grant' => ['armes-colosse', 'armes-blessures'],
                            'stats' => ['PVM' => 3, 'PCM' => 1],
                            'label' => 'Maître d\'armes',
                        ],
                    ],
                    5 => [
                        [
                            'grant' => ['armes-tempete'],
                            'label' => 'Voie de la lame',
                            'stats' => ['speed' => 5],
                        ],
                        [
                            'grant' => ['armes-execution'],
                            'label' => 'Voie du bourreau',
                            'stats' => ['strength' => 5],
                        ],
                    ],
                    6 => [
                        [
                            'label' => 'Signature',
                            'stats' => ['PVM' => 3, 'PCM' => 1, 'strength' => 5, 'speed' => 5],
                            'grant' => ['armes-fulgurance'],
                        ],
                    ],
                    7 => [
                        [
                            'label' => 'Inspiration',
                            'stats' => ['PVM' => 2, 'strength' => 5],
                            'create' => 1,
                        ],
                    ],
                    8 => [
                        [
                            'label' => 'Voie de l\'avatar',
                            'stats' => ['strength' => 5],
                            'grant' => ['armes-avatar'],
                        ],
                        [
                            'label' => 'Voie du duelliste',
                            'stats' => ['PVM' => 3],
                            'grant' => ['armes-fil-epee'],
                        ],
                    ],
                    9 => [
                        [
                            'label' => 'Maîtrise',
                            'stats' => ['PVM' => 3, 'PCM' => 1, 'strength' => 5, 'speed' => 5, 'perception' => 5],
                            'grant' => ['armes-maitrise'],
                        ],
                    ],
                    10 => [
                        [
                            'label' => 'Colosse',
                            'stats' => ['strength' => 5],
                            'grant' => ['armes-briseur'],
                        ],
                        [
                            'label' => 'Massacreur',
                            'stats' => ['speed' => 5],
                            'grant' => ['armes-massacreur'],
                        ],
                    ],
                ],
            ],
            'Fureur' => [
                'grant' => ['base-fureur'],
                'stats' => ['PVM' => 3, 'PCM' => 3, 'strength' => 15, 'speed' => 15],
                'levels' => [
                    4 => [
                        [
                            'grant' => ['fureur-saccager', 'fureur-enrage'],
                            'stats' => ['PVM' => 3, 'PCM' => 1],
                            'label' => 'Berserker',
                        ],
                    ],
                    5 => [
                        [
                            'grant' => ['fureur-tourbillon'],
                            'label' => 'Voie du carnage',
                            'stats' => ['strength' => 5],
                        ],
                        [
                            'grant' => ['fureur-temerite'],
                            'label' => 'Voie de la témérité',
                            'stats' => ['speed' => 5],
                        ],
                    ],
                    6 => [
                        [
                            'label' => 'Signature',
                            'stats' => ['PVM' => 3, 'PCM' => 1, 'strength' => 5, 'speed' => 10],
                            'grant' => ['fureur-dechainement'],
                        ],
                    ],
                    7 => [
                        [
                            'label' => 'Inspiration',
                            'stats' => ['PVM' => 2, 'strength' => 5],
                            'create' => 1,
                        ],
                    ],
                    8 => [
                        [
                            'label' => 'Voie de la victoire',
                            'stats' => ['strength' => 5],
                            'grant' => ['fureur-elan'],
                        ],
                        [
                            'label' => 'Voie de l\'inflexible',
                            'stats' => ['speed' => 5],
                            'grant' => ['fureur-regeneration'],
                        ],
                    ],
                    9 => [
                        [
                            'label' => 'Maîtrise',
                            'stats' => ['PVM' => 3, 'PCM' => 1, 'strength' => 5, 'speed' => 5, 'perception' => 5],
                            'grant' => ['fureur-maitrise'],
                        ],
                    ],
                    10 => [
                        [
                            'label' => 'Massacreur',
                            'stats' => ['strength' => 5],
                            'grant' => ['fureur-saignee'],
                        ],
                        [
                            'label' => 'Thane des montagnes',
                            'stats' => ['speed' => 5],
                            'grant' => ['fureur-avatar-tonnerre'],
                        ],
                    ],
                ],
            ],
            'Protection' => [
                'grant' => ['base-protection-guerrier'],
                'stats' => ['PVM' => 8, 'PCM' => 2, 'strength' => 10],
                'levels' => [
                    4 => [
                        [
                            'grant' => ['protg-maitrise', 'protg-vengeance'],
                            'stats' => ['PVM' => 4, 'PCM' => 1],
                            'label' => 'Rempart',
                        ],
                    ],
                    5 => [
                        [
                            'grant' => ['protg-onde'],
                            'label' => 'Voie du fracas',
                            'stats' => ['strength' => 5],
                        ],
                        [
                            'grant' => ['protg-mur'],
                            'label' => 'Voie du mur',
                            'stats' => ['PVM' => 3],
                        ],
                    ],
                    6 => [
                        [
                            'label' => 'Signature',
                            'stats' => ['PVM' => 4, 'PCM' => 1, 'strength' => 5],
                            'grant' => ['protg-coup-tonnerre'],
                        ],
                    ],
                    7 => [
                        [
                            'label' => 'Inspiration',
                            'stats' => ['PVM' => 3, 'strength' => 5],
                            'create' => 1,
                        ],
                    ],
                    8 => [
                        [
                            'label' => 'Voie de l\'intervention',
                            'stats' => ['strength' => 5],
                            'grant' => ['protg-intervention'],
                        ],
                        [
                            'label' => 'Voie de la réflexion',
                            'stats' => ['PVM' => 3],
                            'grant' => ['protg-renvoi'],
                        ],
                    ],
                    9 => [
                        [
                            'label' => 'Maîtrise',
                            'stats' => ['PVM' => 4, 'PCM' => 1, 'strength' => 5, 'speed' => 5, 'perception' => 5],
                            'grant' => ['protg-bastion'],
                        ],
                    ],
                    10 => [
                        [
                            'label' => 'Colosse',
                            'stats' => ['strength' => 5],
                            'grant' => ['protg-dernier-rempart'],
                        ],
                        [
                            'label' => 'Thane des montagnes',
                            'stats' => ['PVM' => 3],
                            'grant' => ['protg-fracas-orage'],
                        ],
                    ],
                ],
            ],
        ],
        'stats' => ['PCM' => 2, 'PVM' => 10, 'speed' => 20, 'perception' => 20, 'social' => 5],
        'levels' => [
            1 => [
                [
                    'grant' => ['guerrier-charge', 'guerrier-rage'],
                ],
            ],
            2 => [
                [
                    'stats' => ['PVM' => 2],
                    'create' => 1,
                ],
            ],
            3 => [
                [
                    'grant' => ['guerrier-cri-defi'],
                    'label' => 'Voie du rempart',
                    'stats' => ['PVM' => 2],
                ],
                [
                    'grant' => ['guerrier-frappe-heroique'],
                    'label' => 'Voie du berserker',
                    'stats' => ['PCM' => 1],
                ],
            ],
        ],
    ],
    'Démoniste' => [
        'grant' => ['base-demoniste'],
        'specs' => [
            'Affliction' => [
                'grant' => ['base-affliction'],
                'stats' => ['PVM' => 2, 'PMM' => 3, 'intel' => 15, 'speed' => 5],
                'levels' => [
                    4 => [
                        [
                            'grant' => ['affli-instable', 'affli-siphon'],
                            'stats' => ['PVM' => 2, 'PMM' => 1],
                            'label' => 'Maître des maux',
                        ],
                    ],
                    5 => [
                        [
                            'grant' => ['affli-graine'],
                            'label' => 'Voie de la pourriture',
                            'stats' => ['intel' => 5],
                        ],
                        [
                            'grant' => ['affli-peur'],
                            'label' => 'Voie de la terreur',
                            'stats' => ['social' => 5],
                        ],
                    ],
                    6 => [
                        [
                            'label' => 'Signature',
                            'stats' => ['PVM' => 2, 'PMM' => 1, 'intel' => 5, 'speed' => 5],
                            'grant' => ['affli-ravissement'],
                        ],
                    ],
                    7 => [
                        [
                            'label' => 'Inspiration',
                            'stats' => ['PVM' => 2, 'intel' => 5],
                            'create' => 1,
                        ],
                    ],
                    8 => [
                        [
                            'label' => 'Voie de la hantise',
                            'stats' => ['intel' => 5],
                            'grant' => ['affli-hanter'],
                        ],
                        [
                            'label' => 'Voie du drain',
                            'stats' => ['PVM' => 3],
                            'grant' => ['affli-drain-ame'],
                        ],
                    ],
                    9 => [
                        [
                            'label' => 'Maîtrise',
                            'stats' => ['PVM' => 2, 'PMM' => 1, 'intel' => 5, 'speed' => 5, 'perception' => 5],
                            'grant' => ['affli-maitrise'],
                        ],
                    ],
                    10 => [
                        [
                            'label' => 'Moissonneur d\'âmes',
                            'stats' => ['intel' => 5],
                            'grant' => ['affli-oeil-noir'],
                        ],
                        [
                            'label' => 'Implorateur infernal',
                            'stats' => ['PMM' => 1],
                            'grant' => ['affli-fleau'],
                        ],
                    ],
                ],
            ],
            'Destruction' => [
                'grant' => ['base-destruction'],
                'stats' => ['PVM' => 2, 'PMM' => 3, 'intel' => 15, 'speed' => 5],
                'levels' => [
                    4 => [
                        [
                            'grant' => ['destru-immolation', 'destru-retour'],
                            'stats' => ['PVM' => 2, 'PMM' => 1],
                            'label' => 'Semeur de chaos',
                        ],
                    ],
                    5 => [
                        [
                            'grant' => ['destru-trait-chaos'],
                            'label' => 'Voie du chaos',
                            'stats' => ['intel' => 5],
                        ],
                        [
                            'grant' => ['destru-pluie'],
                            'label' => 'Voie du cataclysme',
                            'stats' => ['PMM' => 1],
                        ],
                    ],
                    6 => [
                        [
                            'label' => 'Signature',
                            'stats' => ['PVM' => 2, 'PMM' => 1, 'intel' => 5, 'speed' => 5],
                            'grant' => ['destru-conflagration'],
                        ],
                    ],
                    7 => [
                        [
                            'label' => 'Inspiration',
                            'stats' => ['PVM' => 2, 'intel' => 5],
                            'create' => 1,
                        ],
                    ],
                    8 => [
                        [
                            'label' => 'Voie de l\'ombre brûlante',
                            'stats' => ['intel' => 5],
                            'grant' => ['destru-brulure-ombre'],
                        ],
                        [
                            'label' => 'Voie du ravage',
                            'stats' => ['PVM' => 3],
                            'grant' => ['destru-ravage'],
                        ],
                    ],
                    9 => [
                        [
                            'label' => 'Maîtrise',
                            'stats' => ['PVM' => 2, 'PMM' => 1, 'intel' => 5, 'speed' => 5, 'perception' => 5],
                            'grant' => ['destru-maitrise'],
                        ],
                    ],
                    10 => [
                        [
                            'label' => 'Diaboliste',
                            'stats' => ['intel' => 5],
                            'grant' => ['destru-infernal'],
                        ],
                        [
                            'label' => 'Implorateur infernal',
                            'stats' => ['PMM' => 1],
                            'grant' => ['destru-cataclysme'],
                        ],
                    ],
                ],
            ],
            'Démonologie' => [
                'grant' => ['base-demonologie'],
                'stats' => ['PVM' => 2, 'PMM' => 3, 'social' => 15, 'speed' => 5],
                'levels' => [
                    4 => [
                        [
                            'grant' => ['demono-gangregarde', 'demono-lien'],
                            'stats' => ['PVM' => 2, 'PMM' => 1],
                            'label' => 'Maître des démons',
                        ],
                    ],
                    5 => [
                        [
                            'grant' => ['demono-main-guldan'],
                            'label' => 'Voie de la horde',
                            'stats' => ['social' => 5],
                        ],
                        [
                            'grant' => ['demono-marcheur'],
                            'label' => 'Voie du seigneur',
                            'stats' => ['PVM' => 3],
                        ],
                    ],
                    6 => [
                        [
                            'label' => 'Signature',
                            'stats' => ['PVM' => 2, 'PMM' => 1, 'social' => 5, 'speed' => 5],
                            'grant' => ['demono-traqueffrois'],
                        ],
                    ],
                    7 => [
                        [
                            'label' => 'Inspiration',
                            'stats' => ['PVM' => 2, 'social' => 5],
                            'create' => 1,
                        ],
                    ],
                    8 => [
                        [
                            'label' => 'Voie de l\'implosion',
                            'stats' => ['social' => 5],
                            'grant' => ['demono-implosion'],
                        ],
                        [
                            'label' => 'Voie du siphon',
                            'stats' => ['PVM' => 3],
                            'grant' => ['demono-siphon'],
                        ],
                    ],
                    9 => [
                        [
                            'label' => 'Maîtrise',
                            'stats' => ['PVM' => 2, 'PMM' => 1, 'social' => 5, 'speed' => 5, 'perception' => 5],
                            'grant' => ['demono-maitrise'],
                        ],
                    ],
                    10 => [
                        [
                            'label' => 'Diaboliste',
                            'stats' => ['social' => 5],
                            'grant' => ['demono-tyran'],
                        ],
                        [
                            'label' => 'Moissonneur d\'âmes',
                            'stats' => ['PVM' => 3],
                            'grant' => ['demono-portail'],
                        ],
                    ],
                ],
            ],
        ],
        'stats' => ['PMM' => 2, 'PVM' => 6, 'speed' => 20, 'perception' => 20, 'social' => 10],
        'levels' => [
            1 => [
                [
                    'grant' => ['demoniste-trait', 'demoniste-drain', 'demoniste-serviteur'],
                ],
            ],
            2 => [
                [
                    'stats' => ['PVM' => 1],
                    'create' => 1,
                ],
            ],
            3 => [
                [
                    'grant' => ['demoniste-corruption'],
                    'label' => 'Voie de l\'affliction',
                    'stats' => ['PMM' => 1],
                ],
                [
                    'grant' => ['demoniste-pierre-soins'],
                    'label' => 'Voie du pacte',
                    'stats' => ['PVM' => 2],
                ],
            ],
        ],
    ],
    'Évocateur' => [
        'grant' => ['base-evocateur'],
        'specs' => [
            'Augmentation' => [
                'grant' => ['base-augmentation'],
                'stats' => ['PVM' => 2, 'PMM' => 3, 'social' => 15, 'speed' => 5],
                'levels' => [
                    4 => [
                        [
                            'grant' => ['augm-puissance', 'augm-prescience'],
                            'stats' => ['PVM' => 2, 'PMM' => 1],
                            'label' => 'Soutien du Vol noir',
                        ],
                    ],
                    5 => [
                        [
                            'grant' => ['augm-ecailles'],
                            'label' => 'Voie de la terre',
                            'stats' => ['PVM' => 3],
                        ],
                        [
                            'grant' => ['augm-souffle'],
                            'label' => 'Voie des Aspects',
                            'stats' => ['intel' => 5],
                        ],
                    ],
                    6 => [
                        [
                            'label' => 'Signature',
                            'stats' => ['PVM' => 2, 'PMM' => 1, 'social' => 5, 'speed' => 5],
                            'grant' => ['augm-soulevement'],
                        ],
                    ],
                    7 => [
                        [
                            'label' => 'Inspiration',
                            'stats' => ['PVM' => 2, 'social' => 5],
                            'create' => 1,
                        ],
                    ],
                    8 => [
                        [
                            'label' => 'Voie de l\'ébène',
                            'stats' => ['social' => 5],
                            'grant' => ['augm-ebene'],
                        ],
                        [
                            'label' => 'Voie du temps',
                            'stats' => ['PMM' => 1],
                            'grant' => ['augm-saut-temporel'],
                        ],
                    ],
                    9 => [
                        [
                            'label' => 'Maîtrise',
                            'stats' => ['PVM' => 2, 'PMM' => 1, 'social' => 5, 'speed' => 5, 'perception' => 5],
                            'grant' => ['augm-maitrise'],
                        ],
                    ],
                    10 => [
                        [
                            'label' => 'Commandant des écailles',
                            'stats' => ['social' => 5],
                            'grant' => ['augm-souffle-profond'],
                        ],
                        [
                            'label' => 'Gardien chronologique',
                            'stats' => ['PMM' => 1],
                            'grant' => ['augm-miroir-destin'],
                        ],
                    ],
                ],
            ],
            'Dévastation' => [
                'grant' => ['base-devastation-evocateur'],
                'stats' => ['PVM' => 2, 'PMM' => 3, 'intel' => 15, 'speed' => 5],
                'levels' => [
                    4 => [
                        [
                            'grant' => ['devev-eternite', 'devev-vol'],
                            'stats' => ['PVM' => 2, 'PMM' => 1],
                            'label' => 'Fureur draconique',
                        ],
                    ],
                    5 => [
                        [
                            'grant' => ['devev-bucher'],
                            'label' => 'Voie du dragon rouge',
                            'stats' => ['intel' => 5],
                        ],
                        [
                            'grant' => ['devev-rage'],
                            'label' => 'Voie de la fureur',
                            'stats' => ['speed' => 5],
                        ],
                    ],
                    6 => [
                        [
                            'label' => 'Signature',
                            'stats' => ['PVM' => 2, 'PMM' => 1, 'intel' => 5, 'speed' => 5],
                            'grant' => ['devev-etoile'],
                        ],
                    ],
                    7 => [
                        [
                            'label' => 'Inspiration',
                            'stats' => ['PVM' => 2, 'intel' => 5],
                            'create' => 1,
                        ],
                    ],
                    8 => [
                        [
                            'label' => 'Voie de la tempête de feu',
                            'stats' => ['intel' => 5],
                            'grant' => ['devev-tempete-feu'],
                        ],
                        [
                            'label' => 'Voie de l\'obsidienne',
                            'stats' => ['PVM' => 3],
                            'grant' => ['devev-ecailles-obsidienne'],
                        ],
                    ],
                    9 => [
                        [
                            'label' => 'Maîtrise',
                            'stats' => ['PVM' => 2, 'PMM' => 1, 'intel' => 5, 'speed' => 5, 'perception' => 5],
                            'grant' => ['devev-maitrise'],
                        ],
                    ],
                    10 => [
                        [
                            'label' => 'Commandant des écailles',
                            'stats' => ['intel' => 5],
                            'grant' => ['devev-souffle-massif'],
                        ],
                        [
                            'label' => 'Modeleur de flammes',
                            'stats' => ['PMM' => 1],
                            'grant' => ['devev-feu-maitrise'],
                        ],
                    ],
                ],
            ],
            'Préservation' => [
                'grant' => ['base-preservation'],
                'stats' => ['PVM' => 2, 'PMM' => 3, 'intel' => 15, 'speed' => 5],
                'levels' => [
                    4 => [
                        [
                            'grant' => ['presev-souffle-reve', 'presev-echo'],
                            'stats' => ['PVM' => 2, 'PMM' => 1],
                            'label' => 'Gardien du Rêve',
                        ],
                    ],
                    5 => [
                        [
                            'grant' => ['presev-floraison'],
                            'label' => 'Voie du rêve',
                            'stats' => ['PMM' => 1],
                        ],
                        [
                            'grant' => ['presev-envol'],
                            'label' => 'Voie du temps',
                            'stats' => ['social' => 5],
                        ],
                    ],
                    6 => [
                        [
                            'label' => 'Signature',
                            'stats' => ['PVM' => 2, 'PMM' => 1, 'intel' => 5, 'speed' => 5],
                            'grant' => ['presev-reversion'],
                        ],
                    ],
                    7 => [
                        [
                            'label' => 'Inspiration',
                            'stats' => ['PVM' => 2, 'intel' => 5],
                            'create' => 1,
                        ],
                    ],
                    8 => [
                        [
                            'label' => 'Voie de l\'anomalie',
                            'stats' => ['intel' => 5],
                            'grant' => ['presev-anomalie'],
                        ],
                        [
                            'label' => 'Voie de la dilatation',
                            'stats' => ['PMM' => 1],
                            'grant' => ['presev-dilatation'],
                        ],
                    ],
                    9 => [
                        [
                            'label' => 'Maîtrise',
                            'stats' => ['PVM' => 2, 'PMM' => 1, 'intel' => 5, 'speed' => 5, 'perception' => 5],
                            'grant' => ['presev-maitrise'],
                        ],
                    ],
                    10 => [
                        [
                            'label' => 'Gardien chronologique',
                            'stats' => ['intel' => 5],
                            'grant' => ['presev-stase'],
                        ],
                        [
                            'label' => 'Modeleur de flammes',
                            'stats' => ['PMM' => 1],
                            'grant' => ['presev-engloutir'],
                        ],
                    ],
                ],
            ],
        ],
        'stats' => ['PMM' => 2, 'PVM' => 7, 'speed' => 20, 'perception' => 20, 'social' => 5],
        'levels' => [
            1 => [
                [
                    'grant' => ['evocateur-souffle', 'evocateur-emeraude', 'evocateur-heritage'],
                ],
            ],
            2 => [
                [
                    'stats' => ['PVM' => 1],
                    'create' => 1,
                ],
            ],
            3 => [
                [
                    'grant' => ['evocateur-desintegration'],
                    'label' => 'Voie de la dévastation',
                    'stats' => ['PMM' => 1],
                ],
                [
                    'grant' => ['evocateur-rembobinage'],
                    'label' => 'Voie de la préservation',
                    'stats' => ['PVM' => 1],
                ],
            ],
        ],
    ],
    'Chasseur de démons' => [
        'grant' => ['base-dh'],
        'specs' => [
            'Dévoreur' => [
                'grant' => ['base-devoreur'],
                'stats' => ['PVM' => 2, 'PMM' => 3, 'intel' => 15, 'speed' => 5],
                'levels' => [
                    4 => [
                        [
                            'grant' => ['devo-moisson', 'devo-faim'],
                            'stats' => ['PVM' => 2, 'PMM' => 1],
                            'label' => 'Dévoreur d\'âmes',
                        ],
                    ],
                    5 => [
                        [
                            'grant' => ['devo-rayon'],
                            'label' => 'Voie du Vide',
                            'stats' => ['intel' => 5],
                        ],
                        [
                            'grant' => ['devo-etoile'],
                            'label' => 'Voie de l\'effondrement',
                            'stats' => ['speed' => 5],
                        ],
                    ],
                    6 => [
                        [
                            'label' => 'Signature',
                            'stats' => ['PVM' => 2, 'PMM' => 1, 'intel' => 5, 'speed' => 5],
                            'grant' => ['devo-consumer'],
                        ],
                    ],
                    7 => [
                        [
                            'label' => 'Inspiration',
                            'stats' => ['PVM' => 2, 'intel' => 5],
                            'create' => 1,
                        ],
                    ],
                    8 => [
                        [
                            'label' => 'Voie de la voracité',
                            'stats' => ['intel' => 5],
                            'grant' => ['devo-voracite'],
                        ],
                        [
                            'label' => 'Voie du glissement',
                            'stats' => ['speed' => 5],
                            'grant' => ['devo-pas-vide'],
                        ],
                    ],
                    9 => [
                        [
                            'label' => 'Maîtrise',
                            'stats' => ['PVM' => 2, 'PMM' => 1, 'intel' => 5, 'speed' => 5, 'perception' => 5],
                            'grant' => ['devo-maitrise'],
                        ],
                    ],
                    10 => [
                        [
                            'label' => 'Annihilateur',
                            'stats' => ['intel' => 5],
                            'grant' => ['devo-annihilation'],
                        ],
                        [
                            'label' => 'Marqué par le Vide',
                            'stats' => ['speed' => 5],
                            'grant' => ['devo-metamorphose-vide'],
                        ],
                    ],
                ],
            ],
            'Vengeance' => [
                'grant' => ['base-vengeance'],
                'stats' => ['PVM' => 8, 'PCM' => 2, 'strength' => 10, 'speed' => 5],
                'levels' => [
                    4 => [
                        [
                            'grant' => ['veng-pointes', 'veng-immolation'],
                            'stats' => ['PVM' => 4, 'PCM' => 1],
                            'label' => 'Geôlier gangrené',
                        ],
                    ],
                    5 => [
                        [
                            'grant' => ['veng-marque'],
                            'label' => 'Voie de la marque',
                            'stats' => ['strength' => 5],
                        ],
                        [
                            'grant' => ['veng-tenebres'],
                            'label' => 'Voie des ténèbres',
                            'stats' => ['PVM' => 3],
                        ],
                    ],
                    6 => [
                        [
                            'label' => 'Signature',
                            'stats' => ['PVM' => 4, 'PCM' => 1, 'strength' => 5, 'speed' => 5],
                            'grant' => ['veng-division'],
                        ],
                    ],
                    7 => [
                        [
                            'label' => 'Inspiration',
                            'stats' => ['PVM' => 3, 'strength' => 5],
                            'create' => 1,
                        ],
                    ],
                    8 => [
                        [
                            'label' => 'Voie de la dévastation gangrenée',
                            'stats' => ['strength' => 5],
                            'grant' => ['veng-devastation'],
                        ],
                        [
                            'label' => 'Voie des chaînes',
                            'stats' => ['PVM' => 3],
                            'grant' => ['veng-sigil-chaines'],
                        ],
                    ],
                    9 => [
                        [
                            'label' => 'Maîtrise',
                            'stats' => ['PVM' => 4, 'PCM' => 1, 'strength' => 5, 'speed' => 5, 'perception' => 5],
                            'grant' => ['veng-maitrise'],
                        ],
                    ],
                    10 => [
                        [
                            'label' => 'Saccageur aldrachi',
                            'stats' => ['strength' => 5],
                            'grant' => ['veng-glaive-saccageur'],
                        ],
                        [
                            'label' => 'Marqué par le gangrefeu',
                            'stats' => ['PVM' => 3],
                            'grant' => ['veng-forme-gardien'],
                        ],
                    ],
                ],
            ],
            'Dévastation' => [
                'grant' => ['base-devastation-dh'],
                'stats' => ['PVM' => 3, 'PCM' => 3, 'strength' => 15, 'speed' => 15],
                'levels' => [
                    4 => [
                        [
                            'grant' => ['deva-dh-rayon', 'deva-dh-flou'],
                            'stats' => ['PVM' => 3, 'PCM' => 1],
                            'label' => 'Illidari',
                        ],
                    ],
                    5 => [
                        [
                            'grant' => ['deva-dh-danse'],
                            'label' => 'Voie des lames',
                            'stats' => ['speed' => 5],
                        ],
                        [
                            'grant' => ['deva-dh-nova'],
                            'label' => 'Voie du démon',
                            'stats' => ['PVM' => 2],
                        ],
                    ],
                    6 => [
                        [
                            'label' => 'Signature',
                            'stats' => ['PVM' => 3, 'PCM' => 1, 'strength' => 5, 'speed' => 10],
                            'grant' => ['deva-dh-rupture'],
                        ],
                    ],
                    7 => [
                        [
                            'label' => 'Inspiration',
                            'stats' => ['PVM' => 2, 'strength' => 5],
                            'create' => 1,
                        ],
                    ],
                    8 => [
                        [
                            'label' => 'Voie de la traque',
                            'stats' => ['strength' => 5],
                            'grant' => ['deva-dh-traque'],
                        ],
                        [
                            'label' => 'Voie de la retraite',
                            'stats' => ['speed' => 5],
                            'grant' => ['deva-dh-retraite'],
                        ],
                    ],
                    9 => [
                        [
                            'label' => 'Maîtrise',
                            'stats' => ['PVM' => 3, 'PCM' => 1, 'strength' => 5, 'speed' => 5, 'perception' => 5],
                            'grant' => ['deva-dh-maitrise'],
                        ],
                    ],
                    10 => [
                        [
                            'label' => 'Saccageur aldrachi',
                            'stats' => ['strength' => 5],
                            'grant' => ['deva-dh-tempete-glaives'],
                        ],
                        [
                            'label' => 'Marqué par le gangrefeu',
                            'stats' => ['speed' => 5],
                            'grant' => ['deva-dh-demon-interieur'],
                        ],
                    ],
                ],
            ],
        ],
        'stats' => ['PCM' => 2, 'PVM' => 8, 'speed' => 20, 'perception' => 25],
        'levels' => [
            1 => [
                [
                    'grant' => ['dh-ruee', 'dh-vision-spectrale'],
                ],
            ],
            2 => [
                [
                    'stats' => ['PVM' => 2],
                    'create' => 1,
                ],
            ],
            3 => [
                [
                    'grant' => ['dh-sigil-silence'],
                    'label' => 'Voie de la vengeance',
                    'stats' => ['PVM' => 2],
                ],
                [
                    'grant' => ['dh-metamorphose'],
                    'label' => 'Voie de la dévastation',
                    'stats' => ['PCM' => 1],
                ],
            ],
        ],
    ],
    'Chevalier de la mort' => [
        'grant' => ['base-dk'],
        'specs' => [
            'Sang' => [
                'grant' => ['base-sang'],
                'stats' => ['PVM' => 8, 'PCM' => 2, 'strength' => 10],
                'levels' => [
                    4 => [
                        [
                            'grant' => ['sang-coeur', 'sang-bouclier'],
                            'stats' => ['PVM' => 4, 'PCM' => 1],
                            'label' => 'Seigneur du sang',
                        ],
                    ],
                    5 => [
                        [
                            'grant' => ['sang-connexion'],
                            'label' => 'Voie des runes',
                            'stats' => ['PVM' => 3],
                        ],
                        [
                            'grant' => ['sang-vampirique'],
                            'label' => 'Voie du vampire',
                            'stats' => ['strength' => 5],
                        ],
                    ],
                    6 => [
                        [
                            'label' => 'Signature',
                            'stats' => ['PVM' => 4, 'PCM' => 1, 'strength' => 5],
                            'grant' => ['sang-moelle'],
                        ],
                    ],
                    7 => [
                        [
                            'label' => 'Inspiration',
                            'stats' => ['PVM' => 3, 'strength' => 5],
                            'create' => 1,
                        ],
                    ],
                    8 => [
                        [
                            'label' => 'Voie de l\'arme dansante',
                            'stats' => ['strength' => 5],
                            'grant' => ['sang-arme-dansante'],
                        ],
                        [
                            'label' => 'Voie de Fielsang',
                            'stats' => ['PVM' => 3],
                            'grant' => ['sang-poigne-fielsang'],
                        ],
                    ],
                    9 => [
                        [
                            'label' => 'Maîtrise',
                            'stats' => ['PVM' => 4, 'PCM' => 1, 'strength' => 5, 'speed' => 5, 'perception' => 5],
                            'grant' => ['sang-maitrise'],
                        ],
                    ],
                    10 => [
                        [
                            'label' => 'San\'layn',
                            'stats' => ['strength' => 5],
                            'grant' => ['sang-etreinte'],
                        ],
                        [
                            'label' => 'Porte-mort',
                            'stats' => ['PVM' => 3],
                            'grant' => ['sang-faucheuse'],
                        ],
                    ],
                ],
            ],
            'Givre' => [
                'grant' => ['base-givre-dk'],
                'stats' => ['PVM' => 3, 'PCM' => 3, 'strength' => 15, 'speed' => 5],
                'levels' => [
                    4 => [
                        [
                            'grant' => ['givre-dk-rafale', 'givre-dk-machine'],
                            'stats' => ['PVM' => 3, 'PCM' => 1],
                            'label' => 'Faucheur glacial',
                        ],
                    ],
                    5 => [
                        [
                            'grant' => ['givre-dk-chaines'],
                            'label' => 'Voie de la banquise',
                            'stats' => ['PVM' => 2],
                        ],
                        [
                            'grant' => ['givre-dk-pilier'],
                            'label' => 'Voie de la rune',
                            'stats' => ['strength' => 5],
                        ],
                    ],
                    6 => [
                        [
                            'label' => 'Signature',
                            'stats' => ['PVM' => 3, 'PCM' => 1, 'strength' => 5, 'speed' => 5],
                            'grant' => ['givre-dk-frappe-givre'],
                        ],
                    ],
                    7 => [
                        [
                            'label' => 'Inspiration',
                            'stats' => ['PVM' => 2, 'strength' => 5],
                            'create' => 1,
                        ],
                    ],
                    8 => [
                        [
                            'label' => 'Voie de l\'hiver',
                            'stats' => ['strength' => 5],
                            'grant' => ['givre-dk-hiver'],
                        ],
                        [
                            'label' => 'Voie du renforcement',
                            'stats' => ['speed' => 5],
                            'grant' => ['givre-dk-arme-runique'],
                        ],
                    ],
                    9 => [
                        [
                            'label' => 'Maîtrise',
                            'stats' => ['PVM' => 3, 'PCM' => 1, 'strength' => 5, 'speed' => 5, 'perception' => 5],
                            'grant' => ['givre-dk-maitrise'],
                        ],
                    ],
                    10 => [
                        [
                            'label' => 'Porte-mort',
                            'stats' => ['strength' => 5],
                            'grant' => ['givre-dk-sindragosa'],
                        ],
                        [
                            'label' => 'Cavalier de l\'Apocalypse',
                            'stats' => ['speed' => 5],
                            'grant' => ['givre-dk-cavaliers'],
                        ],
                    ],
                ],
            ],
            'Impie' => [
                'grant' => ['base-impie'],
                'stats' => ['PVM' => 3, 'PMM' => 3, 'intel' => 15, 'speed' => 5],
                'levels' => [
                    4 => [
                        [
                            'grant' => ['impie-goule', 'impie-plaies'],
                            'stats' => ['PVM' => 3, 'PMM' => 1],
                            'label' => 'Maître de la peste',
                        ],
                    ],
                    5 => [
                        [
                            'grant' => ['impie-fleau'],
                            'label' => 'Voie de la peste',
                            'stats' => ['intel' => 5],
                        ],
                        [
                            'grant' => ['impie-armee'],
                            'label' => 'Voie de la légion',
                            'stats' => ['social' => 5],
                        ],
                    ],
                    6 => [
                        [
                            'label' => 'Signature',
                            'stats' => ['PVM' => 3, 'PMM' => 1, 'intel' => 5, 'speed' => 5],
                            'grant' => ['impie-epidemie'],
                        ],
                    ],
                    7 => [
                        [
                            'label' => 'Inspiration',
                            'stats' => ['PVM' => 2, 'intel' => 5],
                            'create' => 1,
                        ],
                    ],
                    8 => [
                        [
                            'label' => 'Voie de l\'apocalypse',
                            'stats' => ['intel' => 5],
                            'grant' => ['impie-apocalypse'],
                        ],
                        [
                            'label' => 'Voie de la transformation',
                            'stats' => ['PVM' => 3],
                            'grant' => ['impie-transformation'],
                        ],
                    ],
                    9 => [
                        [
                            'label' => 'Maîtrise',
                            'stats' => ['PVM' => 3, 'PMM' => 1, 'intel' => 5, 'speed' => 5, 'perception' => 5],
                            'grant' => ['impie-maitrise'],
                        ],
                    ],
                    10 => [
                        [
                            'label' => 'San\'layn',
                            'stats' => ['intel' => 5],
                            'grant' => ['impie-essaim'],
                        ],
                        [
                            'label' => 'Cavalier de l\'Apocalypse',
                            'stats' => ['PVM' => 3],
                            'grant' => ['impie-chevauchee'],
                        ],
                    ],
                ],
            ],
        ],
        'stats' => ['PCM' => 1, 'PMM' => 1, 'PVM' => 10, 'speed' => 20, 'perception' => 20],
        'levels' => [
            1 => [
                [
                    'grant' => ['dk-poigne', 'dk-voile-mortel', 'dk-tenacite'],
                ],
            ],
            2 => [
                [
                    'stats' => ['PVM' => 2],
                    'create' => 1,
                ],
            ],
            3 => [
                [
                    'grant' => ['dk-frappe-mort'],
                    'label' => 'Voie du sang',
                    'stats' => ['PVM' => 2],
                ],
                [
                    'grant' => ['dk-mort-decomposition'],
                    'label' => 'Voie du fléau',
                    'stats' => ['PMM' => 1],
                ],
            ],
        ],
    ],
];
