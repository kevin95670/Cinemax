<?php

namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

// En production, le site Vue construit (npm run build) est copié dans public/ et son index.html
// est renommé app.html. Toute adresse qui n'est pas /api ni un vrai fichier (/films/3, /connexion...)
// arrive ici : on renvoie app.html, et Vue Router affiche la bonne page.
// En développement, le site est servi par Vite (port 5173) : cette route ne sert à rien.
class AppController extends AbstractController
{
    #[Route(
        '/{chemin}',
        name: 'application_web',
        requirements: ['chemin' => '(?!api(/|$)|uploads/).*'],
        defaults: ['chemin' => ''],
        methods: ['GET'],
        priority: -100,
    )]
    public function site(#[Autowire('%kernel.project_dir%/public/app.html')] string $fichier): Response
    {
        if (!is_file($fichier)) {
            throw $this->createNotFoundException();
        }

        return new Response(file_get_contents($fichier), 200, ['Content-Type' => 'text/html; charset=utf-8']);
    }
}