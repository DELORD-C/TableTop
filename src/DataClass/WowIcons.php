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

    /** Ability icons the MJ and players pick from (catalog of the rules, sheet), by family: files in public/wow/ */
    public const ABILITIES = [
        'Guerrier' => [
            'ability_warrior_charge', 'ability_warrior_bladestorm', 'ability_warrior_cleave', 'ability_warrior_shieldwall', 'ability_warrior_shieldbash', 'ability_warrior_revenge',
            'ability_warrior_sunder', 'ability_warrior_warcry', 'ability_warrior_rampage', 'ability_warrior_decisivestrike', 'ability_warrior_punishingblow', 'ability_warrior_trauma',
            'ability_warrior_endlessrage', 'ability_warrior_challange', 'ability_warrior_disarm', 'ability_warrior_intervene', 'ability_warrior_shieldreflection', 'ability_warrior_victoryrush',
            'ability_whirlwind', 'ability_thunderclap', 'ability_rogue_ambush', 'ability_warrior_colossussmash', 'ability_heroicleap', 'ability_shockwave',
            'ability_warrior_innerrage', 'ability_warrior_battleshout', 'ability_warrior_savageblow', 'ability_warrior_defensivestance',
        ],
        'Paladin' => [
            'spell_holy_crusaderstrike', 'spell_holy_righteousfury', 'spell_holy_divineshield', 'spell_holy_layonhands', 'spell_holy_sealofmight', 'spell_holy_flashheal',
            'spell_holy_avengersshield', 'spell_holy_blessingofprotection', 'spell_holy_sealofwrath', 'spell_holy_avenginewrath', 'spell_holy_devotionaura', 'spell_holy_retributionaura',
            'spell_holy_fistofjustice', 'spell_holy_divinepurpose', 'ability_paladin_hammeroftherighteous', 'ability_paladin_divinestorm', 'ability_paladin_beaconoflight', 'ability_paladin_judgementofthepure',
            'spell_paladin_lightofdawn', 'spell_holy_innerfire', 'spell_holy_heal02',
            'spell_paladin_templarsverdict',
        ],
        'Chasseur' => [
            'ability_hunter_aimedshot', 'ability_hunter_snipershot', 'ability_hunter_killcommand', 'ability_hunter_beastcall', 'ability_hunter_mendpet', 'ability_hunter_steadyshot',
            'ability_hunter_explosiveshot', 'ability_hunter_chimerashot2', 'ability_hunter_rapidkilling', 'ability_hunter_snaketrap', 'ability_hunter_markedfordeath', 'ability_hunter_beastwithin',
            'ability_hunter_pet_wolf', 'ability_impalingbolt', 'ability_upgrademoonglaive', 'ability_hunter_displacement', 'spell_frost_stun', 'ability_hunter_raptorstrike',
            'ability_hunter_mongoosebite', 'inv_weapon_bow_07', 'inv_weapon_rifle_01', 'ability_trueshot', 'ability_hunter_runningshot',
            'ability_hunter_cobrashot',
        ],
        'Voleur' => [
            'ability_backstab', 'ability_rogue_eviscerate', 'ability_rogue_kidneyshot', 'ability_gouge', 'ability_sap', 'ability_vanish',
            'ability_stealth', 'ability_rogue_sprint', 'ability_rogue_feint', 'ability_rogue_shadowstep', 'ability_rogue_fanofknives', 'ability_rogue_dualweild',
            'ability_rogue_rupture', 'ability_rogue_garrote', 'ability_poisons', 'ability_rogue_deadlybrew', 'ability_rogue_cheatdeath', 'ability_rogue_shadowdance',
            'ability_rogue_disguise', 'ability_rogue_waylay', 'spell_shadow_nethercloak', 'ability_cheapshot', 'ability_rogue_pistolshot', 'ability_rogue_rollthebones',
            'spell_shadow_ritualofsacrifice', 'ability_rogue_shadowstrikes', 'ability_rogue_shadowstrike',
        ],
        'Prêtre' => [
            'spell_holy_powerwordshield', 'spell_holy_renew', 'spell_holy_greaterheal', 'spell_holy_prayerofhealing02', 'spell_holy_guardianspirit', 'spell_holy_penance',
            'spell_holy_holynova', 'spell_holy_dispelmagic', 'spell_holy_wordfortitude', 'spell_shadow_shadowwordpain', 'spell_shadow_unholyfrenzy', 'spell_shadow_siphonmana',
            'spell_shadow_psychicscream', 'spell_shadow_shadowform', 'spell_shadow_requiem', 'spell_shadow_painspike', 'spell_holy_painsupression', 'spell_holy_searinglight',
            'spell_holy_resurrection', 'spell_holy_mindvision', 'spell_holy_holysmite', 'spell_shadow_shadowfiend',
        ],
        'Chevalier de la mort' => [
            'spell_deathknight_deathstrike', 'spell_deathknight_icetouch', 'spell_deathknight_plaguestrike', 'spell_deathknight_bloodboil', 'spell_deathknight_armyofthedead', 'spell_deathknight_strangulate',
            'spell_deathknight_runetap', 'spell_deathknight_explode_ghoul', 'spell_deathknight_empowerruneblade', 'spell_deathknight_frozenruneweapon', 'spell_deathknight_iceboundfortitude', 'spell_shadow_deathcoil',
            'spell_shadow_antimagicshell', 'spell_shadow_raisedead', 'spell_shadow_deathanddecay', 'spell_frost_chainsofice', 'spell_frost_arcticwinds', 'spell_deathknight_classicon',
            'spell_deathknight_bloodpresence', 'spell_deathknight_frostpresence', 'spell_deathknight_unholypresence', 'inv_sword_122', 'spell_deathknight_scourgestrike', 'ability_deathknight_marrowrend',
        ],
        'Chaman' => [
            'spell_nature_lightning', 'spell_nature_chainlightning', 'spell_fire_flameshock', 'spell_nature_earthshock', 'spell_frost_frostshock', 'spell_nature_lightningshield',
            'spell_nature_healingwavegreater', 'spell_nature_healingwavelesser', 'spell_nature_riptide', 'spell_nature_bloodlust', 'spell_nature_earthquake', 'spell_nature_stoneskintotem',
            'spell_nature_tremortotem', 'spell_nature_spiritwolf', 'spell_shaman_lavaburst', 'spell_shaman_improvedstormstrike', 'spell_nature_purge', 'spell_nature_cyclone',
            'spell_nature_windfury', 'spell_shaman_unleashweapon_flame', 'spell_fire_searingtotem', 'spell_nature_manaregentotem', 'spell_nature_magicimmunity',
            'inv_spear_04',
        ],
        'Mage' => [
            'spell_frost_frostbolt02', 'spell_fire_fireball02', 'spell_fire_flamebolt', 'spell_holy_magicalsentry', 'spell_nature_starfall', 'spell_arcane_blast',
            'spell_arcane_arcanetorrent', 'spell_arcane_blink', 'spell_frost_frostnova', 'spell_frost_icestorm', 'spell_frost_glacier', 'spell_frost_frozencore',
            'spell_frost_iceshock', 'spell_fire_sealoffire', 'spell_fire_selfdestruct', 'spell_fire_soulburn', 'spell_nature_polymorph', 'spell_arcane_portaldalaran',
            'spell_arcane_teleportstormwind', 'spell_holy_arcaneintellect', 'spell_magic_lesserinvisibilty', 'spell_frost_frostarmor02', 'spell_arcane_arcane04', 'spell_fire_fire',
            'spell_frost_frostbolt',
            'spell_frost_frostblast',
        ],
        'Démoniste' => [
            'spell_shadow_shadowbolt', 'spell_shadow_curseofsargeras', 'spell_shadow_abominationexplosion', 'spell_shadow_lifedrain02', 'spell_shadow_haunting', 'spell_shadow_possession',
            'spell_shadow_soulleech_3', 'spell_shadow_metamorphosis', 'spell_shadow_rainoffire', 'spell_shadow_deathcoil', 'spell_shadow_scourgebuild', 'spell_fire_immolation',
            'spell_fire_fireball', 'spell_shadow_burningspirit', 'spell_shadow_summonimp', 'spell_shadow_summonfelhunter', 'spell_shadow_summonvoidwalker', 'spell_shadow_summoninfernal',
            'spell_shadow_twilight', 'spell_shadow_curseofmannoroth', 'spell_shadow_unstableaffliction_3', 'spell_shadow_soulgem', 'spell_fire_felflamering', 'ability_warlock_chaosbolt',
            'spell_shadow_demonicfortitude',
            'inv_stone_04',
        ],
        'Moine' => [
            'monk_ability_cherrymanatea', 'ability_monk_roundhousekick', 'ability_monk_jab', 'ability_monk_tigerpalm', 'ability_monk_risingsunkick', 'ability_monk_legsweep',
            'ability_monk_roll', 'ability_monk_flyingdragonkick', 'ability_monk_touchofdeath', 'ability_monk_paralysis', 'ability_monk_dampenharm', 'ability_monk_breathoffire',
            'ability_monk_fortifyingale_new', 'ability_monk_renewingmists', 'ability_monk_soothingmists', 'ability_monk_vivify', 'ability_monk_chiwave', 'ability_monk_expelharm',
            'spell_monk_brewmaster_spec', 'spell_monk_mistweaver_spec', 'spell_monk_windwalker_spec',
        ],
        'Druide' => [
            'spell_nature_starfall', 'spell_nature_wrathv2', 'spell_nature_insectswarm', 'spell_nature_rejuvenation', 'spell_nature_resistnature', 'spell_nature_healingtouch',
            'spell_nature_regeneration', 'spell_nature_tranquility', 'spell_nature_stranglevines', 'spell_nature_thorns', 'spell_nature_ravenform', 'spell_nature_forceofnature',
            'ability_druid_catform', 'ability_racial_bearform', 'ability_druid_travelform', 'ability_druid_mangle2', 'ability_druid_disembowel', 'ability_druid_ferociousbite',
            'ability_druid_maul', 'ability_druid_bash', 'ability_druid_dash', 'ability_druid_flourish', 'ability_druid_treeoflife',
            'spell_shadow_vampiricaura',
        ],
        'Chasseur de démons' => [
            'ability_demonhunter_chaosstrike', 'ability_demonhunter_eyebeam', 'ability_demonhunter_bladedance', 'ability_demonhunter_felrush', 'ability_demonhunter_vengefulretreat', 'ability_demonhunter_immolation',
            'ability_demonhunter_spectralsight', 'ability_demonhunter_throwglaive', 'ability_demonhunter_imprison', 'ability_demonhunter_soulcleave', 'ability_demonhunter_demonspikes', 'ability_demonhunter_sigilofinquisition',
            'ability_demonhunter_fierybrand', 'ability_demonhunter_darkness', 'ability_demonhunter_blur', 'ability_demonhunter_chaosnova', 'ability_demonhunter_specdps', 'ability_demonhunter_spectank',
            'inv_weapon_glave_01', 'spell_shadow_demonform',
        ],
        'Évocateur' => [
            'ability_evoker_livingflame', 'ability_evoker_firebreath', 'ability_evoker_disintegrate', 'ability_evoker_dragonrage', 'ability_evoker_eternitysurge', 'ability_evoker_deepbreath',
            'ability_evoker_azurestrike', 'ability_evoker_pyre', 'ability_evoker_emeraldblossom', 'ability_evoker_dreambreath', 'ability_evoker_spiritbloom', 'ability_evoker_reversion',
            'ability_evoker_rewind', 'ability_evoker_hover', 'ability_evoker_quell', 'ability_evoker_ebonmight', 'ability_evoker_prescience', 'classicon_evoker_devastation',
            'classicon_evoker_preservation', 'classicon_evoker_augmentation',
        ],
        'Armes' => [
            'inv_sword_04', 'inv_sword_27', 'inv_sword_39', 'inv_axe_09', 'inv_axe_04', 'inv_mace_01',
            'inv_hammer_16', 'inv_staff_08', 'inv_staff_13', 'inv_wand_01', 'inv_weapon_shortblade_05', 'inv_spear_06',
            'inv_weapon_bow_07', 'inv_weapon_crossbow_01', 'inv_weapon_rifle_01', 'inv_shield_05', 'inv_shield_06', 'inv_throwingknife_02',
            'inv_throwingaxe_01', 'inv_misc_bomb_04', 'inv_misc_bomb_05', 'ability_throw', 'ability_meleedamage', 'ability_parry',
            'ability_dualwield',
        ],
        'Objets et soins' => [
            'inv_potion_51', 'inv_potion_54', 'inv_potion_93', 'inv_potion_137', 'inv_potion_23', 'inv_misc_bandage_15',
            'inv_misc_food_15', 'inv_drink_05', 'inv_misc_bag_08', 'inv_misc_coin_01', 'inv_misc_key_03', 'inv_misc_book_09',
            'inv_scroll_03', 'inv_misc_rune_01', 'inv_misc_orb_01', 'inv_misc_gem_01', 'inv_jewelry_ring_03', 'inv_jewelry_necklace_07',
            'inv_misc_head_dragon_01', 'inv_misc_bone_humanskull_01', 'inv_misc_map_01', 'inv_misc_spyglass_03', 'inv_torch_lit',
        ],
        'Éléments et magie' => [
            'spell_fire_fire', 'spell_fire_firearmor', 'spell_fire_incinerate', 'spell_frost_frostward', 'spell_frost_iceclaw', 'spell_nature_lightningoverload',
            'spell_nature_cyclone', 'spell_nature_earthbind', 'spell_nature_protectionformnature', 'spell_arcane_arcane01', 'spell_arcane_arcane02', 'spell_arcane_starfire',
            'spell_shadow_shadowward', 'spell_shadow_darksummoning', 'spell_shadow_charm', 'spell_shadow_gathershadows', 'spell_holy_holybolt', 'spell_holy_surgeoflight',
            'spell_holy_powerinfusion', 'spell_holy_sealofsacrifice', 'spell_nature_sleep', 'spell_nature_slow', 'spell_nature_invisibilty', 'spell_magic_magearmor',
            'spell_nature_astralrecal',
        ],
        'Postures et combat' => [
            'ability_defend', 'ability_warrior_defensivestance', 'ability_racial_bloodrage', 'ability_racial_shadowmeld', 'ability_racial_cannibalize', 'ability_golemthunderclap',
            'ability_kick', 'ability_dualwieldspecialization', 'ability_criticalstrike', 'ability_searingarrow', 'ability_tracking', 'ability_eyeoftheowl',
            'ability_hunter_pathfinding', 'ability_mount_ridinghorse', 'ability_rogue_sprint', 'spell_nature_swiftness', 'ability_warstomp', 'achievement_bg_winwsg',
            'inv_banner_01', 'ability_hunter_camouflage', 'ability_ambush', 'spell_misc_drink',
        ],
        'Races' => [
            'inv_enchant_shardbrilliantsmall', 'spell_shadow_unholystrength', 'inv_enchant_essenceeternallarge', 'ability_rogue_trip', 'inv_helmet_21', 'spell_holy_holyprotection',
            'ability_racial_darkflight', 'ability_racial_fireblood', 'ability_racial_childofthesea', 'ability_racial_haymaker', 'ability_racial_finalverdict', 'inv_misc_gear_01',
            'ability_repair', 'ability_racial_spatialrift', 'inv_helmet_23', 'racial_orc_berserkerstrength', 'spell_shadow_demonbreath', 'spell_nature_unyeildingstamina',
            'spell_nature_regenerate', 'racial_troll_berserk', 'ability_racial_rocketbarrage', 'ability_racial_bullrush', 'ability_racial_ancestralcall', 'ability_racial_nosefortrouble',
            'ability_racial_bagoftricks', 'ability_racial_pterrordaxswoop', 'ability_racial_regeneratin', 'ability_racial_tailswipe', 'inv_misc_herb_01',
        ],
    ];

    /** The icon if it is one of ABILITIES, else none (an ability's icon comes from a form) */
    public static function ability(?string $icon): ?string
    {
        return $icon && \in_array($icon, array_merge(...array_values(self::ABILITIES)), true) ? $icon : null;
    }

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

    /** $variant 2: the other look of the race (the _female file next to each _male one in public/wow/) */
    public static function race(?string $race, int $variant = 1): ?string
    {
        $icon = self::RACES[$race ?? ''] ?? null;

        return $icon && 2 === $variant ? str_replace('_male', '_female', $icon) : $icon;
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
    public static function main(?string $race, ?string $class, ?string $spec, int $variant = 1): string
    {
        return self::spec($class, $spec) ?? self::class($class) ?? self::race($race, $variant) ?? self::UNKNOWN;
    }

    public static function path(string $icon): string
    {
        return '/wow/' . $icon . '.jpg';
    }
}
