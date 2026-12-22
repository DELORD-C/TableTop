<?php

namespace App\Tests\Functional;

use App\Entity\Map;
use App\Entity\MapToken;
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

        // own token: placed once, movable; someone else's: not movable
        self::assertTrue($this->post('/api/map/' . $active->getId() . '/token', ['player' => $this->alice->getId(), 'x' => 20, 'y' => 30], $token));
        self::assertFalse($this->post('/api/map/' . $active->getId() . '/token', ['player' => $this->alice->getId()], $token));
        $this->post('/api/map/' . $active->getId() . '/token', ['player' => $this->bob->getId()], $token);
        self::assertResponseStatusCodeSame(403);

        $mine = $this->em->getRepository(MapToken::class)->findOneBy([]);
        $this->post('/api/map-token/' . $mine->getId() . '/move', ['x' => 150, 'y' => 40], $token);
        $mine = $this->reload($mine);
        self::assertSame([100.0, 40.0], [$mine->getX(), $mine->getY()]);

        $mjToken = $this->as($this->mj);
        $this->post('/api/map/' . $active->getId() . '/token', ['player' => $this->bob->getId()], $mjToken);
        $bobs = $this->em->getRepository(MapToken::class)->findOneBy(['player' => $this->bob->getId()]);
        $this->as($this->alice);
        $this->post('/api/map-token/' . $bobs->getId() . '/move', ['x' => 1, 'y' => 1], $this->crawlerToken());
        self::assertResponseStatusCodeSame(403);
    }

    private function crawlerToken(): string
    {
        return $this->client->request('GET', '/map')->filter('meta[name="csrf-token"]')->attr('content');
    }
}
