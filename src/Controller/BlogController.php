<?php

namespace App\Controller;

use App\Entity\Blog;
use App\Entity\ImagesBlog;
use App\Form\BlogType;
use Doctrine\Persistence\ManagerRegistry;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;

/**
 * @Route("/blog")
 */
class BlogController extends AbstractController
{
    private const ALLOWED_IMAGE_EXTENSIONS = ['jpg', 'jpeg', 'png', 'webp', 'gif'];
    private const MAX_IMAGE_SIZE_BYTES = 5 * 1024 * 1024;

    /**
     * @Route("/", name="blog_index", methods={"GET"})
     */
    public function index(ManagerRegistry $doctrine): Response
    {
        $repository = $doctrine->getRepository(Blog::class);
        $blogs = $repository->findBy([], ['id' => 'DESC'], 3);
        return $this->render('blog/index.html.twig', ['blogs' => $blogs]);
    }

    /**
     * @Route("/ajouter", name="blog_add", methods={"GET","POST"})
     */
    public function add(ManagerRegistry $doctrine, Request $request): Response
    {
        $this->denyAccessUnlessGranted('ROLE_ADMIN');

        $em = $doctrine->getManager();
        $blog = new Blog();
        $form = $this->createForm(BlogType::class, $blog);
        $form->handleRequest($request);
        if ($form->isSubmitted() && $form->isValid()) {
            $imagesBlog = $form->get('imagesBlog')->getData() ?? [];
            foreach ($imagesBlog as $imageBlog) {
                $ext = strtolower((string) $imageBlog->guessExtension());
                if (!in_array($ext, self::ALLOWED_IMAGE_EXTENSIONS, true) || $imageBlog->getSize() > self::MAX_IMAGE_SIZE_BYTES) {
                    continue;
                }
                $fichier = bin2hex(random_bytes(16)) . '.' . $ext;
                $imageBlog->move($this->getParameter('ImagesBlog_directory'), $fichier);
                $img = new ImagesBlog();
                $img->setName($fichier);
                $blog->addImageBlog($img);
            }
            $em->persist($blog);
            $em->flush();
            return $this->redirectToRoute('blog_index');
        }
        return $this->render('blog/add.html.twig', ['form' => $form->createView()]);
    }

    /**
     * @Route("/{id}", name="blog_show", methods={"GET"}, requirements={"id":"\d+"})
     */
    public function show(int $id, ManagerRegistry $doctrine): Response
    {
        $blog = $doctrine->getRepository(Blog::class)->find($id);
        if (!$blog) {
            throw $this->createNotFoundException('Article introuvable.');
        }
        return $this->render('blog/show.html.twig', ['blog' => $blog]);
    }

    /**
     * @Route("/{id}/editer", name="blog_edit", methods={"GET","POST"}, requirements={"id":"\d+"})
     */
    public function edit(int $id, ManagerRegistry $doctrine, Request $request): Response
    {
        $this->denyAccessUnlessGranted('ROLE_ADMIN');

        $repository = $doctrine->getRepository(Blog::class);
        $em = $doctrine->getManager();
        $blog = $repository->find($id);
        if (!$blog) {
            throw $this->createNotFoundException('Article introuvable.');
        }

        $form = $this->createForm(BlogType::class, $blog);
        $form->handleRequest($request);
        if ($form->isSubmitted() && $form->isValid()) {
            $imagesBlog = $form->get('imagesBlog')->getData() ?? [];
            foreach ($imagesBlog as $imageBlog) {
                $ext = strtolower((string) $imageBlog->guessExtension());
                if (!in_array($ext, self::ALLOWED_IMAGE_EXTENSIONS, true) || $imageBlog->getSize() > self::MAX_IMAGE_SIZE_BYTES) {
                    continue;
                }
                $fichier = bin2hex(random_bytes(16)) . '.' . $ext;
                $imageBlog->move($this->getParameter('ImagesBlog_directory'), $fichier);
                $img = new ImagesBlog();
                $img->setName($fichier);
                $blog->addImageBlog($img);
            }
            $em->persist($blog);
            $em->flush();
            return $this->redirectToRoute('blog_show', ['id' => $id]);
        }

        return $this->render('blog/edit.html.twig', ['form' => $form->createView()]);
    }

    /**
     * @Route("/{id}/supprimer", name="blog_delete", requirements={"id":"\d+"})
     */
    public function delete(int $id, ManagerRegistry $doctrine): Response
    {
        $this->denyAccessUnlessGranted('ROLE_ADMIN');

        $repository = $doctrine->getRepository(Blog::class);
        $em = $doctrine->getManager();
        $post = $repository->find($id);
        if (!$post) {
            return $this->redirectToRoute('blog_index');
        }
        $em->remove($post);
        $em->flush();
        return $this->redirectToRoute('blog_index');
    }

    /**
     * @Route("/supprimer/image/{id}", name="blog_delete_image", methods={"DELETE"}, requirements={"id":"\d+"})
     */
    public function deleteImage(int $id, ImagesBlog $ImagesBlog, Request $request, ManagerRegistry $doctrine): Response
    {
        $this->denyAccessUnlessGranted('ROLE_ADMIN');

        $data = json_decode($request->getContent(), true);
        if (!is_array($data) || empty($data['_token'])) {
            return new JsonResponse(['error' => 'Token invalid'], 400);
        }

        if ($this->isCsrfTokenValid('delete' . $ImagesBlog->getId(), (string) $data['_token'])) {
            $nom = basename((string) $ImagesBlog->getName());
            $path = $this->getParameter('ImagesBlog_directory') . '/' . $nom;
            if ($nom !== '' && is_file($path)) {
                @unlink($path);
            }
            $em = $doctrine->getManager();
            $em->remove($ImagesBlog);
            $em->flush();

            return new JsonResponse(['success' => 1]);
        }

        return new JsonResponse(['error' => 'Token invalid'], 400);
    }
}
