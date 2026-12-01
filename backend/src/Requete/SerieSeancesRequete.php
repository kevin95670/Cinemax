<?php

namespace App\Requete;

use App\Entity\Seance;
use Symfony\Component\Validator\Constraints as Assert;

// Les données attendues pour programmer une série de séances :
// « ce film, dans cette salle, à cette heure, certains jours de la semaine, entre deux dates ».
class SerieSeancesRequete
{
    // Une série ne peut pas couvrir plus de 60 jours
    public const JOURS_MAXIMUM = 60;

    #[Assert\NotNull(message: 'Le film est obligatoire.')]
    public ?int $film_id = null;

    #[Assert\NotNull(message: 'Le cinéma est obligatoire.')]
    public ?int $cinema_id = null;

    #[Assert\NotBlank(message: 'La salle est obligatoire.')]
    #[Assert\Length(max: 50, maxMessage: 'Le nom de la salle est trop long.')]
    public string $salle = '';

    // "20:00" : l'heure de toutes les séances de la série
    #[Assert\Regex(pattern: '/^([01]\d|2[0-3]):[0-5]\d$/', message: "L'heure doit être au format HH:MM, par exemple 20:00.")]
    public string $heure = '';

    #[Assert\NotNull(message: 'La date de début est obligatoire.')]
    public ?\DateTimeImmutable $date_debut = null;

    #[Assert\NotNull(message: 'La date de fin est obligatoire.')]
    #[Assert\GreaterThanOrEqual(propertyPath: 'date_debut', message: 'La date de fin doit être le même jour ou après la date de début.')]
    public ?\DateTimeImmutable $date_fin = null;

    // Les jours de la semaine : 1 = lundi … 7 = dimanche (la numérotation ISO)
    #[Assert\Count(min: 1, minMessage: 'Choisissez au moins un jour de la semaine.')]
    #[Assert\All([new Assert\Choice(choices: [1, 2, 3, 4, 5, 6, 7], message: 'Ce jour de la semaine est invalide.')])]
    public array $jours = [];

    #[Assert\Choice(choices: Seance::LISTE_DES_VERSIONS, message: 'La version est invalide.')]
    public string $version = 'VF';

    #[Assert\Range(min: 1, max: 1000, notInRangeMessage: 'Le nombre de places doit être entre 1 et 1000.')]
    public int $nombre_places = 100;
}