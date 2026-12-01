<?php

namespace App\Requete;

use Symfony\Component\Validator\Constraints as Assert;

// Les données pour modifier son profil (pour l'instant : le nom)
class ProfilRequete
{
    #[Assert\NotBlank(message: 'Le nom est obligatoire.')]
    #[Assert\Length(max: 255, maxMessage: 'Le nom est trop long.')]
    public string $nom = '';
}