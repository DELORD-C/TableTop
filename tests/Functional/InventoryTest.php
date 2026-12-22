<?php

namespace App\Tests\Functional;

use App\Entity\Inventory\Category;
use App\Entity\Inventory\Item;
use App\Entity\Player;

class InventoryTest extends TableTestCase
{
    public function testBagsGoldAndGive(): void
    {
        $token = $this->as($this->alice);
        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('.bag-tabs .active', 'moi'); // a player opens their own bag

        $this->post('/api/category/create', ['name' => 'Armes'], $token);
        $category = $this->em->getRepository(Category::class)->findOneBy(['name' => 'Armes']);
        $this->post('/api/category/' . $category->getId() . '/item', ['name' => 'Dague', 'owner' => $this->alice->getId()], $token);
        $item = $this->em->getRepository(Item::class)->findOneBy(['name' => 'Dague']);
        self::assertSame($this->alice->getId(), $item->getOwner()->getId());

        $this->post('/api/item/' . $item->getId() . '/update', ['delta' => 4], $token);
        $this->post('/api/item/' . $item->getId() . '/give', ['owner' => $this->bob->getId(), 'count' => 2], $token);
        $this->em->clear();
        $daggers = $this->em->getRepository(Item::class)->findBy(['name' => 'Dague'], ['id' => 'ASC']);
        self::assertSame([3, 2], array_map(fn (Item $i) => $i->getCount(), $daggers));
        self::assertSame($this->bob->getId(), $daggers[1]->getOwner()->getId());

        $this->post('/api/gold', ['owner' => $this->alice->getId(), 'value' => 15], $token);
        $this->post('/api/gold', ['owner' => '', 'value' => 100], $token);
        self::assertSame(15, $this->reload($this->alice)->getGold());

        $crawler = $this->client->request('GET', '/inventory?bag=' . $this->bob->getId());
        self::assertSame('2', $crawler->filter('.item [name=count]')->attr('value'));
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
