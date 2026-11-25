<?php

namespace App\EventListener;

use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpKernel\Event\ExceptionEvent;
use Symfony\Component\HttpKernel\KernelEvents;
use Symfony\Component\Validator\Exception\ValidationFailedException;

// Un "écouteur" est appelé automatiquement quand un événement se produit :
// ici, quand une exception est levée. Si c'est une erreur de validation,
// on répond en JSON : { "message": "...", "errors": { "email": ["..."] } }
#[AsEventListener(event: KernelEvents::EXCEPTION)]
class EcouteurErreursValidation
{
    public function __invoke(ExceptionEvent $evenement): void
    {
        // Symfony enveloppe l'erreur de validation dans une exception HTTP : on regarde la précédente.
        $erreur_validation = $evenement->getThrowable()->getPrevious();

        if (! $erreur_validation instanceof ValidationFailedException) {
            return;   // pas une erreur de validation : on laisse Symfony faire
        }

        $erreurs = [];
        foreach ($erreur_validation->getViolations() as $violation) {
            $erreurs[$violation->getPropertyPath()][] = $violation->getMessage();
        }

        $evenement->setResponse(new JsonResponse([
            'message' => 'Les données envoyées ne sont pas valides.',
            'errors' => $erreurs,
        ], 422));
    }
}