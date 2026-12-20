<?php

namespace App\Controller;

use App\Entity\Files;
use App\Entity\Resource;
use App\Form\ResourceType;
use Doctrine\Persistence\ManagerRegistry;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;

/**
 * @Route("/ressource")
 */
class RessourceController extends AbstractController
{
    private const ALLOWED_FILE_EXTENSIONS = ['pdf', 'mp3', 'wav', 'ogg', 'webm', 'm4a', 'jpg', 'jpeg', 'png', 'webp', 'txt'];
    private const MAX_FILE_SIZE_BYTES = 20 * 1024 * 1024;

    /**
     * @Route("/", name="ressource_index", methods={"GET"})
     */
    public function index(ManagerRegistry $doctrine): Response
    {
        $this->denyAccessUnlessGranted('ROLE_USER');

        $repository = $doctrine->getRepository(Resource::class);
        $resources = $repository->findAll();
        return $this->render('ressource/index.html.twig', ['resources' => $resources]);
    }

    /**
     * @Route("/ajouter", name="ressource_add", methods={"GET","POST"})
     */
    public function add(ManagerRegistry $doctrine, Request $request): Response
    {
        $this->denyAccessUnlessGranted('ROLE_ADMIN');

        $em = $doctrine->getManager();
        $resource = new Resource();
        $form = $this->createForm(ResourceType::class, $resource);
        $form->handleRequest($request);
        if ($form->isSubmitted() && $form->isValid()) {
            $files = $form->get('files')->getData() ?? [];
            foreach ($files as $file) {
                $ext = strtolower((string) $file->guessExtension());
                if (!in_array($ext, self::ALLOWED_FILE_EXTENSIONS, true) || $file->getSize() > self::MAX_FILE_SIZE_BYTES) {
                    continue;
                }
                $fichier = bin2hex(random_bytes(16)) . '.' . $ext;
                $file->move($this->getParameter('files_directory'), $fichier);
                $img = new Files();
                $img->setName($fichier);
                $resource->addFile($img);
            }
            $em->persist($resource);
            $em->flush();
            return $this->redirectToRoute('ressource_index');
        }
        return $this->render('ressource/add.html.twig', ['formresource' => $form->createView()]);
    }

    /**
     * @Route("/{id}", name="ressource_show", methods={"GET"}, requirements={"id":"\d+"})
     */
    public function show(int $id, ManagerRegistry $doctrine): Response
    {
        $this->denyAccessUnlessGranted('ROLE_USER');

        $resource = $doctrine->getRepository(Resource::class)->find($id);
        if (!$resource) {
            throw $this->createNotFoundException('Ressource introuvable.');
        }
        return $this->render('ressource/show.html.twig', ['resource' => $resource]);
    }

    /**
     * @Route("/{id}/editer", name="ressource_edit", methods={"GET","POST"}, requirements={"id":"\d+"})
     */
    public function edit(int $id, ManagerRegistry $doctrine, Request $request): Response
    {
        $this->denyAccessUnlessGranted('ROLE_ADMIN');

        $repository = $doctrine->getRepository(Resource::class);
        $em = $doctrine->getManager();
        $resource = $repository->find($id);
        if (!$resource) {
            throw $this->createNotFoundException('Ressource introuvable.');
        }

        $form = $this->createForm(ResourceType::class, $resource);
        $form->handleRequest($request);
        if ($form->isSubmitted() && $form->isValid()) {
            $files = $form->get('files')->getData() ?? [];
            foreach ($files as $file) {
                $ext = strtolower((string) $file->guessExtension());
                if (!in_array($ext, self::ALLOWED_FILE_EXTENSIONS, true) || $file->getSize() > self::MAX_FILE_SIZE_BYTES) {
                    continue;
                }
                $fichier = bin2hex(random_bytes(16)) . '.' . $ext;
                $file->move($this->getParameter('files_directory'), $fichier);
                $img = new Files();
                $img->setName($fichier);
                $resource->addFile($img);
            }
            $em->persist($resource);
            $em->flush();
            return $this->redirectToRoute('ressource_show', ['id' => $id]);
        }

        return $this->render('ressource/edit.html.twig', ['formresource' => $form->createView()]);
    }

    /**
     * @Route("/{id}/supprimer", name="ressource_delete", requirements={"id":"\d+"})
     */
    public function delete(int $id, ManagerRegistry $doctrine): Response
    {
        $this->denyAccessUnlessGranted('ROLE_ADMIN');

        $repository = $doctrine->getRepository(Resource::class);
        $em = $doctrine->getManager();
        $post = $repository->find($id);
        if (!$post) {
            return $this->redirectToRoute('ressource_index');
        }
        $em->remove($post);
        $em->flush();
        return $this->redirectToRoute('ressource_index');
    }

    /**
     * @Route("/enregistrer", name="ressource_record", methods={"GET"})
     */
    public function record(): Response
    {
        $this->denyAccessUnlessGranted('ROLE_USER');

        return $this->render('song/record.html.twig');
    }
}
