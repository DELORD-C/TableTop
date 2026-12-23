<?php

namespace App\Tests\Functional;

use App\Entity\PNJ;

/** The small JSON endpoints behind the sheets and the live refresh. */
class ApiTest extends TableTestCase
{
    public function testVersionMovesOnEveryWriteOfTheGame(): void
    {
        $token = $this->as($this->alice);
        $this->client->request('GET', '/api/version');
        $before = json_decode($this->client->getResponse()->getContent(), true)['version'];
        self::assertIsInt($before);
        self::assertNotNull($this->reload($this->alice)->getLastSeenAt()); // presence for the MJ dashboard

        $this->post('/api/stat/player/' . $this->alice->getId() . '/PV/-1', [], $token);
        $this->client->request('GET', '/api/version');
        self::assertGreaterThan($before, json_decode($this->client->getResponse()->getContent(), true)['version']);
    }

    public function testSheetsAreReadableWithinTheGameOnly(): void
    {
        $wolf = (new PNJ())->setName('Loup')->setGame($this->game);
        $other = $this->createGame('Autre');
        $stranger = $this->createPlayer($other, 'Eve');
        $this->em->persist($wolf);
        $this->em->flush();

        $this->as($this->alice);
        $this->client->request('GET', '/api/player/' . $this->bob->getId());
        self::assertResponseIsSuccessful();
        self::assertStringNotContainsString('password', $this->client->getResponse()->getContent());
        $this->client->request('GET', '/api/player/' . $stranger->getId());
        self::assertResponseStatusCodeSame(403);
        $this->client->request('GET', '/api/pnj/' . $wolf->getId());
        self::assertResponseStatusCodeSame(403); // PNJ sheets are the MJ's

        $this->as($this->mj);
        $this->client->request('GET', '/api/pnj/' . $wolf->getId());
        self::assertSame('Loup', json_decode($this->client->getResponse()->getContent(), true)['name']);
    }

    public function testStatButtonsStayBetweenZeroAndTheMax(): void
    {
        $wolf = (new PNJ())->setName('Loup')->setPVM(8)->setPV(8)->setGame($this->game);
        $this->em->persist($wolf);
        $this->em->flush();

        $token = $this->as($this->alice);
        self::assertSame(7, $this->post('/api/stat/player/' . $this->alice->getId() . '/PV/-3', [], $token));
        self::assertSame(10, $this->post('/api/stat/player/' . $this->alice->getId() . '/PV/50', [], $token));
        self::assertSame(0, $this->post('/api/stat/player/' . $this->alice->getId() . '/PC/-5', [], $token));
        self::assertSame(0, $this->reload($this->alice)->getPC());

        $this->post('/api/stat/player/' . $this->bob->getId() . '/PV/-3', [], $token);
        self::assertResponseStatusCodeSame(403);
        $this->post('/api/stat/player/' . $this->alice->getId() . '/strength/1', [], $token);
        self::assertResponseStatusCodeSame(404);
        $this->post('/api/stat/player/' . $this->alice->getId() . '/PV/-1', [], 'wrong');
        self::assertResponseStatusCodeSame(403);

        $token = $this->as($this->mj);
        self::assertSame(3, $this->post('/api/stat/pnj/' . $wolf->getId() . '/PV/-5', [], $token));
        $this->post('/api/stat/pnj/' . $wolf->getId() . '/PC/-1', [], $token);
        self::assertResponseStatusCodeSame(404); // PNJs only have HP
        $this->post('/api/stat/pnj/999999/PV/-1', [], $token);
        self::assertResponseStatusCodeSame(404);
    }
}
