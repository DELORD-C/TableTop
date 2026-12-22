<?php

namespace App\Tests\Functional;

use App\Entity\Combatant;
use App\Entity\Draw;
use App\Entity\Inventory\Item;
use App\Entity\LibraryEntry;
use App\Service\Draws;

class LibraryTest extends TableTestCase
{
    public function testLootIsOfferedToAPlayerWhoChoosesItsBag(): void
    {
        $token = $this->as($this->mj);
        $crawler = $this->client->request('GET', '/mj/library/loot/new');
        $this->client->submit($crawler->filter('form[name="library_entry"]')->form([
            'library_entry[name]' => 'Lame de Nordheim',
            'library_entry[rarity]' => 5,
            'library_entry[unique]' => true,
            'library_entry[tags]' => 'Forêt, nuit',
            'library_entry[quantity]' => '1',
            'library_entry[category]' => 'Armes',
        ]));
        $entry = $this->em->getRepository(LibraryEntry::class)->findOneBy(['name' => 'Lame de Nordheim']);
        self::assertSame(['forêt', 'nuit'], $entry->getTags());

        $crawler = $this->client->request('GET', '/mj/library/loot?draw=1&tags=forêt');
        self::assertSelectorTextContains('.card.border-warning h2', 'Lame de Nordheim');
        $this->client->request('GET', '/mj/library/loot?draw=1&tags=désert');
        self::assertSelectorNotExists('.card.border-warning h2');

        $this->client->submit($crawler->filter('form[action$="/loot/validate"]')->form(['loots[0][quantity]' => 1, 'loots[0][to]' => 'random']));
        $draw = $this->em->getRepository(Draw::class)->findOneBy([]);
        self::assertTrue($draw->isPending());
        $chooser = $draw->getChooser();
        $other = $chooser->getId() === $this->alice->getId() ? $this->bob : $this->alice;

        // unique and given: out of the draws
        $this->client->request('GET', '/mj/library/loot?draw=1');
        self::assertSelectorNotExists('.card.border-warning h2');

        $otherToken = $this->as($other);
        self::assertSelectorTextContains('.loot-offer', 'décide');
        $this->post('/api/draw/' . $draw->getId() . '/place', ['owner' => ''], $otherToken);
        self::assertResponseStatusCodeSame(403);

        $chooserToken = $this->as($chooser);
        self::assertSelectorExists('.loot-offer form');
        $this->post('/api/draw/' . $draw->getId() . '/place', ['owner' => $chooser->getId()], $chooserToken);
        self::assertResponseIsSuccessful();

        $item = $this->em->getRepository(Item::class)->findOneBy(['name' => 'Lame de Nordheim']);
        self::assertSame('Armes', $item->getCategory()->getName());
        self::assertSame($chooser->getId(), $item->getOwner()->getId());
        self::assertSame($chooser->getUsername(), $this->reload($draw)->getOutcome());
    }

    public function testMjSendsLootStraightToABagAndItStacks(): void
    {
        $potion = (new LibraryEntry(LibraryEntry::LOOT))->setName('Potion de soin')->setQuantity('2');
        $this->em->persist($potion);
        $this->em->flush();
        $token = $this->as($this->mj);

        foreach ([1, 2] as $i) {
            $this->client->request('POST', '/mj/library/entry/' . $potion->getId() . '/validate', ['_token' => $token, 'quantity' => 2, 'to' => '']);
        }
        $items = $this->em->getRepository(Item::class)->findBy(['name' => 'Potion de soin']);
        self::assertCount(1, $items);
        self::assertSame(4, $items[0]->getCount());
        self::assertNull($items[0]->getOwner());
        self::assertSame('Butin', $items[0]->getCategory()->getName());
        self::assertCount(2, $this->em->getRepository(Draw::class)->findAll());
    }

    public function testGoldLootGoesToTheBagGold(): void
    {
        $purse = (new LibraryEntry(LibraryEntry::LOOT))->setName('Bourse')->setGold(true)->setQuantity('3d6x10');
        $this->em->persist($purse);
        $this->em->flush();
        $token = $this->as($this->mj);

        $crawler = $this->client->request('GET', '/mj/library/loot?entry=' . $purse->getId());
        $amount = (int) $crawler->filter('#quantity-0')->attr('value');
        self::assertSame(0, $amount % 10);
        self::assertGreaterThanOrEqual(30, $amount);

        $this->client->request('POST', '/mj/library/entry/' . $purse->getId() . '/validate', ['_token' => $token, 'quantity' => 40, 'to' => '']);
        $this->client->request('POST', '/mj/library/entry/' . $purse->getId() . '/validate', ['_token' => $token, 'quantity' => 15, 'to' => $this->bob->getId()]);
        self::assertSame(40, $this->reload($this->game)->getInventory()->getMoney());
        self::assertSame(15, $this->em->find(\App\Entity\Player::class, $this->bob->getId())->getGold());
        self::assertCount(0, $this->em->getRepository(Item::class)->findAll());
    }

    public function testThreatStartsAFightWithItsPnj(): void
    {
        $wolves = (new LibraryEntry(LibraryEntry::ENCOUNTER))->setName('Meute')->setComposition("1d4 Loup\nChef bandit");
        $this->em->persist($wolves);
        $this->em->flush();
        $token = $this->as($this->mj);

        $crawler = $this->client->request('GET', '/mj/library/encounter?entry=' . $wolves->getId());
        self::assertMatchesRegularExpression('/^\d Loup\n1 Chef bandit$/', $crawler->filter('#composition')->text(null, false));

        $this->client->request('POST', '/mj/library/entry/' . $wolves->getId() . '/validate', ['_token' => $token, 'composition' => "2 Loup\n1 Chef bandit", 'action' => 'fight']);
        self::assertResponseRedirects('/');
        $pnjs = array_filter($this->em->getRepository(Combatant::class)->findAll(), fn (Combatant $c) => $c->getPnj());
        $names = array_map(fn (Combatant $c) => $c->getName(), array_values($pnjs));
        sort($names);
        self::assertSame(['Chef bandit', 'Loup 1', 'Loup 2'], $names);
        self::assertSame('Combat', $this->em->getRepository(Draw::class)->findOneBy([])->getOutcome());
    }

    public function testSeveralLootsAreDrawnAndValidatedTogether(): void
    {
        $token = $this->as($this->mj);
        $this->em->persist((new LibraryEntry(LibraryEntry::LOOT))->setName('Potion')->setRarity(1));
        $this->em->persist((new LibraryEntry(LibraryEntry::LOOT))->setName('Couronne')->setRarity(1)->setUnique(true));
        $this->em->flush();

        $crawler = $this->client->request('GET', '/mj/library/loot?draw=1&count=4');
        $names = $crawler->filter('.card.border-warning h2')->each(fn ($h) => $h->text());
        self::assertCount(4, $names);
        self::assertLessThanOrEqual(1, \count(array_keys($names, 'Couronne')), 'a unique loot is drawn once at most');

        $this->client->submit($crawler->filter('form[action$="/loot/validate"]')->form());
        self::assertCount(4, $this->em->getRepository(Draw::class)->findAll());
    }

    public function testDrawIsWeightedByRarity(): void
    {
        $common = (new LibraryEntry(LibraryEntry::LOOT))->setName('Commun')->setRarity(1);   // weight 50
        $legend = (new LibraryEntry(LibraryEntry::LOOT))->setName('Légende')->setRarity(5);  // weight 1
        $draws = fn (int $roll) => new Draws(
            $this->em, static::getContainer()->get(\App\Repository\LibraryEntryRepository::class),
            static::getContainer()->get(\App\Repository\EncounterRepository::class),
            new \App\Service\EncounterManager(), new \App\Service\DiceRoller(), null, fn () => $roll,
        );
        self::assertSame($common, $draws(50)->weighted([$common, $legend]));
        self::assertSame($legend, $draws(51)->weighted([$common, $legend]));
        self::assertNull($draws(1)->weighted([]));
    }
}
