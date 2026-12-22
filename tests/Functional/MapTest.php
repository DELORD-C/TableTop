<?php

namespace App\Tests\Functional;

use App\Entity\Map;
use App\Entity\Pin;

class MapTest extends TableTestCase
{
    public function testPlayersSeeTheActiveMapWithoutHiddenThings(): void
    {
        $active = new Map($this->game, 'Ville', 'ville.jpg');
        $secret = new Map($this->game, 'Donjon', 'donjon.jpg');
        $this->game->setActiveMap($active);
        $hiddenPin = (new Pin())->setMap($active)->setHidden(true)->setName('Trésor');
        $pin = (new Pin())->setMap($active)->setName('Auberge');
        foreach ([$active, $secret, $hiddenPin, $pin] as $entity) {
            $this->em->persist($entity);
        }
        $this->em->flush();

        $this->as($this->alice);
        $crawler = $this->client->request('GET', '/map?map=' . $secret->getId()); // ignored for players
        self::assertSelectorExists('.map-viewport[data-map="' . $active->getId() . '"]');
        self::assertSame(['Auberge'], $crawler->filter('.map-pin span')->each(fn ($n) => $n->text()));

        $token = $this->crawlerToken();
        $this->post('/api/map/' . $secret->getId() . '/pin', ['x' => 10, 'y' => 10], $token);
        self::assertResponseStatusCodeSame(403);
        $this->post('/api/pin/' . $hiddenPin->getId() . '/update', ['name' => 'X'], $token);
        self::assertResponseStatusCodeSame(403);


        // pins are never moved, tokens never placed
        $this->post('/api/pin/' . $pin->getId() . '/move', ['x' => 1, 'y' => 1], $token);
        self::assertResponseStatusCodeSame(404);
        $this->post('/api/map/' . $active->getId() . '/token', ['player' => $this->alice->getId()], $token);
        self::assertResponseStatusCodeSame(404);
    }

    private function crawlerToken(): string
    {
        return $this->client->request('GET', '/map')->filter('meta[name="csrf-token"]')->attr('content');
    }
}
