<?php

namespace App\Requete;

use App\Entity\Film;
use Symfony\Component\Validator\Constraints as Assert;

// Les données attendues pour créer ou modifier un film (l'affiche se dépose à part).
class FilmRequete
{
    #[Assert\NotBlank(message: 'Le titre est obligatoire.')]
    #[Assert\Length(max: 255, maxMessage: 'Le titre ne peut pas dépasser 255 caractères.')]
    public string $titre = '';

    #[Assert\Choice(choices: Film::LISTE_DES_GENRES, message: "Ce genre n'existe pas.")]
    public string $genre = 'autre';

    #[Assert\Range(min: 1, max: 600, notInRangeMessage: 'La durée doit être entre 1 et 600 minutes.')]
    public int $duree_minutes = 0;

    #[Assert\NotNull(message: 'La date de sortie est obligatoire.')]
    public ?\DateTimeImmutable $date_sortie = null;

    #[Assert\Length(max: 5000, maxMessage: 'Le synopsis ne peut pas dépasser 5000 caractères.')]
    public ?string $synopsis = null;

    #[Assert\Length(max: 150, maxMessage: 'Le nom du réalisateur ne peut pas dépasser 150 caractères.')]
    public ?string $realisateur = null;

    #[Assert\Length(max: 255, maxMessage: 'La liste des acteurs ne peut pas dépasser 255 caractères.')]
    public ?string $acteurs = null;

    #[Assert\Url(protocols: ['http', 'https'], requireTld: true, message: "Ce lien n'est pas une adresse valide.")]
    #[Assert\Length(max: 255, maxMessage: 'Le lien ne peut pas dépasser 255 caractères.')]
    public ?string $bande_annonce_url = null;
}