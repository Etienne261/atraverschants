<?php

namespace App\Controller;

use App\Entity\Blog;
use Doctrine\Persistence\ManagerRegistry;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;

class SitemapController extends AbstractController
{
    /**
     * @Route("/sitemap.xml", name="app_sitemap", defaults={"_format"="xml"}, methods={"GET"})
     */
    public function index(ManagerRegistry $doctrine): Response
    {
        $baseUrl = 'https://atraverschants74270.cheapo.fr';
        $projectDir = $this->getParameter('kernel.project_dir');
        $fallbackDate = '2026-12-20';

        $getLastMod = static function (array $relativePaths) use ($projectDir, $fallbackDate): string {
            $latest = 0;
            foreach ($relativePaths as $rel) {
                $full = $projectDir . '/' . $rel;
                if (is_file($full)) {
                    $mtime = filemtime($full);
                    if ($mtime !== false && $mtime > $latest) {
                        $latest = $mtime;
                    }
                }
            }
            return $latest > 0 ? date('Y-m-d', $latest) : $fallbackDate;
        };

        $staticRoutes = [
            ['route' => 'app_index', 'priority' => '1.0', 'tpl' => ['templates/app/index.html.twig', 'templates/App/index.html.twig']],
            ['route' => 'app_adult', 'priority' => '0.9', 'tpl' => ['templates/app/adultes.html.twig', 'templates/App/adultes.html.twig']],
            ['route' => 'app_children', 'priority' => '0.9', 'tpl' => ['templates/app/enfants.html.twig', 'templates/App/enfants.html.twig']],
            ['route' => 'app_voix', 'priority' => '0.8', 'tpl' => ['templates/app/voix.html.twig', 'templates/App/voix.html.twig']],
            ['route' => 'app_soprane', 'priority' => '0.7', 'tpl' => ['templates/app/soprane.html.twig', 'templates/App/soprane.html.twig']],
            ['route' => 'app_alto', 'priority' => '0.7', 'tpl' => ['templates/app/alto.html.twig', 'templates/App/alto.html.twig']],
            ['route' => 'app_tenor', 'priority' => '0.7', 'tpl' => ['templates/app/tenor.html.twig', 'templates/App/tenor.html.twig']],
            ['route' => 'app_basse', 'priority' => '0.7', 'tpl' => ['templates/app/basse.html.twig', 'templates/App/basse.html.twig']],
            ['route' => 'app_events', 'priority' => '0.9', 'tpl' => ['templates/app/events.html.twig', 'templates/App/events.html.twig']],
            ['route' => 'app_program', 'priority' => '0.8', 'tpl' => ['templates/app/program.html.twig', 'templates/App/program.html.twig']],
            ['route' => 'app_tarif', 'priority' => '0.8', 'tpl' => ['templates/app/tarif.html.twig', 'templates/App/tarif.html.twig']],
            ['route' => 'app_about', 'priority' => '0.8', 'tpl' => ['templates/app/about.html.twig', 'templates/App/about.html.twig']],
            ['route' => 'blog_index', 'priority' => '0.8', 'tpl' => ['templates/blog/index.html.twig']],
            ['route' => 'contact_index', 'priority' => '0.8', 'tpl' => ['templates/contact/index.html.twig']],
        ];

        $urls = [];
        foreach ($staticRoutes as $item) {
            $path = $this->generateUrl($item['route'], [], UrlGeneratorInterface::ABSOLUTE_PATH);
            $urls[] = [
                'loc' => $baseUrl . $path,
                'lastmod' => $getLastMod($item['tpl']),
                'priority' => $item['priority'],
            ];
        }

        $blogLastMod = $getLastMod(['templates/blog/show.html.twig']);
        try {
            $blogs = $doctrine->getRepository(Blog::class)->findBy([], ['id' => 'DESC']);
            foreach ($blogs as $blog) {
                $path = $this->generateUrl('blog_show', ['id' => $blog->getId()], UrlGeneratorInterface::ABSOLUTE_PATH);
                $urls[] = [
                    'loc' => $baseUrl . $path,
                    'lastmod' => $blogLastMod,
                    'priority' => '0.6',
                ];
            }
        } catch (\Throwable $e) {
            // Garde au minimum toutes les routes statiques si la BDD est indisponible
        }

        $xml = "<?xml version=\"1.0\" encoding=\"UTF-8\"?>\n";
        $xml .= "<urlset xmlns=\"http://www.sitemaps.org/schemas/sitemap/0.9\">\n";
        foreach ($urls as $u) {
            $xml .= "  <url>\n";
            $xml .= '    <loc>' . htmlspecialchars($u['loc'], ENT_XML1 | ENT_QUOTES, 'UTF-8') . "</loc>\n";
            $xml .= '    <lastmod>' . $u['lastmod'] . "</lastmod>\n";
            $xml .= '    <priority>' . $u['priority'] . "</priority>\n";
            $xml .= "  </url>\n";
        }
        $xml .= "</urlset>\n";

        $response = new Response($xml, 200);
        $response->headers->set('Content-Type', 'application/xml; charset=UTF-8');
        return $response;
    }
}
