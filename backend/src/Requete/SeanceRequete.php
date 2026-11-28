<?php

namespace App\Requete;

use App\Entity\Seance;
use Symfony\Component\Validator\Constraints as Assert;

// Les données attendues pour programmer ou modifier une séance.
class SeanceRequete
{
    #[Assert\NotNull(message: 'Le film est obligatoire.')]
    public ?int $film_id = null;

    #[Assert\NotNull(message: 'Le cinéma est obligatoire.')]
    public ?int $cinema_id = null;

    #[Assert\NotBlank(message: 'La salle est obligatoire.')]
    #[Assert\Length(max: 50, maxMessage: 'Le nom de la salle est trop long.')]
    public string $salle = '';

    // Le site envoie du texte ("2026-12-01T20:45") : Symfony le transforme en date.
    #[Assert\NotNull(message: "La date et l'heure sont obligatoires.")]
    #[Assert\GreaterThan('now', message: 'La séance doit être dans le futur.')]
    public ?\DateTimeImmutable $date_heure = null;

    #[Assert\Choice(choices: Seance::LISTE_DES_VERSIONS, message: 'La version est invalide.')]
    public string $version = 'VF';

    #[Assert\Range(min: 1, max: 1000, notInRangeMessage: 'Le nombre de places doit être entre 1 et 1000.')]
    public int $nombre_places = 100;
}