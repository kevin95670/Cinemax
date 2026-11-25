<?php

namespace App\Security;

use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Security\Core\Exception\AuthenticationException;
use Symfony\Component\Security\Http\EntryPoint\AuthenticationEntryPointInterface;

// Appelé quand une route protégée est demandée sans être connecté.
// Le site Vue lit ce 401 pour rediriger vers la page de connexion.
class PointEntreeApi implements AuthenticationEntryPointInterface
{
    public function start(Request $requete, ?AuthenticationException $exception = null): Response
    {
        return new JsonResponse(['message' => 'Vous devez être connecté.'], Response::HTTP_UNAUTHORIZED);
    }
}