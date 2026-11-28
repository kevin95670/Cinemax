<?php

namespace App\Entity;

use App\Repository\SeanceRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Serializer\Attribute\Groups;
use Symfony\Component\Serializer\Attribute\SerializedName;

// Une séance = la projection d'un film dans un cinéma, à une date et une heure.
// C'est la pièce centrale de Cinemax : elle relie un film et un cinéma.
#[ORM\Entity(repositoryClass: SeanceRepository::class)]
#[ORM\Table(name: 'seance')]
class Seance
{
    // VF : version française. VOST : version originale sous-titrée.
    public const LISTE_DES_VERSIONS = ['VF', 'VOST'];

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    #[Groups(['lecture'])]
    public ?int $id = null;

    // onDelete CASCADE : si le film (ou le cinéma) est supprimé, ses séances aussi.
    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    #[Groups(['lecture'])]
    public ?Film $film = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    #[Groups(['lecture'])]
    public ?Cinema $cinema = null;

    #[ORM\Column(length: 50)]
    #[Groups(['lecture'])]
    public string $salle = '';

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE)]
    #[Groups(['lecture'])]
    public ?\DateTimeImmutable $date_heure = null;

    #[ORM\Column(length: 10)]
    #[Groups(['lecture'])]
    public string $version = 'VF';

    // La capacité : le nombre de places de la salle pour cette séance.
    // Les places restantes (capacité moins réservations) viendront avec les réservations.
    #[ORM\Column]
    #[Groups(['lecture'])]
    public int $nombre_places = 100;

    // « Ne plus jouer ce film » : la séance n'est pas supprimée, juste cachée au public.
    // Le gérant peut donc la remettre avec « Reprogrammer ce film ».
    #[ORM\Column]
    #[Groups(['lecture'])]
    public bool $est_retiree = false;

        // Compteur : le nombre de places déjà réservées. Il n'est modifié que par les réservations
    // et les annulations, sous verrou (voir ReservationController).
    #[ORM\Column(options: ['default' => 0])]
    #[Groups(['lecture'])]
    public int $places_reservees = 0;

    // Calculé, pas stocké. Le serializer ne sait lire qu'une méthode qui commence par "get" :
    // c'est pourquoi celle-ci ne suit pas notre convention en snake_case.
    // #[SerializedName] : elle sort dans le JSON sous le nom "places_restantes".
    #[Groups(['lecture'])]
    #[SerializedName('places_restantes')]
    public function getPlacesRestantes(): int
    {
        return max(0, $this->nombre_places - $this->places_reservees);
    }
}