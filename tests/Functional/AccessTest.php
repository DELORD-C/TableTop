<?php

namespace App\Tests\Functional;

use App\Repository\GameRepository;

class AccessTest extends TableTestCase
{
    public function testGameCreationNeedsTheAccessPassword(): void
    {
        $this->client->request('GET', '/game/create');
        $fields = ['game[username]' => 'Nouveau', 'game[plainPassword]' => 'secret123', 'game[game]' => 'Partie 2', 'game[game_password]' => 'abc'];

        $this->client->submitForm('Créer', $fields + ['game[access]' => 'wrong']);
        self::assertSelectorTextContains('form', "Mot de passe d'accès incorrect");

        $this->client->submitForm('Créer', $fields + ['game[access]' => 'test-access']);
        self::assertResponseRedirects('/login');
        self::assertNotNull(static::getContainer()->get(GameRepository::class)->findOneBy(['name' => 'Partie 2']));
    }

    public function testLoginRedirectsWhenAlreadyLoggedIn(): void
    {
        $this->client->request('GET', '/login');
        self::assertResponseIsSuccessful();

        $this->as($this->alice);
        $this->client->request('GET', '/login');
        self::assertResponseRedirects('/');
    }
}
