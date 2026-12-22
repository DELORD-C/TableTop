<?php

namespace App\Tests\Functional;

use App\Entity\Encounter;
use App\Entity\PNJ;
use App\Repository\TokenRepository;

/** Every page renders, with a fight running so the fight screens show their full content: catches template and framework breaks. */
class PagesTest extends TableTestCase
{
    private PNJ $wolf;

    protected function setUp(): void
    {
        parent::setUp();
        $this->wolf = (new PNJ())->setName('Loup')->setPVM(8)->setPV(8)->setSpeed(30)->setGame($this->game)
            ->setToken(static::getContainer()->get(TokenRepository::class)->getDefault());
        $this->em->persist($this->wolf);
        $this->em->flush();

        $token = $this->as($this->mj);
        $this->post('/api/encounter/start', ['name' => 'Embuscade'], $token);
        $encounter = $this->em->getRepository(Encounter::class)->findOneBy([]);
        $this->post('/api/encounter/' . $encounter->getId() . '/players', [], $token);
        $this->post('/api/encounter/' . $encounter->getId() . '/pnj/' . $this->wolf->getId(), ['count' => 2], $token);
        $this->post('/api/encounter/' . $encounter->getId() . '/next', [], $token);
    }

    public function testEveryMjPageRenders(): void
    {
        $this->as($this->mj);
        foreach ([
            '/', '/fights', '/inventory', '/inventory?bag=' . $this->alice->getId(), '/notes', '/notes?book=mj', '/map',
            '/mj/dashboard', '/mj/requests',
            '/mj/player/create', '/mj/player/list', '/mj/player/edit/' . $this->alice->getId(),
            '/mj/pnj/create', '/mj/pnj/list', '/mj/pnj/edit/' . $this->wolf->getId(),
            '/mj/token/create', '/mj/token/list', '/mj/music/create', '/mj/music/list', '/mj/sound/create', '/mj/sound/list',
        ] as $url) {
            $this->client->request('GET', $url);
            self::assertResponseIsSuccessful($url);
        }
        self::assertSelectorTextContains('body', 'Joueurs'); // the MJ menu is there
    }

    public function testEveryPlayerPageRendersAndMjPagesAreClosed(): void
    {
        $this->as($this->alice);
        foreach (['/', '/fights', '/character', '/inventory', '/notes', '/notes?book=mine', '/map'] as $url) {
            $this->client->request('GET', $url);
            self::assertResponseIsSuccessful($url);
        }
        $crawler = $this->client->request('GET', '/');
        self::assertSame(1, $crawler->filter('.nav-link.active')->count()); // the menu knows the current page

        foreach (['/mj/dashboard', '/mj/player/list', '/mj/pnj/list', '/mj/token/list', '/mj/music/list', '/mj/sound/list', '/mj/export'] as $url) {
            $this->client->request('GET', $url);
            self::assertResponseStatusCodeSame(403, $url);
        }
    }

    public function testVisitorsAreSentToTheLogin(): void
    {
        $this->client->getCookieJar()->clear();
        foreach (['/', '/fights', '/character', '/inventory', '/map', '/mj/dashboard'] as $url) {
            $this->client->request('GET', $url);
            self::assertResponseRedirects('/login', null, $url);
        }
        $this->client->request('GET', '/login');
        self::assertResponseIsSuccessful();
        self::assertSelectorExists('input[name="_username"]');
    }

    public function testLoginWithTheGamePassword(): void
    {
        $this->client->getCookieJar()->clear();
        $hasher = static::getContainer()->get('security.user_password_hasher');
        $alice = $this->reload($this->alice); // detached by the requests of setUp
        $alice->setPassword($hasher->hashPassword($alice, 'secret'));
        $this->em->flush();

        $this->client->request('GET', '/login');
        $this->client->submitForm('Connexion', ['_username' => $this->alice->getUsername(), '_password' => 'nope']);
        $this->client->followRedirect();
        self::assertSelectorExists('.alert-danger');

        $this->client->submitForm('Connexion', ['_username' => $this->alice->getUsername(), '_password' => 'secret']);
        self::assertResponseRedirects();
        $this->client->followRedirect();
        self::assertResponseIsSuccessful();
        self::assertRouteSame('app_game_fight');
    }
}
