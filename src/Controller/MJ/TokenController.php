<?php

namespace App\Controller\MJ;

use Symfony\Component\Security\Http\Attribute\IsCsrfTokenValid;
use App\Entity\Player;
use App\Entity\PNJ;
use App\Entity\Token;
use App\Form\TokenType;
use App\Repository\TokenRepository;
use App\Service\FileUploader;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/mj/token')]
#[IsGranted('ROLE_MJ')]
class TokenController extends AbstractController
{
    #[Route('/create')]
    function create (
        Request $request,
        EntityManagerInterface $em,
        TokenRepository $tokenRepository,
        FileUploader $uploader
    ): RedirectResponse|Response
    {
        $token = new Token();
        $form = $this->createForm(TokenType::class, $token);

        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $token = $form->getData();
            $image = $form->get('image')->getData();

            if ($image) {
                $token->setImage($uploader->upload($image));
            }
            $em->persist($token);
            $em->flush();

            return $this->redirectToRoute('app_mj_token_list');
        }

        return $this->render('mj/token/create.html.twig', [
            'form' => $form->createView()
        ]);
    }

    #[Route('/list')]
    function list (TokenRepository $rep): Response
    {
        $tokens = $rep->findAll();
        return $this->render('mj/token/list.html.twig', [
            'tokens' => $tokens
        ]);
    }

    #[Route('/delete/{token}', methods: ['POST'])]
    #[IsCsrfTokenValid('api')]
    function delete (Token $token, EntityManagerInterface $em, FileUploader $uploader, TokenRepository $tokenRepository): RedirectResponse
    {
        $default = $tokenRepository->getDefault();
        if ($token === $default) {
            $this->addFlash('danger', 'Le token par défaut ne peut pas être supprimé.');
            return $this->redirectToRoute('app_mj_token_list');
        }

        // Players and PNJs using it fall back to the default token instead of blocking the delete
        foreach ([Player::class, PNJ::class] as $class) {
            $em->createQuery("UPDATE $class e SET e.token = :default WHERE e.token = :token")
                ->execute(['default' => $default, 'token' => $token]);
        }
        $uploader->remove($token->getImage());
        $em->remove($token);
        $em->flush();

        return $this->redirectToRoute('app_mj_token_list');
    }
}