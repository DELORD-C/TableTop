<?php

namespace App\Tests\Functional;

use App\Entity\LibraryEntry;
use App\Entity\PNJ;
use Symfony\Bundle\FrameworkBundle\Console\Application;
use Symfony\Component\Console\Tester\CommandTester;

class SeedDragonflightTest extends TableTestCase
{
    public function testSeedsOnceAndEveryEncounterNamesAKnownMonster(): void
    {
        $command = new CommandTester((new Application(static::$kernel))->find('app:seed:dragonflight'));
        $command->execute(['game' => $this->game->getId()]);
        $command->assertCommandIsSuccessful();
        self::assertStringContainsString('110 monstres, 50 rencontres, 100 butins', preg_replace('/\s+/', ' ', $command->getDisplay()));

        $command->execute(['game' => $this->game->getId()]);
        self::assertStringContainsString('0 monstres, 0 rencontres, 0 butins', preg_replace('/\s+/', ' ', $command->getDisplay()));

        $monsters = $this->em->getRepository(PNJ::class)->findBy(['game' => $this->game]);
        self::assertSame('/wow/inv_misc_monsterhead_01.jpg', $monsters[0]->getPicture());
        $pnjs = array_map(fn (PNJ $p) => $p->getName(), $monsters);
        self::assertCount(20, $this->em->getRepository(LibraryEntry::class)->findBy(['disposition' => 'friendly']));
        foreach ($this->em->getRepository(LibraryEntry::class)->findBy(['kind' => LibraryEntry::ENCOUNTER]) as $encounter) {
            foreach (array_filter(explode("\n", (string) $encounter->getComposition())) as $line) {
                self::assertContains(preg_replace('/^\S+\s+/', '', $line), $pnjs, $encounter->getName());
            }
        }
    }
}
