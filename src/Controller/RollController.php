<?php

namespace App\Controller;

use App\Entity\Player;
use App\Entity\Roll;
use App\Service\DiceRoller;
use App\Service\Ptitar;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsCsrfTokenValid;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[IsGranted('ROLE_USER')]
class RollController extends AbstractController
{
    /** Rolls server side (the result is authoritative), saves it for the table history (templates/includes/_rolls.html.twig). */
    #[Route('/api/roll', methods: ['POST'])]
    #[IsCsrfTokenValid('api', tokenKey: 'X-CSRF-Token', tokenSource: IsCsrfTokenValid::SOURCE_HEADER)]
    public function roll(Request $request, DiceRoller $roller, EntityManagerInterface $em, Ptitar $ptitar): JsonResponse
    {
        /** @var Player $player */
        $player = $this->getUser();
        try {
            $result = $roller->roll((string) $request->request->get('formula'));
        } catch (\InvalidArgumentException $e) {
            return $this->json(['error' => $e->getMessage()], 422);
        }

        $target = $request->request->get('target');
        $label = $request->request->get('label') ?: null;
        // test of one of the character's stats: the threshold comes from the sheet (stat + bonus / malus), not from the client
        $stat = $request->request->get('stat');
        if (null !== $stat) {
            $test = $player->getTests()[$stat] ?? null;
            if (!$test) {
                return $this->json(['error' => 'Stat inconnue'], 422);
            }
            $result = $roller->roll('1d100');
            $target = $test['target'];
            $label = $test['label'] . ($test['mod'] ? sprintf(' %+d', $test['mod']) : '');
        }
        $roll = new Roll(
            $player,
            $result,
            $label,
            is_numeric($target) ? (int) $target : null,
            $this->isGranted('ROLE_MJ') && $request->request->getBoolean('hidden'),
        );
        $em->persist($roll);
        $em->flush();

        // a player's natural 01 / 100 on a d100: Ptitar may comment
        $group = $result['groups'][0] ?? null;
        if (!$this->isGranted('ROLE_MJ') && 1 === \count($result['groups']) && 100 === $group['faces'] && 1 === \count($group['values'])
            && \in_array($group['values'][0], [1, 100], true)) {
            $ptitar->react($player->getGame(), \sprintf('%s vient de faire un %s au d100%s', $player->getName() ?: $player->getUsername(),
                1 === $group['values'][0] ? '01, une réussite critique' : '100, un échec critique', $label ? " (jet : $label)" : ''));
        }

        return $this->json($roll->toArray());
    }
}
