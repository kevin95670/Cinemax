<?php

namespace App\Requete;

use App\Entity\Cinema;
use Symfony\Component\Validator\Constraints as Assert;

// Les données attendues pour créer ou modifier un cinéma.
class CinemaRequete
{
    #[Assert\NotBlank(message: 'Le nom du cinéma est obligatoire.')]
    #[Assert\Length(max: 255, maxMessage: 'Le nom est trop long.')]
    public string $nom = '';

    #[Assert\NotBlank(message: "L'adresse est obligatoire.")]
    #[Assert\Length(max: 255, maxMessage: "L'adresse est trop longue.")]
    public string $adresse = '';

    #[Assert\NotBlank(message: 'La ville est obligatoire.')]
    #[Assert\Length(max: 100, maxMessage: 'Le nom de la ville est trop long.')]
    public string $ville = '';

    #[Assert\Range(min: 1, max: 30, notInRangeMessage: 'Le nombre de salles doit être entre 1 et 30.')]
    public int $nombre_salles = 1;

    #[Assert\PositiveOrZero(message: 'Le tarif ne peut pas être négatif.')]
    public int $tarif_plein_centimes = 0;

    #[Assert\PositiveOrZero(message: 'Le tarif ne peut pas être négatif.')]
    public int $tarif_reduit_centimes = 0;

    // All : chaque élément de la liste doit être un service connu
    #[Assert\All([new Assert\Choice(choices: Cinema::LISTE_DES_SERVICES, message: 'Service inconnu.')])]
    public array $services = [];
}