<?php

namespace App\Requete;

use Symfony\Component\Validator\Constraints as Assert;

class ReinitialisationRequete
{
    #[Assert\NotBlank(message: 'Le lien est incomplet.')]
    public string $jeton = '';

    #[Assert\Length(min: 8, minMessage: 'Le mot de passe doit contenir au moins 8 caractères.')]
    public string $nouveau_mot_de_passe = '';

    #[Assert\IdenticalTo(propertyPath: 'nouveau_mot_de_passe', message: 'Les deux mots de passe ne sont pas identiques.')]
    public string $nouveau_mot_de_passe_confirmation = '';
}