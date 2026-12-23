<?php

namespace App\DataClass;

/**
 * Icons of races, classes and specs (French names of the rules, data/rules/ or the MJ's Rules screen),
 * files from the Wowhead CDN saved in public/wow/. A name the MJ adds without an icon falls back to the next level
 * (spec → class → race → question mark).
 */
final class WowIcons
{
    public const RACES = [
        'Humain' => 'race_human_male', 'Nain' => 'race_dwarf_male', 'Elfe de la nuit' => 'race_nightelf_male',
        'Gnome' => 'race_gnome_male', 'Draeneï' => 'race_draenei_male', 'Worgen' => 'race_worgen_male',
        'Nain Sombrefer' => 'race_darkirondwarf_male', 'Kultirassien' => 'race_kultiran_male',
        'Draeneï sancteforge' => 'race_lightforgeddraenei_male', 'Mécagnome' => 'race_mechagnome_male',
        'Elfe du Vide' => 'race_voidelf_male', 'Orc' => 'race_orc_male', 'Mort-vivant' => 'race_scourge_male',
        'Tauren' => 'race_tauren_male', 'Troll' => 'race_troll_male', 'Elfe de sang' => 'race_bloodelf_male',
        'Gobelin' => 'race_goblin_male', 'Tauren de Haut-Roc' => 'race_highmountaintauren_male',
        "Orc mag'har" => 'race_magharorc_male', 'Sacrenuit' => 'race_nightborne_male', 'Vulpérin' => 'race_vulpera_male',
        'Troll zandalari' => 'race_zandalaritroll_male', 'Pandaren' => 'race_pandaren_male',
        'Dracthyr' => 'race_dracthyr_male', 'Terrestre' => 'race_earthendwarf_male', 'Haranir' => 'race_harronir_male',
    ];

    public const CLASSES = [
        'Guerrier' => 'classicon_warrior', 'Paladin' => 'classicon_paladin', 'Chasseur' => 'classicon_hunter',
        'Voleur' => 'classicon_rogue', 'Prêtre' => 'classicon_priest', 'Chevalier de la mort' => 'classicon_deathknight',
        'Chaman' => 'classicon_shaman', 'Mage' => 'classicon_mage', 'Démoniste' => 'classicon_warlock',
        'Moine' => 'classicon_monk', 'Druide' => 'classicon_druid', 'Chasseur de démons' => 'classicon_demonhunter',
        'Évocateur' => 'classicon_evoker',
    ];

    /** "Class/Spec": Givre or Protection are not the same icon for every class */
    public const SPECS = [
        'Chaman/Élémentaire' => 'spell_nature_lightning', 'Chaman/Amélioration' => 'spell_shaman_improvedstormstrike',
        'Chaman/Restauration' => 'spell_nature_magicimmunity',
        'Chasseur/Maîtrise des bêtes' => 'ability_hunter_bestialdiscipline', 'Chasseur/Précision' => 'ability_hunter_focusedaim',
        'Chasseur/Survie' => 'ability_hunter_camouflage',
        'Chasseur de démons/Dévastation' => 'ability_demonhunter_specdps', 'Chasseur de démons/Vengeance' => 'ability_demonhunter_spectank',
        'Chasseur de démons/Dévoreur' => 'spell_shadow_soulgem',
        'Chevalier de la mort/Sang' => 'spell_deathknight_bloodpresence', 'Chevalier de la mort/Givre' => 'spell_deathknight_frostpresence',
        'Chevalier de la mort/Impie' => 'spell_deathknight_unholypresence',
        'Druide/Équilibre' => 'spell_nature_starfall', 'Druide/Farouche' => 'ability_druid_catform',
        'Druide/Gardien' => 'ability_racial_bearform', 'Druide/Restauration' => 'spell_nature_healingtouch',
        'Démoniste/Affliction' => 'spell_shadow_deathcoil', 'Démoniste/Démonologie' => 'spell_shadow_metamorphosis',
        'Démoniste/Destruction' => 'spell_shadow_rainoffire',
        'Guerrier/Armes' => 'ability_warrior_savageblow', 'Guerrier/Fureur' => 'ability_warrior_innerrage',
        'Guerrier/Protection' => 'ability_warrior_defensivestance',
        'Mage/Arcanes' => 'spell_holy_magicalsentry', 'Mage/Feu' => 'spell_fire_firebolt02', 'Mage/Givre' => 'spell_frost_frostbolt02',
        'Moine/Maître brasseur' => 'spell_monk_brewmaster_spec', 'Moine/Tisse-brume' => 'spell_monk_mistweaver_spec',
        'Moine/Marche-vent' => 'spell_monk_windwalker_spec',
        'Paladin/Sacré' => 'spell_holy_holybolt', 'Paladin/Protection' => 'ability_paladin_shieldofthetemplar',
        'Paladin/Vindicte' => 'spell_holy_auraoflight',
        'Prêtre/Discipline' => 'spell_holy_powerwordshield', 'Prêtre/Sacré' => 'spell_holy_guardianspirit',
        'Prêtre/Ombre' => 'spell_shadow_shadowwordpain',
        'Voleur/Assassinat' => 'ability_rogue_deadlybrew', 'Voleur/Hors-la-loi' => 'ability_rogue_waylay',
        'Voleur/Finesse' => 'ability_stealth',
        'Évocateur/Dévastation' => 'classicon_evoker_devastation', 'Évocateur/Préservation' => 'classicon_evoker_preservation',
        'Évocateur/Augmentation' => 'classicon_evoker_augmentation',
    ];

    /** Professions, the select of the sheet (PlayerEditType) */
    public const JOBS = [
        'Alchimie' => 'trade_alchemy', 'Archéologie' => 'trade_archaeology', 'Calligraphie' => 'inv_inscription_tradeskill01',
        'Couture' => 'trade_tailoring', 'Cuisine' => 'inv_misc_food_15', 'Dépeçage' => 'inv_misc_pelt_wolf_01',
        'Enchantement' => 'trade_engraving', 'Forge' => 'trade_blacksmithing', 'Herboristerie' => 'trade_herbalism',
        'Ingénierie' => 'trade_engineering', 'Joaillerie' => 'inv_misc_gem_01', 'Minage' => 'trade_mining',
        'Pêche' => 'trade_fishing', 'Secourisme' => 'spell_holy_sealofsacrifice', 'Travail du cuir' => 'trade_leatherworking',
    ];

    public const UNKNOWN = 'inv_misc_questionmark';

    /** PNJ pictures the MJ picks from (PNJType), by family */
    public const PNJS = [
        'Humanoïdes' => [
            'Humain' => 'inv_misc_head_human_01', 'Elfe' => 'inv_misc_head_elf_01', 'Nain' => 'inv_misc_head_dwarf_01',
            'Gnome' => 'inv_misc_head_gnome_01', 'Orc' => 'inv_misc_head_orc_01', 'Troll' => 'inv_misc_head_troll_01',
            'Tauren' => 'inv_misc_head_tauren_01', 'Gobelin' => 'race_goblin_male', 'Kobold' => 'inv_misc_head_kobold_01',
            'Murloc' => 'inv_misc_head_murloc_01', 'Gnoll' => 'inv_misc_head_gnoll_01', 'Centaure' => 'inv_misc_head_centaur_01',
            'Nérubien' => 'inv_misc_head_nerubian_01', 'Bandit' => 'ability_rogue_disguise', 'Soldat' => 'ability_warrior_battleshout',
            'Prêtre' => 'spell_holy_prayerofhealing', 'Dracthyr' => 'race_dracthyr_male',
        ],
        'Bêtes' => [
            'Loup' => 'ability_hunter_pet_wolf', 'Ours' => 'ability_hunter_pet_bear', 'Araignée' => 'ability_hunter_pet_spider',
            'Raptor' => 'ability_hunter_pet_raptor', 'Chauve-souris' => 'ability_hunter_pet_bat', 'Sanglier' => 'ability_hunter_pet_boar',
            'Félin' => 'ability_hunter_pet_cat', 'Crabe' => 'ability_hunter_pet_crab', 'Scorpide' => 'ability_hunter_pet_scorpid',
            'Hibou' => 'ability_hunter_pet_owl', 'Vautour' => 'ability_hunter_pet_vulture', 'Hyène' => 'ability_hunter_pet_hyena',
            'Gorille' => 'ability_hunter_pet_gorilla', 'Guêpe' => 'ability_hunter_pet_wasp', 'Ravageur' => 'ability_hunter_pet_ravager',
            'Faucon-dragon' => 'ability_hunter_pet_dragonhawk',
        ],
        'Dragons' => [
            'Dragon noir' => 'inv_misc_head_dragon_black', 'Dragon rouge' => 'inv_misc_head_dragon_red',
            'Dragon bleu' => 'inv_misc_head_dragon_blue', 'Dragon vert' => 'inv_misc_head_dragon_green',
            'Dragon bronze' => 'inv_misc_head_dragon_bronze', 'Dragon' => 'inv_misc_head_dragon_01', 'Proto-drake' => 'ability_mount_drake_proto',
        ],
        'Démons' => [
            'Diablotin' => 'spell_shadow_summonimp', 'Chasseur corrompu' => 'spell_shadow_summonfelhunter',
            'Marcheur du Vide' => 'spell_shadow_summonvoidwalker', 'Succube' => 'spell_shadow_summonsuccubus',
            'Infernal' => 'spell_shadow_summoninfernal', 'Gangregarde' => 'spell_shadow_summonfelguard',
        ],
        'Élémentaires' => [
            'Feu' => 'spell_fire_elemental_totem', 'Eau' => 'spell_frost_summonwaterelemental',
            'Terre' => 'spell_nature_earthelemental_totem', 'Air' => 'spell_nature_elementalabsorption', 'Seigneur du feu' => 'achievement_boss_ragnaros',
        ],
        'Morts-vivants' => [
            'Mort-vivant' => 'inv_misc_head_undead_01', 'Squelette' => 'inv_misc_bone_humanskull_01',
            'Goule' => 'spell_shadow_raisedead', 'Spectre' => 'spell_shadow_shadowfiend',
        ],
        'Monstres' => [
            'Monstre' => 'inv_misc_monsterhead_01', 'Monstre (2)' => 'inv_misc_monsterhead_02',
            'Monstre (3)' => 'inv_misc_monsterhead_03', 'Monstre (4)' => 'inv_misc_monsterhead_04', 'Inconnu' => 'inv_misc_questionmark',
        ],
    ];
    public const PNJ_DEFAULT = 'inv_misc_monsterhead_01';

    /** Words of a monster's name → its icon, first match wins (data/dragonflight.php, bestiary import) */
    private const PNJ_WORDS = [
        'esprit|écho|feu follet|hurleur|ancêtre' => 'spell_shadow_shadowfiend',
        'funéraire|squelette' => 'inv_misc_bone_humanskull_01',
        'proto-drake|chronodrake' => 'ability_mount_drake_proto',
        'agent' => 'ability_rogue_disguise',
        'infini|chronikar' => 'inv_misc_head_dragon_bronze',
        'wyrm de mana|azur' => 'inv_misc_head_dragon_blue',
        'dragonide|hydre' => 'inv_misc_head_dragon_black',
        'dragonnet|wyrm|dragon' => 'inv_misc_head_dragon_01',
        'dracthyr|évocateur' => 'race_dracthyr_male',
        'gobelin' => 'race_goblin_male',
        'gorloc' => 'inv_misc_head_murloc_01',
        'gnoll|kragg' => 'inv_misc_head_gnoll_01',
        'nokhud|centaure|balakar' => 'inv_misc_head_centaur_01',
        'kurog|tauren' => 'inv_misc_head_tauren_01',
        'niffen' => 'inv_misc_head_kobold_01',
        'sargha' => 'achievement_boss_ragnaros',
        'djaradin' => 'inv_misc_head_orc_01',
        'loup|chien|bakar' => 'ability_hunter_pet_wolf',
        'ours' => 'ability_hunter_pet_bear',
        'argali|mammouth' => 'ability_hunter_pet_boar',
        'lynx|rôdeur' => 'ability_hunter_pet_cat',
        'ohuna' => 'ability_hunter_pet_vulture',
        'corbeau' => 'ability_hunter_pet_owl',
        'crabe|escargot' => 'ability_hunter_pet_crab',
        'rampeur' => 'ability_hunter_pet_spider',
        'scarabée' => 'ability_hunter_pet_scorpid',
        'papillon' => 'ability_hunter_pet_wasp',
        'étincelle|élémentaire de feu|flamme\\b|porte-flamme|pyromancien' => 'spell_fire_elemental_totem',
        'foudre|orage|tempest|erkhart' => 'spell_nature_elementalabsorption',
        'glace|givre|hiver|neige' => 'spell_frost_summonwaterelemental',
        'arcan|anomalie' => 'spell_shadow_summonvoidwalker',
        'magma|obsidienne|basalte|cendres|pierre|golem|titan|rouage|mécanisme|tourelle|écorce' => 'spell_nature_earthelemental_totem',
        'serpent' => 'inv_misc_monsterhead_02',
        'ver\\b|grondeterre' => 'inv_misc_monsterhead_03',
        'ogre' => 'inv_misc_monsterhead_04',
        'mage|mystique|oracle|chaman|initié|acolyte|lieur|invocateur|dompteur' => 'spell_holy_prayerofhealing',
        'cabale|tire-laine|coupe-jarret|assassin|agent|vexmoor' => 'ability_rogue_disguise',
        'exécuteur|garde|champion|lancier|archer|sentinelle|mercenaire|duelliste|brute|seigneur|chef|contremaître' => 'ability_warrior_battleshout',
        'bagarreur|videur' => 'inv_misc_head_human_01',
    ];

    public static function guessPnj(string $name): string
    {
        foreach (self::PNJ_WORDS as $words => $icon) {
            if (preg_match('/\\b(' . $words . ')/iu', $name)) {
                return $icon;
            }
        }
        return self::PNJ_DEFAULT;
    }

    /** Class colors of the game, for borders and glows */
    public const COLORS = [
        'Guerrier' => '#c69b6d', 'Paladin' => '#f48cba', 'Chasseur' => '#aad372', 'Voleur' => '#fff468',
        'Prêtre' => '#ffffff', 'Chevalier de la mort' => '#c41e3a', 'Chaman' => '#0070dd', 'Mage' => '#3fc7eb',
        'Démoniste' => '#8788ee', 'Moine' => '#00ff98', 'Druide' => '#ff7c0a', 'Chasseur de démons' => '#a330c9',
        'Évocateur' => '#33937f',
    ];

    public static function race(?string $race): ?string
    {
        return self::RACES[$race ?? ''] ?? null;
    }

    public static function class(?string $class): ?string
    {
        return self::CLASSES[$class ?? ''] ?? null;
    }

    public static function spec(?string $class, ?string $spec): ?string
    {
        return self::SPECS[$class . '/' . $spec] ?? null;
    }

    public static function job(?string $job): ?string
    {
        return self::JOBS[$job ?? ''] ?? null;
    }

    /** Professions travel as numbers (ChangeRequest values are ints): 0 none, then 1-based in JOBS */
    public static function jobName(int $id): ?string
    {
        return array_keys(self::JOBS)[$id - 1] ?? null;
    }

    public static function jobId(?string $job): int
    {
        return ($i = array_search($job, array_keys(self::JOBS), true)) === false ? 0 : $i + 1;
    }

    /** One file for a single picture of the character (map, fight, chat): spec, else class, else race */
    public static function main(?string $race, ?string $class, ?string $spec): string
    {
        return self::spec($class, $spec) ?? self::class($class) ?? self::race($race) ?? self::UNKNOWN;
    }

    public static function path(string $icon): string
    {
        return '/wow/' . $icon . '.jpg';
    }
}
