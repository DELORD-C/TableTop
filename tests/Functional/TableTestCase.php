<?php

namespace App\Tests\Functional;

use App\Entity\ActiveEffect;
use App\Entity\Game;
use App\Entity\Inventory;
use App\Entity\Player;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\HttpFoundation\File\UploadedFile;

/**
 * A game with an MJ and two players in the tabletop_test database (emptied before each test).
 * Setup once: .env.test.local with DATABASE_URL, then doctrine:database:create + doctrine:schema:update --force with --env=test.
 */
abstract class TableTestCase extends WebTestCase
{
    protected KernelBrowser $client;
    protected EntityManagerInterface $em;
    protected Game $game;
    protected Player $mj;
    protected Player $alice;
    protected Player $bob;

    protected function setUp(): void
    {
        $this->client = static::createClient();
        $this->client->disableReboot(); // one container, so $this->em and the repositories are the same manager as the requests
        $this->em = static::getContainer()->get(EntityManagerInterface::class);

        $connection = $this->em->getConnection();
        $connection->executeStatement('SET FOREIGN_KEY_CHECKS = 0');
        foreach ($connection->createSchemaManager()->listTableNames() as $table) {
            $connection->executeStatement('TRUNCATE TABLE `' . $table . '`');
        }
        $connection->executeStatement('SET FOREIGN_KEY_CHECKS = 1');

        $this->game = $this->createGame('Table');
        $this->mj = $this->createPlayer($this->game, 'MJ', ['ROLE_MJ']);
        $this->alice = $this->createPlayer($this->game, 'Alice');
        $this->bob = $this->createPlayer($this->game, 'Bob');
        $this->em->flush();
    }

    protected function createGame(string $name): Game
    {
        $game = (new Game())->setName($name)->setPassword('secret');
        $inventory = new Inventory();
        $game->setInventory($inventory);
        $this->em->persist($game);
        $this->em->persist($inventory);
        return $game;
    }

    protected function createPlayer(Game $game, string $name, array $roles = []): Player
    {
        $player = new Player();
        $player->setUsername($name . uniqid());
        $player->setPassword('x');
        $player->setRoles($roles);
        $player->setGame($game);
        $game->addPlayer($player);
        foreach (['PV' => 10, 'PC' => 1, 'PCM' => 1, 'PM' => 1, 'PMM' => 1] as $field => $value) {
            $player->{'set' . ucfirst($field)}($value);
        }
        $this->em->persist($player);
        // max PV are computed (Player::getPVM): 10 from an effect
        $player->addEffect($base = new ActiveEffect($player, 'Base', stats: ['PVM' => 10]));
        $this->em->persist($base);
        return $player;
    }

    /** Logs in and returns the CSRF token of the API (read from the layout meta tag). */
    protected function as(Player $player): string
    {
        $this->client->loginUser($player);
        $crawler = $this->client->request('GET', '/inventory');
        return $crawler->filter('meta[name="csrf-token"]')->attr('content');
    }

    protected function post(string $url, array $data, string $token): array|bool|int|string|null
    {
        $this->client->request('POST', $url, $data, [], ['HTTP_X_CSRF_TOKEN' => $token]);
        $content = $this->client->getResponse()->getContent();
        return json_decode($content, true);
    }

    /** A real 1x1 PNG, or any bytes for audio files. */
    protected function upload(string $name, ?string $content = null): UploadedFile
    {
        $path = tempnam(sys_get_temp_dir(), 'upload');
        file_put_contents($path, $content ?? base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg=='));
        return new UploadedFile($path, $name, null, null, true);
    }

    protected function reload(object $entity): object
    {
        $this->em->clear();
        return $this->em->find($entity::class, $entity->getId());
    }
}
