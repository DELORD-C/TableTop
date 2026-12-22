<?php

namespace App\Tests\Functional;

use App\Entity\Message;
use App\Service\Ptitar;
use Psr\Log\NullLogger;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Response\JsonMockResponse;

class PtitarTest extends TableTestCase
{
    /** Alice asks, Ptitar answers in her private channel (-1) once the response is sent; Bob sees neither. */
    public function testChatWithPtitar(): void
    {
        $token = $this->as($this->alice);
        $this->post('/api/chat/send', ['channel' => -1, 'body' => 'Qui est Jasper ?'], $token);
        self::assertResponseIsSuccessful();

        $this->client->request('GET', '/api/chat');
        $messages = json_decode($this->client->getResponse()->getContent(), true)['messages'];
        self::assertSame([[$this->alice->getId(), -1], [-1, $this->alice->getId()]], array_map(fn ($m) => [$m['from'], $m['to']], $messages));
        self::assertStringContainsString('GEMINI_API_KEY', $messages[1]['body']); // no key in tests: told in character

        $this->as($this->bob);
        $this->client->request('GET', '/api/chat');
        self::assertSame([], json_decode($this->client->getResponse()->getContent(), true)['messages']);
    }

    /** Gemini gets the MJ's Ptitar notebook, the shared notes and every Ptitar conversation, never the MJ's private notes. */
    public function testContextSentToGemini(): void
    {
        $this->game->setPtitarMemory('Session 3 : le groupe a vaincu Sargha.')->setNotes('Rendez-vous à Valdrakken')->setMjNotes('Le traître est Bob');
        $this->em->persist(new Message($this->bob, null, 'Tu connais Sargha ?', true));
        $this->em->persist(new Message(null, $this->bob, 'Clic ! Vaincue par vous.', true));
        $this->em->persist(new Message($this->alice, null, 'Et maintenant ?', true));
        $this->em->persist(new Message($this->alice, null, 'Message de groupe, pas pour Ptitar'));
        $this->em->flush();

        // search refused (429), first model overloaded (503), the second one answers without search
        $sent = [];
        $replies = [new JsonMockResponse([], ['http_code' => 429]), new JsonMockResponse([], ['http_code' => 503]),
            new JsonMockResponse(['steps' => [['type' => 'thought'], ['type' => 'model_output', 'content' => [['type' => 'text', 'text' => 'Ding !']]]]])];
        $http = new MockHttpClient(function ($method, $url, $options) use (&$sent, &$replies) {
            $sent[] = json_decode($options['body'], true);
            return array_shift($replies);
        });
        $ptitar = new Ptitar($this->em, $http, new NullLogger(), static::getContainer()->get(\App\Service\PushNotifier::class), new \Symfony\Component\Cache\Adapter\ArrayAdapter(), 'key', 'first, second');

        self::assertSame('Ding !', $ptitar->answer($this->alice));
        self::assertSame([['first', true], ['first', false], ['second', false]], array_map(fn ($b) => [$b['model'], isset($b['tools'])], $sent));
        $sent = end($sent);
        $system = $sent['system_instruction'];
        self::assertStringContainsString('vaincu Sargha', $system);
        self::assertStringContainsString('Valdrakken', $system);
        self::assertStringNotContainsString('traître', $system);
        self::assertSame(['user_input', 'model_output', 'user_input'], array_column($sent['input'], 'type'));
        self::assertStringNotContainsString('groupe', json_encode($sent['input'], \JSON_UNESCAPED_UNICODE));
        self::assertStringContainsString('Réponds maintenant à ' . $this->alice->getUsername(), json_encode($sent['input'], \JSON_UNESCAPED_UNICODE));
    }

    public function testPtitarNotebookIsMjOnly(): void
    {
        $this->post('/api/notes/ptitar', ['text' => 'hack'], $this->as($this->alice));
        self::assertResponseStatusCodeSame(404);

        $this->post('/api/notes/ptitar', ['text' => 'Révélation autorisée : ...'], $this->as($this->mj));
        self::assertSame('Révélation autorisée : ...', $this->reload($this->game)->getPtitarMemory());
    }

    /** A remark goes to the players' group (from Ptitar), the MJ gets it to read aloud; a failed call stays silent. */
    public function testRemarkInTheGroup(): void
    {
        $sent = [];
        $replies = [new JsonMockResponse([], ['http_code' => 500]), new JsonMockResponse(['steps' => [['type' => 'model_output', 'content' => [['type' => 'text', 'text' => 'Ding ! Quel butin !']]]]])];
        $http = new MockHttpClient(function ($method, $url, $options) use (&$sent, &$replies) {
            $sent[] = json_decode($options['body'], true);
            return array_shift($replies);
        });
        $ptitar = new Ptitar($this->em, $http, new NullLogger(), static::getContainer()->get(\App\Service\PushNotifier::class), new \Symfony\Component\Cache\Adapter\ArrayAdapter(), 'key', 'first');

        $ptitar->speakUp($this->game, 'Le groupe vient de trouver un butin très rare : Épée');
        self::assertSame(0, $this->em->getRepository(Message::class)->count([]));
        $ptitar->speakUp($this->game, 'Le groupe vient de trouver un butin très rare : Épée');
        self::assertStringContainsString('Épée', json_encode(end($sent)['input'], \JSON_UNESCAPED_UNICODE));

        $this->as($this->alice);
        $this->client->request('GET', '/api/chat');
        $data = json_decode($this->client->getResponse()->getContent(), true);
        self::assertSame([[-1, 0, 'Ding ! Quel butin !']], array_map(fn ($m) => [$m['from'], $m['to'], $m['body']], $data['messages']));
        self::assertArrayNotHasKey('say', $data);

        $this->as($this->mj);
        $this->client->request('GET', '/api/chat');
        $data = json_decode($this->client->getResponse()->getContent(), true);
        self::assertSame([], $data['messages']);
        self::assertSame(['Ding ! Quel butin !'], array_column($data['say'], 'body'));
    }

    /** One remark per quiet window, a character down always gets one. */
    public function testRemarkCooldown(): void
    {
        $calls = 0;
        $http = new MockHttpClient(function () use (&$calls) {
            ++$calls;
            return new JsonMockResponse(['steps' => [['type' => 'model_output', 'content' => [['type' => 'text', 'text' => 'Bzzt']]]]]);
        });
        $cache = new \Symfony\Component\Cache\Adapter\ArrayAdapter();
        $make = fn () => new Ptitar($this->em, $http, new NullLogger(), static::getContainer()->get(\App\Service\PushNotifier::class), $cache, 'key', 'first');
        $terminate = fn (Ptitar $p) => $p->onTerminate(new \Symfony\Component\HttpKernel\Event\TerminateEvent(static::$kernel, new \Symfony\Component\HttpFoundation\Request(), new \Symfony\Component\HttpFoundation\Response()));

        foreach ([['Gros dégâts', false, 1], ['Critique', false, 1], ['Alice à 0 PV', true, 2]] as [$what, $always, $expected]) {
            $p = $make(); // one service per request
            $p->react($this->game, $what, $always);
            $terminate($p);
            self::assertSame($expected, $calls, $what);
        }
    }
}
