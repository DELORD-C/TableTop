<?php

namespace App\DataClass;

use App\Entity\Player;
use App\Entity\PNJ;

/**
 * Starting values of a new character. Maxima and stats start at 0: race, class, spec and levels give them (App\DataClass\Rules).
 */
class PlayerClass
{
    const PVM = 0;
    const PV = 0;
    const PCM = 0;
    const PC = 0;
    const PMM = 0;
    const PM = 0;
    const PD = 1;
    const dmg_dice = 1;
    const dmg_fixed = 0;
    const strength = 0;
    const intel = 0;
    const social = 0;
    const perception = 0;
    const speed = 0;
    static public function setDefaultStats(Player $entity): void
    {
        $entity->setPVM(self::PVM);
        $entity->setPV(self::PV);
        $entity->setPCM(self::PCM);
        $entity->setPC(self::PC);
        $entity->setPMM(self::PMM);
        $entity->setPM(self::PM);
        $entity->setPD(self::PD);
        $entity->setDmgDice(self::dmg_dice);
        $entity->setDmgFixed(self::dmg_fixed);
        $entity->setStrength(self::strength);
        $entity->setIntel(self::intel);
        $entity->setSocial(self::social);
        $entity->setPerception(self::perception);
        $entity->setSpeed(self::speed);
    }
}