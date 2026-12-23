<?php

namespace App\Tests\Functional;

use App\Entity\PNJ;
use Symfony\Component\HttpFoundation\File\UploadedFile;

class MjToolsTest extends TableTestCase
{
    public function testNotebooksArePrivate(): void
    {
        $token = $this->as($this->alice);
        $this->post('/api/notes/mine', ['text' => 'Je soupçonne le MJ'], $token);
        $this->post('/api/notes/shared', ['text' => 'Rendez-vous à la taverne'], $token);
        $this->post('/api/notes/mj', ['text' => 'hack'], $token);
        self::assertResponseStatusCodeSame(404);

        $mjToken = $this->as($this->mj);
        $this->post('/api/notes/mj', ['text' => 'Le traître est Bob'], $mjToken);
        $crawler = $this->client->request('GET', '/notes?book=mine'); // MJ has no "mine": falls back to shared
        self::assertSame('Rendez-vous à la taverne', $crawler->filter('.notes-editor textarea')->text());

        $this->as($this->bob);
        $crawler = $this->client->request('GET', '/notes?book=mj');
        self::assertStringNotContainsString('traître', $crawler->filter('.notes-editor textarea')->text());
        $crawler = $this->client->request('GET', '/notes?book=mine');
        self::assertSame('', $crawler->filter('.notes-editor textarea')->text());
    }

    public function testCharacterLoreIsWrittenInTheNotes(): void
    {
        $this->post('/api/notes/lore/' . $this->alice->getId(), ['text' => 'Née à Forgefer'], $this->as($this->alice));
        self::assertResponseIsSuccessful();
        $this->post('/api/notes/lore/' . $this->alice->getId(), ['text' => 'hack'], $this->as($this->bob));
        self::assertResponseStatusCodeSame(403);

        $this->as($this->alice);
        self::assertSame('Née à Forgefer', $this->client->request('GET', '/notes?book=lore')->filter('.notes-editor textarea')->text());
        $this->as($this->mj);
        self::assertCount(2, $this->client->request('GET', '/notes?book=lore')->filter('.notes-editor textarea'));
        self::assertSame('Née à Forgefer', $this->reload($this->alice)->getLore());
    }

    public function testDashboardAndBestiaryRoundTrip(): void
    {
        $this->as($this->mj);
        $crawler = $this->client->request('GET', '/mj/dashboard');
        self::assertCount(2, $crawler->filter('.player-card'));

        $file = tempnam(sys_get_temp_dir(), 'bestiary');
        file_put_contents($file, json_encode([['name' => 'Loup', 'PVM' => 12, 'speed' => 40, 'dmgDice' => '1', 'dmgFixed' => 2, 'hit' => 60], ['nope' => 1]]));
        $crawler = $this->client->request('GET', '/mj/pnj/list');
        $form = $crawler->filter('form[action$="/mj/pnj/import"]')->form();
        $form['file']->upload($file);
        $this->client->submit($form);
        $wolf = $this->em->getRepository(PNJ::class)->findOneBy(['name' => 'Loup']);
        self::assertSame([12, 12, 60], [$wolf->getPVM(), $wolf->getPV(), $wolf->getHit()]);

        $this->client->request('GET', '/mj/pnj/export');
        self::assertSame('Loup', json_decode($this->client->getResponse()->getContent(), true)[0]['name']);

        $this->client->request('GET', '/mj/export');
        $export = json_decode($this->client->getResponse()->getContent(), true);
        self::assertCount(3, $export['players']);
        self::assertStringNotContainsString('password', $this->client->getResponse()->getContent());

        $this->as($this->alice);
        $this->client->request('GET', '/mj/export');
        self::assertResponseStatusCodeSame(403);
    }

    public function testDuplicatedPnjGetsTheNextFreeNumber(): void
    {
        $wolf = (new \App\Entity\PNJ())->setName('Loup')->setGame($this->game);
        $this->em->persist($wolf);
        $this->em->persist((new \App\Entity\PNJ())->setName('Loup 2')->setGame($this->game));
        $this->em->flush();
        $token = $this->as($this->mj);

        $this->client->request('POST', '/mj/pnj/duplicate/' . $wolf->getId(), ['_token' => $token]);
        $this->client->request('POST', '/mj/pnj/duplicate/' . $wolf->getId(), ['_token' => $token]);

        $names = array_map(fn ($p) => $p->getName(), static::getContainer()->get(\App\Repository\PNJRepository::class)->findBy(['game' => $this->game->getId()], ['name' => \SortDirection::Ascending]));
        self::assertSame(['Loup', 'Loup 2', 'Loup 3', 'Loup 4'], $names);
    }

    public function testRestRefillsEveryGauge(): void
    {
        $this->alice->setPV(2)->setPC(0)->setPM(0)->setPCM(3)->setPMM(4);
        $this->alice->addEffect($more = new \App\Entity\ActiveEffect($this->alice, 'Endurance', stats: ['PVM' => 2]));
        $this->em->persist($more);
        $this->em->flush();
        $token = $this->as($this->mj);

        self::assertSame(1, $this->post('/mj/rest', [], $token));
        $this->client->request('GET', '/api/version');
        self::assertSame(1, json_decode($this->client->getResponse()->getContent(), true)['rests']);
        $alice = $this->reload($this->alice);
        self::assertSame([12, 3, 4], [$alice->getPV(), $alice->getPC(), $alice->getPM()]);

        $this->as($this->bob);
        $this->post('/mj/rest', [], $token);
        self::assertResponseStatusCodeSame(403);
    }
}
