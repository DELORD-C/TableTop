<?php

namespace App\Controller\MJ;

use App\DataClass\Conditions;
use App\DataClass\Rules;
use App\DataClass\WowIcons;
use App\Entity\Ability;
use App\Entity\Game;
use App\Service\Progression;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsCsrfTokenValid;
use Symfony\Component\Security\Http\Attribute\IsGranted;

/**
 * The MJ writes the character rules of the game (App\DataClass\Rules, stored on Game::$rules): what each level of a race,
 * a class (1 to 3) or a spec (from 4) gives, and the catalog of abilities. Every save is checked (Rules::errors), then
 * applied to the characters at once (Progression::apply with the previous rules).
 * A source is "race:Orc", "class:Guerrier" or "spec:Guerrier/Armes", passed as ?s=.
 */
#[Route('/mj/rules')]
#[IsGranted('ROLE_MJ')]
class RulesController extends AbstractController
{
    public function __construct(private readonly EntityManagerInterface $em, private readonly Progression $progression) {}

    #[Route('', name: 'app_mj_rules')]
    public function index(): Response
    {
        return $this->render('mj/rules/index.html.twig', ['rules' => $this->game()->getRules()]);
    }

    #[Route('/source', name: 'app_mj_rules_source')]
    public function source(Request $request): Response
    {
        $source = $request->query->getString('s');
        $rules = $this->game()->getRules();
        $levels = ($rules->source($source) ?? throw new NotFoundHttpException())['levels'] ?? [];
        [$from, $to] = Rules::levelRange($source);
        $next = $levels ? max(array_keys($levels)) + 1 : $from;

        return $this->render('mj/rules/source.html.twig', [
            'rules' => $rules,
            'source' => $source,
            'label' => strtr(explode(':', $source, 2)[1], ['/' => ' · ']),
            'levels' => $levels,
            'stats' => $rules->source($source)['stats'] ?? [],
            'grant' => $rules->source($source)['grant'] ?? [],
            'next' => $next <= $to ? $next : null,
        ]);
    }

    #[Route('/level', name: 'app_mj_rules_level', methods: ['POST'])]
    #[IsCsrfTokenValid('api')]
    public function level(Request $request): RedirectResponse
    {
        $source = $request->request->getString('s');
        $level = $request->request->getInt('level');
        [$from, $to] = Rules::levelRange($source);
        if ($level < $from || $level > $to) {
            $this->addFlash('danger', 'Niveau ' . $level . ' impossible ici' . ($to ? ' (de ' . $from . ' à ' . $to . ')' : ' : les races n\'ont pas de niveaux') . '.');
            return $this->redirectToRoute('app_mj_rules_source', ['s' => $source]);
        }
        $levels = $this->game()->getRules()->source($source)['levels'] ?? [];
        $data = $request->request->all();
        $levels[$level] = isset($data['choices']) || isset($data['add']) ? $this->readLevel($data) : [[]]; // a new level starts with one empty choice

        return $this->save(fn (Rules $rules) => $rules->withLevels($source, $levels), 'Niveau ' . $level . ' enregistré.', $source, $level);
    }

    /** Base stats of the race / class / spec, added to the others and to the levels; base abilities (a spec's replace its class's) */
    #[Route('/stats', name: 'app_mj_rules_stats', methods: ['POST'])]
    #[IsCsrfTokenValid('api')]
    public function stats(Request $request): RedirectResponse
    {
        $source = $request->request->getString('s');
        $this->game()->getRules()->source($source) ?? throw new NotFoundHttpException();
        $stats = [];
        foreach (array_keys(Rules::STATS) as $stat) {
            ($value = (int) ($request->request->all('stats')[$stat] ?? 0)) && $stats[$stat] = $value;
        }

        $grant = array_values(array_filter($request->request->all('grant')));

        return $this->save(
            fn (Rules $rules) => $rules->withStats($source, $stats)->withGrant($source, $grant),
            'Base enregistrée.',
            $source,
        );
    }

    #[Route('/level/delete', name: 'app_mj_rules_level_delete', methods: ['POST'])]
    #[IsCsrfTokenValid('api')]
    public function deleteLevel(Request $request): RedirectResponse
    {
        $source = $request->query->getString('s');
        $level = $request->query->getInt('level');
        $levels = $this->game()->getRules()->source($source)['levels'] ?? [];
        unset($levels[$level]);

        return $this->save(fn (Rules $rules) => $rules->withLevels($source, $levels), 'Niveau ' . $level . ' supprimé.', $source);
    }

    #[Route('/abilities', name: 'app_mj_rules_abilities')]
    public function abilities(): Response
    {
        return $this->render('mj/rules/abilities.html.twig', ['rules' => $this->game()->getRules()]);
    }

    /** Adds (no key) or edits an ability of the catalog; "delete" removes it, refused while a level still uses it */
    #[Route('/ability', name: 'app_mj_rules_ability', methods: ['POST'])]
    #[IsCsrfTokenValid('api')]
    public function ability(Request $request): RedirectResponse
    {
        $abilities = $this->game()->getRules()->toArray()['abilities'];
        $key = $request->request->getString('key');
        $title = mb_substr(trim($request->request->getString('title')), 0, 120);

        if ($request->request->has('delete')) {
            unset($abilities[$key]);
            $done = 'Capacité supprimée.';
        } elseif ('' === $title || !isset(Ability::TYPES[$request->request->getString('type')])) {
            $this->addFlash('danger', 'Titre et type obligatoires.');
            return $this->redirectToRoute('app_mj_rules_abilities');
        } else {
            '' === $key && $key = $this->game()->getRules()->newAbilityKey($title);
            $type = $request->request->getString('type');
            $abilities[$key] = Rules::entry($type, $title, trim($request->request->getString('description')), Ability::cleanEffects($request->request->all('effects'), $type), WowIcons::ability($request->request->getString('icon')));
            $done = 'Capacité « ' . $title . ' » enregistrée.';
        }

        return $this->save(fn (Rules $rules) => $rules->withAbilities($abilities), $done);
    }

    #[Route('/conditions', name: 'app_mj_rules_conditions')]
    public function conditions(): Response
    {
        return $this->render('mj/rules/conditions.html.twig', ['conditions' => $this->game()->getConditions()]);
    }

    /** Adds (no key) or edits a fight state (App\DataClass\Conditions::clean); "delete" removes it. States already on a combatant keep what they were. */
    #[Route('/condition', name: 'app_mj_rules_condition', methods: ['POST'])]
    #[IsCsrfTokenValid('api')]
    public function condition(Request $request): RedirectResponse
    {
        $conditions = $this->game()->getConditions();
        $key = $request->request->getString('key');
        $state = Conditions::clean($request->request->all());

        if ($request->request->has('delete')) {
            unset($conditions[$key]);
            $this->addFlash('success', 'État supprimé.');
        } elseif ('' === $state['name']) {
            $this->addFlash('danger', 'Nom obligatoire.');
        } else {
            isset($conditions[$key]) || $key = uniqid('s');
            $conditions[$key] = $state;
            $this->addFlash('success', 'État « ' . $state['name'] . ' » enregistré.');
        }
        $this->game()->setConditions($conditions);
        $this->em->flush();

        return $this->redirectToRoute('app_mj_rules_conditions');
    }

    /** One level of the form of source.html.twig, in the format of Rules: its choices, plus "add" / "remove" (index) of a choice */
    private function readLevel(array $data): array
    {
        $choices = [];
        foreach ((array) ($data['choices'] ?? []) as $row) {
            $choice = [];
            ($label = trim((string) ($row['label'] ?? ''))) && $choice['label'] = mb_substr($label, 0, 80);
            foreach (array_keys(Rules::STATS) as $stat) {
                ($gain = (int) ($row['stats'][$stat] ?? 0)) && $choice['stats'][$stat] = $gain;
            }
            ($grant = array_values(array_filter((array) ($row['grant'] ?? [])))) && $choice['grant'] = $grant;
            foreach (['points', 'create'] as $kind) {
                ($n = (int) ($row[$kind] ?? 0)) > 0 && $choice[$kind] = $n;
            }
            $choices[] = $choice;
        }
        if (isset($data['remove'])) {
            unset($choices[(int) $data['remove']]);
        }
        isset($data['add']) && $choices[] = [];
        return array_values($choices) ?: [[]];
    }

    /** Checks the new rules, stores them and brings every character of the game in line */
    private function save(callable $change, string $done, ?string $source = null, ?int $level = null): RedirectResponse
    {
        $game = $this->game();
        $was = $game->getRules();
        $rules = $change($was);
        if ($errors = $rules->errors()) {
            array_map(fn (string $error) => $this->addFlash('danger', $error), \array_slice($errors, 0, 5));
        } else {
            $game->setRules($rules);
            foreach ($game->getPlayers() as $player) {
                $this->progression->apply($player, $this->progression->snapshot($player), $was);
                $this->progression->refreshTexts($player);
            }
            $this->em->flush();
            $this->addFlash('success', $done);
        }

        return $source ? $this->redirect($this->generateUrl('app_mj_rules_source', ['s' => $source]) . ($level ? '#level-' . $level : '')) : $this->redirectToRoute('app_mj_rules_abilities');
    }

    private function game(): Game
    {
        return $this->getUser()->getGame();
    }
}
