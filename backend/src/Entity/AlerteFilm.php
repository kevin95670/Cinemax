<?php

namespace App\Entity;

use App\Repository\AlerteFilmRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

// « Prévenez-moi quand ce film sera joué près de chez moi ».
// On garde la position au moment de la demande : l'alerte reste valable même si la personne bouge.
#[ORM\Entity(repositoryClass: AlerteFilmRepository::class)]
#[ORM\Table(name: 'alerte_film')]
// Une seule alerte par personne et par film (réactiver met l'alerte à jour au lieu d'en ajouter une)
#[ORM\UniqueConstraint(columns: ['utilisateur_id', 'film_id'])]
class AlerteFilm
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    public ?int $id = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    public ?Utilisateur $utilisateur = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    public ?Film $film = null;

    #[ORM\Column]
    public float $latitude = 0.0;

    #[ORM\Column]
    public float $longitude = 0.0;

    #[ORM\Column]
    public int $rayon_km = 25;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE)]
    public \DateTimeImmutable $cree_le;

    public function __construct()
    {
        $this->cree_le = new \DateTimeImmutable();
    }
}