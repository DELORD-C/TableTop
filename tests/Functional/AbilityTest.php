<?php

namespace App\Tests\Functional;

use App\Entity\Ability;

class AbilityTest extends TableTestCase
{
    public function testPassiveIsOnlyADescription(): void
    {
        $token = $this->as($this->mj);
        $this->post('/api/player/' . $this->alice->getId() . '/ability', ['type' => 'passive', 'title' => 'Peau dure', 'effects' => ['PC' => 2, 'daily' => 1]], $token);
        $ability = $this->em->getRepository(Ability::class)->findOneBy(['title' => 'Peau dure']);
        self::assertSame([], $ability->getEffects());
        $this->client->request('GET', '/mj/player/edit/' . $this->alice->getId());
        self::assertSelectorNotExists('details.edit-ability [name="effects[PC]"]');
    }

    public function testPlayerChangesWaitForTheMj(): void
    {
        $token = $this->as($this->alice);
        $this->post('/api/player/' . $this->alice->getId() . '/ability', ['type' => 'active', 'title' => 'Boule de feu', 'description' => '2 PM',
            'effects' => ['PM' => 2, 'dmgDice' => 2, 'dmgFixed' => 1, 'daily' => 0, 'PV' => '']], $token);
        $ability = $this->em->getRepository(Ability::class)->findOneBy([]);
        self::assertSame(Ability::ADD, $ability->getPending());
        self::assertSame(['PM' => 2, 'dmgDice' => 2, 'dmgFixed' => 1], $ability->getEffects());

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
        self::assertSame('Grande boule de feu', $crawler->filter('.ability-name')->text());
        self::assertSame('Grande boule de feu', $crawler->filter('.edit-ability input[name=title]')->attr('value'));
        self::assertSame(['2 PM', '2d6 + 1'], $crawler->filter('.ability .fx')->each(fn ($chip) => trim($chip->text())));

        // effects edited with the rest wait too
        $this->post('/api/ability/' . $ability->getId() . '/update', ['title' => 'Grande boule de feu', 'effects' => ['PM' => 3, 'daily' => 1]], $token);
        $ability = $this->reload($ability);
        self::assertSame([['PM' => 2, 'dmgDice' => 2, 'dmgFixed' => 1], ['PM' => 3, 'daily' => 1]], [$ability->getEffects(), $ability->getShownEffects()]);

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

    public function testSheetChangesGoToTheCatalog(): void
    {
        $mjToken = $this->as($this->mj);
        $this->post('/api/player/' . $this->alice->getId() . '/ability', ['type' => 'active', 'title' => 'Frappe', 'effects' => ['PM' => 1]], $mjToken);
        $ability = $this->em->getRepository(Ability::class)->findOneBy(['title' => 'Frappe']);
        $rules = fn () => $this->em->find(\App\Entity\Game::class, $this->alice->getGame()->getId())->getRules();
        $this->em->clear();
        self::assertSame(['active', 'Frappe', '', ['PM' => 1], null], $rules()->ability('frappe'));

        // a player's edit reaches the catalog once approved
        $this->post('/api/ability/' . $ability->getId() . '/update', ['title' => 'Grosse frappe', 'description' => 'Aïe'], $this->as($this->alice));
        $this->em->clear();
        self::assertSame('Frappe', $rules()->ability('frappe')[1]);
        $this->post('/mj/requests/ability/' . $ability->getId() . '/approve', [], $this->as($this->mj));
        $this->em->clear();
        self::assertSame(['active', 'Grosse frappe', 'Aïe', ['PM' => 1], null], $rules()->ability('frappe'));
        self::assertNull($rules()->ability('grosse-frappe'));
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

    public function testLevelAbilitiesCantBeRemoved(): void
    {
        $ability = (new Ability($this->alice, 'passive', 'Rage', ''))->setRef('rage');
        $this->em->persist($ability);
        $this->em->flush();
        foreach ([$this->mj, $this->alice] as $user) {
            $this->post('/api/ability/' . $ability->getId() . '/delete', [], $this->as($user));
            self::assertResponseStatusCodeSame(400);
        }
        self::assertNull($this->state($ability)[2]);
    }

    public function testApprovedEditBringsItsEffects(): void
    {
        $ability = new Ability($this->alice, 'active', 'Soin', '', ['PM' => 1]);
        $ability->propose(Ability::EDIT, 'Soin', '', ['PM' => 2, 'daily' => 'on', 'nope' => 4]);
        self::assertSame(['PM' => 1], $ability->getEffects());
        $ability->approve();
        self::assertSame(['PM' => 2, 'daily' => 1], $ability->getEffects());
        self::assertFalse($ability->propose(Ability::EDIT, 'Soin', '', ['daily' => 1, 'PM' => 2])); // same as now: nothing to ask
    }

    public function testIconWaitsForTheMjThenReachesTheCatalog(): void
    {
        $this->post('/api/player/' . $this->alice->getId() . '/ability', ['type' => 'active', 'title' => 'Éclair', 'icon' => 'spell_nature_lightning'], $this->as($this->mj));
        $ability = $this->em->getRepository(Ability::class)->findOneBy(['title' => 'Éclair']);
        self::assertSame('spell_nature_lightning', $ability->getIcon());
        $rules = fn () => $this->em->find(\App\Entity\Game::class, $this->alice->getGame()->getId())->getRules();
        self::assertSame(['active', 'Éclair', '', [], 'spell_nature_lightning'], $rules()->ability('eclair'));

        // a player's new icon waits, an unknown one is dropped
        $this->post('/api/ability/' . $ability->getId() . '/update', ['icon' => 'spell_frost_frostbolt02'], $this->as($this->alice));
        $ability = $this->reload($ability);
        self::assertSame(['spell_nature_lightning', 'spell_frost_frostbolt02'], [$ability->getIcon(), $ability->getShownIcon()]);
        $this->post('/mj/requests/ability/' . $ability->getId() . '/approve', [], $this->as($this->mj));
        $this->em->clear();
        self::assertSame('spell_frost_frostbolt02', $rules()->ability('eclair')[4]);
        $this->post('/api/ability/' . $ability->getId() . '/update', ['icon' => '../../etc/passwd'], $this->as($this->mj));
        self::assertNull($this->reload($ability)->getIcon());
        self::assertSame(['active', 'Éclair', ''], $this->em->find(\App\Entity\Game::class, $this->alice->getGame()->getId())->getRules()->toArray()['abilities']['eclair']);
    }

    public function testWhatCantBePaidIsGreyedAndListedLast(): void
    {
        $this->alice->setPM(1);
        $this->em->persist(new Ability($this->alice, 'active', 'Cher', '', ['PM' => 2]));
        $this->em->persist(new Ability($this->alice, 'active', 'Juste', '', ['PM' => 1]));
        $this->em->flush();

        $this->as($this->alice);
        $crawler = $this->client->request('GET', '/');
        self::assertSame(['Juste', 'Cher'], $crawler->filter('.fight-abilities .ability-name')->each(fn ($name) => $name->text()));
        self::assertSame('Cher', $crawler->filter('.fight-abilities .is-unaffordable .ability-name')->text());
    }

    private function state(Ability $ability): array
    {
        $this->em->clear();
        $ability = $this->em->find(Ability::class, $ability->getId());
        return [$ability->getTitle(), $ability->getDescription(), $ability->getPending()];
    }
}
