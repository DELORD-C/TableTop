<?php

namespace App\DataClass;

/**
 * WoW retail (Midnight) races, the classes each can play, and the specializations of each class.
 * Source: worldofwarcraft.judgehype.com/article/combinaisons-de-races-et-classes-pour-midnight (02/2026).
 * The character sheet selects (PlayerEditType) filter the class by race and the spec by class (assets/js/wow.js).
 */
final class Wow
{
    private const ALL = ['Chasseur', 'Démoniste', 'Guerrier', 'Mage', 'Prêtre', 'Voleur'];

    /** @var array<string, array<string, list<string>>> faction => race => classes (besides ALL) */
    private const RACES = [
        'Alliance' => [
            'Humain' => ['Chevalier de la mort', 'Moine', 'Paladin'],
            'Nain' => ['Chaman', 'Chevalier de la mort', 'Moine', 'Paladin'],
            'Elfe de la nuit' => ['Chasseur de démons', 'Chevalier de la mort', 'Druide', 'Moine'],
            'Gnome' => ['Chevalier de la mort', 'Moine'],
            'Draeneï' => ['Chaman', 'Chevalier de la mort', 'Moine', 'Paladin'],
            'Worgen' => ['Chevalier de la mort', 'Druide', 'Moine'],
            'Nain Sombrefer' => ['Chaman', 'Chevalier de la mort', 'Moine', 'Paladin'],
            'Kultirassien' => ['Chaman', 'Chevalier de la mort', 'Druide', 'Moine'],
            'Draeneï sancteforge' => ['Chevalier de la mort', 'Moine', 'Paladin'],
            'Mécagnome' => ['Chevalier de la mort', 'Moine'],
            'Elfe du Vide' => ['Chasseur de démons', 'Chevalier de la mort', 'Moine'],
        ],
        'Horde' => [
            'Orc' => ['Chaman', 'Chevalier de la mort', 'Moine'],
            'Mort-vivant' => ['Chevalier de la mort', 'Moine'],
            'Tauren' => ['Chaman', 'Chevalier de la mort', 'Druide', 'Moine', 'Paladin'],
            'Troll' => ['Chaman', 'Chevalier de la mort', 'Druide', 'Moine'],
            'Elfe de sang' => ['Chasseur de démons', 'Chevalier de la mort', 'Moine', 'Paladin'],
            'Gobelin' => ['Chaman', 'Chevalier de la mort', 'Moine'],
            'Tauren de Haut-Roc' => ['Chaman', 'Chevalier de la mort', 'Druide', 'Moine'],
            'Orc mag\'har' => ['Chaman', 'Chevalier de la mort', 'Moine'],
            'Sacrenuit' => ['Chevalier de la mort', 'Moine'],
            'Vulpérin' => ['Chaman', 'Chevalier de la mort', 'Moine'],
            'Troll zandalari' => ['Chaman', 'Chevalier de la mort', 'Druide', 'Moine', 'Paladin'],
        ],
        'Neutre' => [
            'Pandaren' => ['Chaman', 'Chevalier de la mort', 'Moine'],
            'Dracthyr' => ['Évocateur'],
            'Terrestre' => ['Chaman', 'Moine', 'Paladin'],
            'Haranir' => ['Chaman', 'Druide', 'Moine'],
        ],
    ];

    /** @var array<string, list<string>> class => specializations */
    public const SPECS = [
        'Chasseur' => ['Maîtrise des bêtes', 'Précision', 'Survie'],
        'Chasseur de démons' => ['Dévastation', 'Vengeance', 'Dévoreur'],
        'Chaman' => ['Élémentaire', 'Amélioration', 'Restauration'],
        'Chevalier de la mort' => ['Sang', 'Givre', 'Impie'],
        'Démoniste' => ['Affliction', 'Démonologie', 'Destruction'],
        'Druide' => ['Équilibre', 'Farouche', 'Gardien', 'Restauration'],
        'Évocateur' => ['Dévastation', 'Préservation', 'Augmentation'],
        'Guerrier' => ['Armes', 'Fureur', 'Protection'],
        'Mage' => ['Arcanes', 'Feu', 'Givre'],
        'Moine' => ['Maître brasseur', 'Tisse-brume', 'Marche-vent'],
        'Paladin' => ['Sacré', 'Protection', 'Vindicte'],
        'Prêtre' => ['Discipline', 'Sacré', 'Ombre'],
        'Voleur' => ['Assassinat', 'Hors-la-loi', 'Finesse'],
    ];

    /** @return array<string, array<string, string>> faction => [race => race], for a grouped ChoiceType */
    public static function raceChoices(): array
    {
        return array_map(fn (array $races) => array_combine(array_keys($races), array_keys($races)), self::RACES);
    }

    /** @return array<string, list<string>> race => playable classes, sorted */
    public static function classesByRace(): array
    {
        $classes = [];
        foreach (self::RACES as $races) {
            foreach ($races as $race => $extra) {
                $classes[$race] = [...self::ALL, ...$extra];
                usort($classes[$race], fn ($a, $b) => strcmp(strtr($a, ['É' => 'E', 'é' => 'e']), strtr($b, ['É' => 'E', 'é' => 'e'])));
            }
        }
        return $classes;
    }

    public static function isValid(?string $race, ?string $class, ?string $spec): bool
    {
        return (!$race || !$class || \in_array($class, self::classesByRace()[$race] ?? [], true))
            && (!$class || !$spec || \in_array($spec, self::SPECS[$class] ?? [], true));
    }
}
