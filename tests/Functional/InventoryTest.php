<?php

namespace App\Tests\Functional;

use App\Entity\ChangeRequest;
use App\Entity\Inventory\Category;
use App\Entity\Inventory\Item;
use App\Entity\Player;

class InventoryTest extends TableTestCase
{
    public function testGainsWaitForTheMjAndLossesDoNot(): void
    {
        $token = $this->as($this->alice);
        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('.bag-tabs .active', 'moi'); // a player opens their own bag

        $this->post('/api/category/create', ['name' => 'Armes'], $token);
        $category = $this->em->getRepository(Category::class)->findOneBy(['name' => 'Armes']);
        $this->post('/api/category/' . $category->getId() . '/item', ['name' => 'Dague', 'owner' => $this->alice->getId()], $token);
        $item = $this->em->getRepository(Item::class)->findOneBy(['name' => 'Dague']);
        self::assertTrue($item->isPending());
        self::assertSame(0, $item->getCount());

        $this->post('/api/item/' . $item->getId() . '/update', ['delta' => 4], $token); // asks for 5 now
        $this->post('/api/gold', ['owner' => $this->alice->getId(), 'value' => 15], $token);
        self::assertSame(0, $this->reload($this->alice)->getGold());

        $mjToken = $this->as($this->mj);
        foreach ($this->em->getRepository(ChangeRequest::class)->findAll() as $request) {
            $this->post('/mj/requests/' . $request->getId() . '/approve', [], $mjToken);
        }
        $this->em->clear();
        $item = $this->em->find(Item::class, $item->getId());
        self::assertFalse($item->isPending());
        self::assertSame(5, $item->getCount());
        self::assertSame(15, $this->em->find(Player::class, $this->alice->getId())->getGold());

        // drag & drop to another category of the same inventory
        $this->post('/api/category/create', ['name' => 'Divers'], $mjToken);
        $other = $this->em->getRepository(Category::class)->findOneBy(['name' => 'Divers']);
        $this->post('/api/item/' . $item->getId() . '/update', ['category' => $other->getId()], $mjToken);
        $this->em->clear();
        self::assertSame($other->getId(), $this->em->find(Item::class, $item->getId())->getCategory()->getId());

        // losses and gifts apply at once
        $token = $this->as($this->alice);
        $this->post('/api/gold', ['owner' => $this->alice->getId(), 'value' => 10], $token);
        $this->post('/api/item/' . $item->getId() . '/give', ['owner' => $this->bob->getId(), 'count' => 2], $token);
        $this->em->clear();
        self::assertSame(10, $this->em->find(Player::class, $this->alice->getId())->getGold());
        $daggers = $this->em->getRepository(Item::class)->findBy(['name' => 'Dague'], ['id' => \SortDirection::Ascending]);
        self::assertSame([3, 2], array_map(fn (Item $i) => $i->getCount(), $daggers));
        self::assertCount(0, $this->em->getRepository(ChangeRequest::class)->findAll());

        // a refused new item disappears
        $this->post('/api/category/' . $category->getId() . '/item', ['name' => 'Épée', 'owner' => ''], $token);
        $mjToken = $this->as($this->mj);
        $request = $this->em->getRepository(ChangeRequest::class)->findOneBy([]);
        $this->post('/mj/requests/' . $request->getId() . '/reject', [], $mjToken);
        self::assertNull($this->em->getRepository(Item::class)->findOneBy(['name' => 'Épée']));

        $crawler = $this->client->request('GET', '/inventory?bag=' . $this->bob->getId());
        self::assertSame('2', $crawler->filter('.item [name=count]')->attr('value'));
    }

    public function testQuickAddTakesALeadingQuantity(): void
    {
        $category = (new Category('Divers'))->setInventory($this->game->getInventory());
        $this->em->persist($category);
        $this->em->flush();

        $this->post('/api/category/' . $category->getId() . '/item', ['name' => '3x Torches', 'owner' => ''], $this->as($this->mj));
        $this->post('/api/category/' . $category->getId() . '/item', ['name' => '2 Potions de soin', 'owner' => $this->alice->getId()], $this->as($this->alice));
        $this->em->clear();
        self::assertSame(3, $this->em->getRepository(Item::class)->findOneBy(['name' => 'Torches'])->getCount());
        self::assertSame(2, $this->em->getRepository(ChangeRequest::class)->findOneBy([])->getValue()); // a player's gain waits for the MJ
    }

    public function testPlayersOnlySeeTheirOwnBag(): void
    {
        $category = (new Category('Divers'))->setInventory($this->game->getInventory());
        $bobsItem = (new Item('Lettre secrète'))->setCategory($category)->setOwner($this->bob);
        $this->em->persist($category);
        $this->em->persist($bobsItem);
        $this->em->flush();

        $token = $this->as($this->alice);
        $crawler = $this->client->request('GET', '/inventory?bag=' . $this->bob->getId());
        self::assertSelectorTextContains('.bag-tabs .active', 'Groupe');
        self::assertCount(2, $crawler->filter('.bag-tabs a')); // group + own
        self::assertStringNotContainsString('Lettre secrète', $crawler->html());

        $this->post('/api/item/' . $bobsItem->getId() . '/delete', [], $token);
        self::assertResponseStatusCodeSame(403);
        $this->post('/api/gold', ['owner' => $this->bob->getId(), 'value' => 0], $token);
        self::assertResponseStatusCodeSame(403);
        $this->post('/api/category/' . $category->getId() . '/delete', [], $token);
        self::assertResponseStatusCodeSame(403);
    }

    public function testOtherGameIsOffLimits(): void
    {
        $other = $this->createGame('Other');
        $stranger = $this->createPlayer($other, 'Stranger');
        $category = new Category('Secret');
        $category->setInventory($other->getInventory());
        $this->em->persist($category);
        $this->em->flush();

        $token = $this->as($this->alice);
        $this->post('/api/gold', ['owner' => $stranger->getId(), 'value' => 5], $token);
        self::assertResponseStatusCodeSame(400);
        $this->post('/api/category/' . $category->getId() . '/item', ['name' => 'X'], $token);
        self::assertResponseStatusCodeSame(403);
    }
}
