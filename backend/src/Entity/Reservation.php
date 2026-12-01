<?php

namespace App\Entity;

use App\Repository\ReservationRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Serializer\Attribute\Groups;

// Des places réservées par un spectateur sur une séance.
// Le paiement se fait à l'accueil du cinéma : Cinemax n'enregistre aucun paiement.
#[ORM\Entity(repositoryClass: ReservationRepository::class)]
#[ORM\Table(name: 'reservation')]
class Reservation
{
    public const PLACES_MAX = 6;

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    #[Groups(['lecture'])]
    public ?int $id = null;

    // Pas de #[Groups] : la réservation ne montre pas l'utilisateur dans le JSON.
    // Si le compte est supprimé, la réservation reste (statistiques du gérant) mais devient anonyme.
    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: true, onDelete: 'SET NULL')]
    public ?Utilisateur $utilisateur = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    #[Groups(['lecture'])]
    public ?Seance $seance = null;

    #[ORM\Column]
    #[Groups(['lecture'])]
    public int $nombre_places = 1;

    // Le code montré à l'accueil du cinéma, par exemple CX-7K4M2. Unique dans la base.
    #[ORM\Column(length: 12, unique: true)]
    #[Groups(['lecture'])]
    public string $code = '';

    // Une réservation annulée n'est pas supprimée : on garde l'historique.
    #[ORM\Column]
    #[Groups(['lecture'])]
    public bool $est_annulee = false;

    // Pointage à l'accueil : le gérant a vu la personne et son code.
    #[ORM\Column(options: ['default' => false])]
    #[Groups(['lecture'])]
    public bool $est_venue = false;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE, nullable: true)]
    #[Groups(['lecture'])]
    public ?\DateTimeImmutable $venue_le = null;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE)]
    #[Groups(['lecture'])]
    public \DateTimeImmutable $cree_le;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE, nullable: true)]
    #[Groups(['lecture'])]
    public ?\DateTimeImmutable $annulee_le = null;

    public function __construct()
    {
        $this->cree_le = new \DateTimeImmutable();
    }

    // CX- puis 5 caractères. L'alphabet évite les caractères qu'on confond à l'oral ou à l'écrit
    // (0 et O, 1 et I).
    public static function generer_code(): string
    {
        $alphabet = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
        $code = '';

        for ($i = 0; $i < 5; $i++) {
            $code .= $alphabet[random_int(0, strlen($alphabet) - 1)];
        }

        return 'CX-' . $code;
    }
}