<?php

namespace App\Controller\MJ;

use Symfony\Component\Security\Http\Attribute\IsCsrfTokenValid;
use App\Entity\Music;
use App\Form\MusicType;
use App\Repository\MusicRepository;
use App\Service\FileUploader;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/mj/music')]
#[IsGranted('ROLE_MJ')]
class MusicController extends AbstractController
{
    #[Route('/create')]
    function create (
        Request $request,
        EntityManagerInterface $em,
        MusicRepository $musicRepository,
        FileUploader $uploader
    ): RedirectResponse|Response
    {
        $music = new Music();
        $form = $this->createForm(MusicType::class, $music);

        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $songs = $form->get('file')->getData();
            $type = $form->get('list')->getData();
            if ($songs) {
                foreach ($songs as $song) {
                    $music = new Music();
                    $music->setFile($uploader->upload($song, null, 'music'));
                    $music->setList($type);
                    $em->persist($music);
                }
            }
            $em->flush();

            return $this->redirectToRoute('app_mj_music_list');
        }

        return $this->render('mj/music/create.html.twig', [
            'form' => $form
        ]);
    }

    /** One board: search, drag a track to another list, rename it inline, drop files on a list to upload them there (assets/js/music.js). */
    #[Route('/list')]
    function list (MusicRepository $rep): Response
    {
        $lists = array_fill_keys(array_keys(Music::LISTS), []);
        foreach ($rep->findAll() as $music) {
            $lists[$music->getList()][] = $music;
        }
        foreach ($lists as &$musics) {
            usort($musics, fn (Music $a, Music $b) => strnatcasecmp($a->getName(), $b->getName()));
        }

        return $this->render('mj/music/list.html.twig', [
            'lists' => $lists,
            'form' => $this->createForm(MusicType::class, new Music(), ['action' => $this->generateUrl('app_mj_music_create')]),
        ]);
    }

    /** Fetch from the board: list and/or title (an empty title goes back to the file name). */
    #[Route('/update/{music}', methods: ['POST'])]
    #[IsCsrfTokenValid('api', tokenKey: 'X-CSRF-Token', tokenSource: IsCsrfTokenValid::SOURCE_HEADER)]
    function update (Music $music, Request $request, EntityManagerInterface $em): JsonResponse
    {
        $payload = $request->getPayload();
        if ($payload->has('list')) {
            $list = $payload->getInt('list');
            if (!isset(Music::LISTS[$list])) {
                throw new BadRequestHttpException('Unknown list');
            }
            $music->setList($list);
        }
        if ($payload->has('title')) {
            $title = mb_substr(trim($payload->getString('title')), 0, 255);
            $music->setTitle('' === $title ? null : $title);
        }
        $em->flush();

        return $this->json(['name' => $music->getName(), 'list' => $music->getList()]);
    }

    #[Route('/delete/{music}', methods: ['POST'])]
    #[IsCsrfTokenValid('api', tokenKey: 'X-CSRF-Token', tokenSource: IsCsrfTokenValid::SOURCE_HEADER)]
    function delete (Music $music, EntityManagerInterface $em, FileUploader $uploader): JsonResponse
    {
        $uploader->remove($music->getFile(), 'music');
        $em->remove($music);
        $em->flush();

        return $this->json(null);
    }
}