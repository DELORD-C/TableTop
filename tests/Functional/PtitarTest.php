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

        $sent = null;
        $http = new MockHttpClient(function ($method, $url, $options) use (&$sent) {
            $sent = json_decode($options['body'], true);
            return new JsonMockResponse(['candidates' => [['content' => ['parts' => [['text' => 'Ding !']]]]]]);
        });
        $ptitar = new Ptitar($this->em, $http, new NullLogger(), static::getContainer()->get(\App\Service\PushNotifier::class), 'key', 'model');

        self::assertSame('Ding !', $ptitar->answer($this->alice));
        $system = $sent['systemInstruction']['parts'][0]['text'];
        self::assertStringContainsString('vaincu Sargha', $system);
        self::assertStringContainsString('Valdrakken', $system);
        self::assertStringNotContainsString('traître', $system);
        self::assertSame(['user', 'model', 'user'], array_column($sent['contents'], 'role'));
        self::assertStringNotContainsString('groupe', json_encode($sent['contents'], \JSON_UNESCAPED_UNICODE));
        self::assertStringContainsString('Réponds maintenant à ' . $this->alice->getUsername(), json_encode($sent['contents'], \JSON_UNESCAPED_UNICODE));
    }

    public function testPtitarNotebookIsMjOnly(): void
    {
        $this->post('/api/notes/ptitar', ['text' => 'hack'], $this->as($this->alice));
        self::assertResponseStatusCodeSame(404);

        $this->post('/api/notes/ptitar', ['text' => 'Révélation autorisée : ...'], $this->as($this->mj));
        self::assertSame('Révélation autorisée : ...', $this->reload($this->game)->getPtitarMemory());
    }
}
