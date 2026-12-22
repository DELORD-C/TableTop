<?php

namespace App\Tests\Functional;

use App\Entity\Ability;

class AbilityTest extends TableTestCase
{
    public function testPlayerChangesWaitForTheMj(): void
    {
        $token = $this->as($this->alice);
        $this->post('/api/player/' . $this->alice->getId() . '/ability', ['type' => 'active', 'title' => 'Boule de feu', 'description' => '2 PM'], $token);
        $ability = $this->em->getRepository(Ability::class)->findOneBy([]);
        self::assertSame(Ability::ADD, $ability->getPending());

        // editing an addition keeps it one request
        $this->post('/api/ability/' . $ability->getId() . '/update', ['description' => '3 PM'], $token);
        self::assertSame(['Boule de feu', '3 PM', Ability::ADD], $this->state($ability));

        $mjToken = $this->as($this->mj);
        self::assertSelectorTextContains('[data-live=requests-badge]', '1');
        $this->post('/mj/requests/ability/' . $ability->getId() . '/approve', [], $mjToken);
        self::assertSame(['Boule de feu', '3 PM', null], $this->state($ability));

        // an edit keeps the current text until approved, the player sees their proposal
        $token = $this->as($this->alice);
        $this->post('/api/ability/' . $ability->getId() . '/update', ['title' => 'Grande boule de feu'], $token);
        self::assertSame(['Boule de feu', '3 PM', Ability::EDIT], $this->state($ability));
        $crawler = $this->client->request('GET', '/character');
        self::assertSame('Grande boule de feu', $crawler->filter('.ability-title')->attr('value'));

        $mjToken = $this->as($this->mj);
        $this->post('/mj/requests/ability/' . $ability->getId() . '/reject', [], $mjToken);
        self::assertSame(['Boule de feu', '3 PM', null], $this->state($ability));

        // a removal deletes only once approved
        $token = $this->as($this->alice);
        $this->post('/api/ability/' . $ability->getId() . '/delete', [], $token);
        self::assertSame(Ability::REMOVE, $this->state($ability)[2]);
        $this->post('/mj/requests/ability/' . $ability->getId() . '/approve', [], $this->as($this->mj));
        self::assertCount(0, $this->em->getRepository(Ability::class)->findAll());
    }

    public function testMjChangesApplyAtOnceAndOthersAreOffLimits(): void
    {
        $mjToken = $this->as($this->mj);
        $this->post('/api/player/' . $this->alice->getId() . '/ability', ['type' => 'passive', 'title' => 'Vision nocturne'], $mjToken);
        $ability = $this->em->getRepository(Ability::class)->findOneBy([]);
        self::assertNull($ability->getPending());

        $bobToken = $this->as($this->bob);
        $this->post('/api/ability/' . $ability->getId() . '/delete', [], $bobToken);
        self::assertResponseStatusCodeSame(403);
        $this->post('/api/player/' . $this->alice->getId() . '/ability', ['type' => 'active', 'title' => 'X'], $bobToken);
        self::assertResponseStatusCodeSame(403);
    }

    private function state(Ability $ability): array
    {
        $this->em->clear();
        $ability = $this->em->find(Ability::class, $ability->getId());
        return [$ability->getTitle(), $ability->getDescription(), $ability->getPending()];
    }
}
