<?php

namespace App\Tests\Functional;

use App\Entity\Game;
use App\Entity\Music;
use App\Entity\Player;
use App\Entity\PNJ;
use App\Entity\Sound;
use App\Entity\Token;
use App\Repository\TokenRepository;

/** The MJ screens that create, edit and delete the game's content. */
class MjCrudTest extends TableTestCase
{
    private function uploadDir(): string
    {
        return static::getContainer()->getParameter('upload_dir');
    }

    public function testMjCreatesAndDeletesPlayers(): void
    {
        $token = $this->as($this->mj);
        $crawler = $this->client->request('GET', '/mj/player/create');
        $this->client->submit($crawler->filter('form[name=player]')->form(['player[username]' => 'carol', 'player[name]' => 'Carol la Rousse']));
        self::assertResponseRedirects('/mj/player/list');

        $carol = $this->em->getRepository(Player::class)->findOneBy(['username' => 'carol']);
        self::assertSame($this->game->getId(), $carol->getGame()->getId());
        self::assertSame('Défaut', $carol->getToken()->getName());
        $hasher = static::getContainer()->get('security.user_password_hasher');
        self::assertTrue($hasher->isPasswordValid($carol, 'secret')); // players log in with the game password

        $crawler = $this->client->request('GET', '/mj/player/list');
        self::assertStringContainsString('Carol la Rousse', $crawler->filter('table')->text());

        $this->client->request('POST', '/mj/player/delete/' . $carol->getId(), ['_token' => $token]);
        self::assertResponseRedirects('/mj/player/list');
        $this->em->clear();
        self::assertNull($this->em->getRepository(Player::class)->findOneBy(['username' => 'carol']));

        $this->client->request('POST', '/mj/player/delete/' . $this->alice->getId(), ['_token' => 'wrong']);
        self::assertResponseStatusCodeSame(403);
        self::assertNotNull($this->em->find(Player::class, $this->alice->getId()));
    }

    public function testMjCreatesEditsAndDeletesPnjs(): void
    {
        static::getContainer()->get(TokenRepository::class)->getDefault();
        $token = $this->as($this->mj);

        $crawler = $this->client->request('GET', '/mj/pnj/create');
        $form = $crawler->filter('form[name=pnj]')->form();
        foreach (['name' => 'Gobelin', 'PVM' => 7, 'PV' => 7, 'dmgDice' => 6, 'dmgFixed' => 1, 'speed' => 35, 'strength' => 40, 'intel' => 20, 'social' => 10, 'perception' => 55] as $field => $value) {
            $form['pnj[' . $field . ']'] = $value;
        }
        $this->client->submit($form);
        self::assertResponseRedirects('/mj/pnj/list');
        $goblin = $this->em->getRepository(PNJ::class)->findOneBy(['name' => 'Gobelin']);
        self::assertSame([7, 35, 55], [$goblin->getPVM(), $goblin->getSpeed(), $goblin->getPerception()]);
        self::assertSame($this->game->getId(), $goblin->getGame()->getId());

        $crawler = $this->client->request('GET', '/mj/pnj/edit/' . $goblin->getId());
        $this->client->submit($crawler->filter('form[name=pnj]')->form(['pnj[name]' => 'Gobelin chef', 'pnj[PVM]' => 12]));
        $goblin = $this->reload($goblin);
        self::assertSame(['Gobelin chef', 12], [$goblin->getName(), $goblin->getPVM()]);

        $this->client->request('POST', '/mj/pnj/delete/' . $goblin->getId(), ['_token' => $token]);
        self::assertResponseRedirects('/mj/pnj/list');
        $this->em->clear();
        self::assertNull($this->em->find(PNJ::class, $goblin->getId()));
    }

    public function testPnjWithoutNameIsRejected(): void
    {
        $orc = (new PNJ())->setName('Orc')->setGame($this->game);
        $this->em->persist($orc);
        $this->em->flush();
        $this->as($this->mj);
        $crawler = $this->client->request('GET', '/mj/pnj/create');
        $this->client->submit($crawler->filter('form[name=pnj]')->form(['pnj[name]' => '']));
        self::assertResponseStatusCodeSame(422);
        self::assertCount(1, $this->em->getRepository(PNJ::class)->findBy(['game' => $this->game]));

        $crawler = $this->client->request('GET', '/mj/pnj/edit/' . $orc->getId());
        $this->client->submit($crawler->filter('form[name=pnj]')->form(['pnj[name]' => '']));
        self::assertResponseStatusCodeSame(422);
        self::assertSame('Orc', $this->reload($orc)->getName());
    }

    public function testPnjsOfAnotherGameAreOffLimits(): void
    {
        $other = $this->createGame('Autre');
        $orc = (new PNJ())->setName('Orc')->setGame($other);
        $this->em->persist($orc);
        $this->em->flush();

        $token = $this->as($this->mj);
        $this->client->request('GET', '/mj/pnj/edit/' . $orc->getId());
        self::assertResponseStatusCodeSame(403);
        $this->client->request('POST', '/mj/pnj/delete/' . $orc->getId(), ['_token' => $token]);
        self::assertResponseStatusCodeSame(403);
        $crawler = $this->client->request('GET', '/mj/pnj/list');
        self::assertStringNotContainsString('Orc', $crawler->filter('body')->text());
    }

    public function testDeletedTokensFallBackToTheDefault(): void
    {
        $default = static::getContainer()->get(TokenRepository::class)->getDefault();
        $token = $this->as($this->mj);

        $crawler = $this->client->request('GET', '/mj/token/create');
        $form = $crawler->filter('form[name=token]')->form(['token[name]' => 'Elfe']);
        $form['token[image]']->upload($this->upload('elfe.png'));
        $this->client->submit($form);
        self::assertResponseRedirects('/mj/token/list');
        $elf = $this->em->getRepository(Token::class)->findOneBy(['name' => 'Elfe']);
        self::assertFileExists($this->uploadDir() . '/' . $elf->getImage());

        $alice = $this->reload($this->alice);
        $alice->setToken($this->em->find(Token::class, $elf->getId()));
        $this->em->flush();

        $this->client->request('POST', '/mj/token/delete/' . $elf->getId(), ['_token' => $token]);
        self::assertResponseRedirects('/mj/token/list');
        self::assertFileDoesNotExist($this->uploadDir() . '/' . $elf->getImage());
        self::assertSame($default->getId(), $this->reload($this->alice)->getToken()->getId());

        $this->client->request('POST', '/mj/token/delete/' . $default->getId(), ['_token' => $token]);
        $this->client->followRedirect();
        self::assertSelectorTextContains('.alert-danger', 'ne peut pas être supprimé');
        self::assertNotNull($this->em->find(Token::class, $default->getId()));
    }

    public function testMusicFeedsThePlaylists(): void
    {
        $token = $this->as($this->mj);
        $crawler = $this->client->request('GET', '/mj/music/create');
        $form = $crawler->filter('form[name=music]')->form();
        $form['music[styles]'][1]->tick(); // suspense
        $form['music[styles]'][3]->tick(); // boss
        $form['music[file]'][0]->upload($this->upload('tension.mp3', 'ID3 fake'));
        $this->client->submit($form);
        self::assertResponseRedirects('/mj/music/list');

        $music = $this->em->getRepository(Music::class)->findOneBy([]);
        self::assertSame(['suspense', 'boss'], $music->getStyles());
        self::assertFileExists($this->uploadDir() . '/music/' . $music->getFile());

        $counts = fn () => array_map('count', json_decode($this->client->request('GET', '/api/playlists') ? $this->client->getResponse()->getContent() : '', true));
        self::assertSame(['chill' => 0, 'suspense' => 1, 'combat' => 0, 'boss' => 1, 'special' => 0], $counts());

        $this->client->request('GET', '/mj/music/list');
        self::assertSelectorCount(1, '.music-row[data-styles="suspense boss"]');
        self::assertSelectorCount(2, '.music-row .music-style[aria-pressed=true]');

        $headers = ['HTTP_X-CSRF-Token' => $token];
        $this->client->request('POST', '/mj/music/update/' . $music->getId(), ['styles' => 'special,combat', 'title' => '  Le grand frisson '], [], $headers);
        self::assertSame(['name' => 'Le grand frisson', 'styles' => ['combat', 'special']], json_decode($this->client->getResponse()->getContent(), true));
        $this->client->request('POST', '/mj/music/update/' . $music->getId(), ['title' => ''], [], $headers);
        self::assertNull($this->reload($music)->getTitle());
        self::assertSame(['chill' => 0, 'suspense' => 0, 'combat' => 1, 'boss' => 0, 'special' => 1], $counts());
        $this->client->request('POST', '/mj/music/update/' . $music->getId(), ['styles' => ''], [], $headers);
        self::assertSame([], $this->reload($music)->getStyles());
        $this->client->request('POST', '/mj/music/update/' . $music->getId(), ['styles' => 'disco'], [], $headers);
        self::assertResponseStatusCodeSame(400);

        $this->client->request('POST', '/mj/music/delete/' . $music->getId(), [], [], $headers);
        self::assertResponseIsSuccessful();
        self::assertFileDoesNotExist($this->uploadDir() . '/music/' . $music->getFile());
        $this->em->clear();
        self::assertCount(0, $this->em->getRepository(Music::class)->findAll());

        $this->as($this->alice);
        $this->client->request('GET', '/api/playlists');
        self::assertResponseStatusCodeSame(403);
    }

    public function testSoundsBelongToTheirGame(): void
    {
        $token = $this->as($this->mj);
        $crawler = $this->client->request('GET', '/mj/sound/create');
        $form = $crawler->filter('form[name=sound]')->form(['sound[icon]' => 'fire']);
        $form['sound[file]'][0]->upload($this->upload('boom.mp3', 'ID3 fake'));
        $this->client->submit($form);
        self::assertResponseRedirects('/mj/sound/list');

        $sound = $this->em->getRepository(Sound::class)->findOneBy([]);
        self::assertSame(['fire', $this->game->getId()], [$sound->getIcon(), $sound->getGame()->getId()]);

        $other = $this->createGame('Autre');
        $otherMj = $this->createPlayer($other, 'MJ2', ['ROLE_MJ']);
        $this->em->flush();
        $otherToken = $this->as($otherMj);
        $this->client->request('GET', '/mj/sound/list');
        self::assertSelectorCount(1, '.bi-fire'); // the Boss ambiance only
        $this->client->request('POST', '/mj/sound/delete/' . $sound->getId(), ['_token' => $otherToken]);
        self::assertResponseStatusCodeSame(403);

        $token = $this->as($this->mj);
        $this->client->request('POST', '/mj/sound/delete/' . $sound->getId(), ['_token' => $token]);
        self::assertResponseRedirects('/mj/sound/list');
        $this->em->clear();
        self::assertNull($this->em->find(Sound::class, $sound->getId()));
    }

    public function testAmbianceIsSetByTheMjOnly(): void
    {
        $this->as($this->mj);
        $this->client->request('GET', '/ambiance/combat', [], [], ['HTTP_REFERER' => '/map']);
        self::assertResponseRedirects('/map');
        self::assertSame('combat', $this->reload($this->game)->getAmbiance());

        $this->client->request('GET', '/ambiance/disco');
        self::assertResponseStatusCodeSame(404);

        $this->as($this->alice);
        $this->client->request('GET', '/ambiance/chill', [], [], ['HTTP_REFERER' => '/']);
        self::assertResponseStatusCodeSame(403);
    }

    public function testOnlyTheMjDeletesTheGame(): void
    {
        $token = $this->as($this->alice);
        $this->client->request('POST', '/game/delete/' . $this->game->getId(), ['_token' => $token]);
        self::assertResponseStatusCodeSame(403);

        $token = $this->as($this->mj);
        $this->client->request('POST', '/game/delete/' . $this->game->getId(), ['_token' => $token]);
        self::assertResponseRedirects('/login');
        $this->em->clear();
        self::assertNull($this->em->find(Game::class, $this->game->getId()));
        self::assertCount(0, $this->em->getRepository(Player::class)->findAll());
    }
}
