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
