<?php

namespace App\Requete;

use Symfony\Component\Validator\Constraints as Assert;

// Pour supprimer son compte, on confirme avec son mot de passe
class SuppressionCompteRequete
{
    #[Assert\NotBlank(message: 'Le mot de passe est obligatoire.')]
    public string $mot_de_passe = '';
}