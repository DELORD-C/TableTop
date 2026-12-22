<?php

namespace App\Controller\MJ;

use App\Security\GameVoter;
use Symfony\Component\Security\Http\Attribute\IsCsrfTokenValid;
use App\Entity\PNJ;
use App\Form\PNJType;
use App\Repository\PNJRepository;
use App\Repository\TokenRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/mj/pnj')]
#[IsGranted('ROLE_MJ')]
class PNJController extends AbstractController
{
    #[Route('/create')]
    function create (Request $request, EntityManagerInterface $em, TokenRepository $tokenRepository): Response
    {
        $pnj = new PNJ();
        $form = $this->createForm(PNJType::class, $pnj);

        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $game = $this->getUser()->getGame();
            $pnj = $form->getData();
            $pnj->setGame($game);
            $em->persist($pnj);
            $em->flush();
            return $this->redirectToRoute('app_mj_pnj_list');
        }

        return $this->render('mj/PNJ/create.html.twig', [
            'form' => $form->createView()
        ]);
    }

    #[Route('/list')]
    function list (PNJRepository $rep): Response
    {
        $pnjs = $rep->findBy(['game' => $this->getUser()->getGame()], ['name' => \SortDirection::Ascending]);
        return $this->render('mj/PNJ/list.html.twig', [
            'pnjs' => $pnjs
        ]);
    }

    #[Route('/edit/{pnj}')]
    #[IsGranted(GameVoter::EDIT, 'pnj')]
    function edit (PNJ $pnj, EntityManagerInterface $em, Request $request): RedirectResponse|Response
    {
        $form = $this->createForm(PNJType::class, $pnj, ['attr' => [
            'class' => 'api-form',
            'update' => 'pnj/' . $pnj->getId()
        ]]);

        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $pnj = $form->getData();
            $em->persist($pnj);
            $em->flush();
            return $this->redirectToRoute('app_mj_pnj_list');
        }

        return $this->render('mj/PNJ/edit.html.twig', [
            'form' => $form->createView()
        ]);
    }

    #[Route('/delete/{pnj}', methods: ['POST'])]
    #[IsCsrfTokenValid('api')]
    #[IsGranted(GameVoter::EDIT, 'pnj')]
    function delete (Pnj $pnj, EntityManagerInterface $em): RedirectResponse
    {
        $em->remove($pnj);
        $em->flush();

        return $this->redirectToRoute('app_mj_pnj_list');
    }

    #[Route('/duplicate/{pnj}', methods: ['POST'])]
    #[IsCsrfTokenValid('api')]
    #[IsGranted(GameVoter::EDIT, 'pnj')]
    function duplicate(PNJ $pnj, EntityManagerInterface $em, PNJRepository $pnjs): RedirectResponse
    {
        // "Loup" / "Loup 2" -> first free "Loup N" in the game
        $base = preg_replace('/(-bis)+$| \d+$/', '', $pnj->getName());
        $taken = array_map(fn (PNJ $p) => $p->getName(), $pnjs->findBy(['game' => $pnj->getGame()]));
        for ($n = 2; \in_array("$base $n", $taken, true); ++$n);
        $newPnj = clone $pnj;
        $newPnj->setName("$base $n");
        $em->persist($newPnj);
        $em->flush();

        return $this->redirectToRoute('app_mj_pnj_list');
    }
}