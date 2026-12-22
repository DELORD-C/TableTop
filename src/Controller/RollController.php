<?php

namespace App\Controller;

use App\Entity\Player;
use App\Entity\Roll;
use App\Service\DiceRoller;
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
    public function roll(Request $request, DiceRoller $roller, EntityManagerInterface $em): JsonResponse
    {
        /** @var Player $player */
        $player = $this->getUser();
        try {
            $result = $roller->roll((string) $request->request->get('formula'));
        } catch (\InvalidArgumentException $e) {
            return $this->json(['error' => $e->getMessage()], 422);
        }

        $target = $request->request->get('target');
        $roll = new Roll(
            $player,
            $result,
            $request->request->get('label') ?: null,
            is_numeric($target) ? (int) $target : null,
            $this->isGranted('ROLE_MJ') && $request->request->getBoolean('hidden'),
        );
        $em->persist($roll);
        $em->flush();

        return $this->json($roll->toArray());
    }
}
