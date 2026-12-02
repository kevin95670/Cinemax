<?php

namespace App\Entity;

use App\Repository\AvisRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

// L'avis d'un spectateur sur un film qu'il a vu (une réservation non annulée sur une séance passée).
#[ORM\Entity(repositoryClass: AvisRepository::class)]
#[ORM\Table(name: 'avis')]
// Un seul avis par personne et par film (le renvoyer le modifie)
#[ORM\UniqueConstraint(columns: ['utilisateur_id', 'film_id'])]
class Avis
{
    public const NOTE_MIN = 1;
    public const NOTE_MAX = 5;
    public const COMMENTAIRE_MAX = 1000;

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    public ?int $id = null;

    // Supprimé avec le compte
    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    public ?Utilisateur $utilisateur = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    public ?Film $film = null;

    #[ORM\Column(type: Types::SMALLINT)]
    public int $note = 0;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    public ?string $commentaire = null;

    // Masqué par le gérant d'un cinéma qui joue le film : n'apparaît plus au public ni dans la moyenne
    #[ORM\Column(options: ['default' => false])]
    public bool $est_masque = false;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE)]
    public \DateTimeImmutable $cree_le;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE, nullable: true)]
    public ?\DateTimeImmutable $modifie_le = null;

    public function __construct()
    {
        $this->cree_le = new \DateTimeImmutable();
    }
}