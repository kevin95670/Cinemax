<?php

namespace App\Requete;

use Symfony\Component\Validator\Constraints as Assert;

// Les données pour changer son mot de passe
class MotDePasseRequete
{
    #[Assert\NotBlank(message: 'Le mot de passe actuel est obligatoire.')]
    public string $mot_de_passe_actuel = '';

    #[Assert\Length(min: 8, minMessage: 'Le nouveau mot de passe doit contenir au moins 8 caractères.')]
    public string $nouveau_mot_de_passe = '';

    #[Assert\IdenticalTo(propertyPath: 'nouveau_mot_de_passe', message: 'Les deux mots de passe ne sont pas identiques.')]
    public string $nouveau_mot_de_passe_confirmation = '';
}