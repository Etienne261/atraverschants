<?php

namespace App\Controller;

use App\Entity\Images;
use App\Entity\Song;
use App\Form\SongType;
use Doctrine\Persistence\ManagerRegistry;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;

/**
 * @Route("/chansons")
 */
class SongController extends AbstractController
{
    private const ALLOWED_IMAGE_EXTENSIONS = ['jpg', 'jpeg', 'png', 'webp', 'gif'];
    private const MAX_IMAGE_SIZE_BYTES = 5 * 1024 * 1024;

    /**
     * @Route("/", name="song_index", methods={"GET"})
     */
    public function index(ManagerRegistry $doctrine): Response
    {
        $this->denyAccessUnlessGranted('ROLE_USER');

        $repository = $doctrine->getRepository(Song::class);
        $songs = $repository->findBy([], ['name' => 'ASC']);
        return $this->render('song/index.html.twig', ['songs' => $songs]);
    }

    /**
     * @Route("/ajouter", name="song_add", methods={"GET","POST"})
     */
    public function add(ManagerRegistry $doctrine, Request $request): Response
    {
        $this->denyAccessUnlessGranted('ROLE_ADMIN');

        $em = $doctrine->getManager();
        $song = new Song();
        $form = $this->createForm(SongType::class, $song);
        $form->handleRequest($request);
        if ($form->isSubmitted() && $form->isValid()) {
            $images = $form->get('images')->getData() ?? [];
            foreach ($images as $image) {
                $ext = strtolower((string) $image->guessExtension());
                if (!in_array($ext, self::ALLOWED_IMAGE_EXTENSIONS, true) || $image->getSize() > self::MAX_IMAGE_SIZE_BYTES) {
                    continue;
                }
                $fichier = bin2hex(random_bytes(16)) . '.' . $ext;
                $image->move($this->getParameter('images_directory'), $fichier);
                $img = new Images();
                $img->setName($fichier);
                $song->addImage($img);
            }
            $em->persist($song);
            $em->flush();
            return $this->redirectToRoute('song_index');
        }
        return $this->render('song/add.html.twig', ['form' => $form->createView()]);
    }

    /**
     * @Route("/{id}", name="song_show", methods={"GET"}, requirements={"id":"\d+"})
     */
    public function show(int $id, ManagerRegistry $doctrine): Response
    {
        $this->denyAccessUnlessGranted('ROLE_USER');

        $song = $doctrine->getRepository(Song::class)->find($id);
        if (!$song) {
            throw $this->createNotFoundException('Chanson introuvable.');
        }
        return $this->render('song/show.html.twig', ['song' => $song]);
    }

    /**
     * @Route("/{id}/editer", name="song_edit", methods={"GET","POST"}, requirements={"id":"\d+"})
     */
    public function edit(int $id, ManagerRegistry $doctrine, Request $request): Response
    {
        $this->denyAccessUnlessGranted('ROLE_ADMIN');

        $repository = $doctrine->getRepository(Song::class);
        $em = $doctrine->getManager();
        $song = $repository->find($id);
        if (!$song) {
            throw $this->createNotFoundException('Chanson introuvable.');
        }

        $form = $this->createForm(SongType::class, $song);
        $form->handleRequest($request);
        if ($form->isSubmitted() && $form->isValid()) {
            $images = $form->get('images')->getData() ?? [];
            foreach ($images as $image) {
                $ext = strtolower((string) $image->guessExtension());
                if (!in_array($ext, self::ALLOWED_IMAGE_EXTENSIONS, true) || $image->getSize() > self::MAX_IMAGE_SIZE_BYTES) {
                    continue;
                }
                $fichier = bin2hex(random_bytes(16)) . '.' . $ext;
                $image->move($this->getParameter('images_directory'), $fichier);
                $img = new Images();
                $img->setName($fichier);
                $song->addImage($img);
            }
            $em->flush();
            return $this->redirectToRoute('song_show', ['id' => $id]);
        }

        return $this->render('song/edit.html.twig', ['form' => $form->createView()]);
    }

    /**
     * @Route("/{id}/supprimer", name="song_delete", requirements={"id":"\d+"})
     */
    public function delete(int $id, ManagerRegistry $doctrine): Response
    {
        $this->denyAccessUnlessGranted('ROLE_ADMIN');

        $repository = $doctrine->getRepository(Song::class);
        $em = $doctrine->getManager();
        $post = $repository->find($id);
        if (!$post) {
            return $this->redirectToRoute('song_index');
        }
        $em->remove($post);
        $em->flush();
        return $this->redirectToRoute('song_index');
    }

    /**
     * @Route("/supprimer/image/{id}", name="song_delete_image", methods={"DELETE"}, requirements={"id":"\d+"})
     */
    public function deleteImage(int $id, Images $image, Request $request, ManagerRegistry $doctrine): Response
    {
        $this->denyAccessUnlessGranted('ROLE_ADMIN');

        $data = json_decode($request->getContent(), true);
        if (!is_array($data) || empty($data['_token'])) {
            return new JsonResponse(['error' => 'Token invalid'], 400);
        }

        if ($this->isCsrfTokenValid('delete' . $image->getId(), (string) $data['_token'])) {
            $nom = basename((string) $image->getName());
            $path = $this->getParameter('images_directory') . '/' . $nom;
            if ($nom !== '' && is_file($path)) {
                @unlink($path);
            }
            $em = $doctrine->getManager();
            $em->remove($image);
            $em->flush();

            return new JsonResponse(['success' => 1]);
        }

        return new JsonResponse(['error' => 'Token invalid'], 400);
    }
}
