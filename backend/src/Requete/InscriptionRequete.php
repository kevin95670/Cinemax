<?php

namespace App\Requete;

use App\Entity\Utilisateur;
use Symfony\Component\Validator\Constraints as Assert;

// Les données attendues pour créer un compte. Symfony remplit cet objet avec le JSON reçu
// et vérifie les règles AVANT d'entrer dans le contrôleur : si une règle échoue,
// il répond 422 tout seul (comme $request->validate() dans Laravel).
class InscriptionRequete
{
    #[Assert\NotBlank(message: 'Le nom est obligatoire.')]
    #[Assert\Length(max: 255, maxMessage: 'Le nom est trop long.')]
    public string $nom = '';

    #[Assert\NotBlank(message: "L'adresse e-mail est obligatoire.")]
    #[Assert\Email(message: "Cette adresse e-mail n'est pas valide.")]
    public string $email = '';

    #[Assert\Length(min: 8, minMessage: 'Le mot de passe doit contenir au moins 8 caractères.')]
    public string $mot_de_passe = '';

    // Équivalent de la règle "confirmed" de Laravel
    #[Assert\IdenticalTo(propertyPath: 'mot_de_passe', message: 'Les deux mots de passe ne sont pas identiques.')]
    public string $mot_de_passe_confirmation = '';

    #[Assert\Choice(choices: Utilisateur::ROLES_POSSIBLES, message: 'Le type de compte est invalide.')]
    public string $role = Utilisateur::ROLE_SPECTATEUR;
}