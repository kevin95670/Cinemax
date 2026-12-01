<?php

namespace App\Requete;

use Symfony\Component\Validator\Constraints as Assert;

class MotDePasseOublieRequete
{
    #[Assert\NotBlank(message: "L'adresse e-mail est obligatoire.")]
    #[Assert\Email(message: "Cette adresse e-mail n'est pas valide.")]
    public string $email = '';
}