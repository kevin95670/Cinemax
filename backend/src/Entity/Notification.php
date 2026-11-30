<?php

namespace App\Entity;

use App\Repository\NotificationRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Serializer\Attribute\Groups;

// Une notification affichée dans la cloche de l'en-tête.
#[ORM\Entity(repositoryClass: NotificationRepository::class)]
#[ORM\Table(name: 'notification')]
class Notification
{
    // Les types de notification (d'autres s'ajouteront aux parties suivantes)
    public const TYPE_RESERVATION_ANNULEE = 'reservation_annulee';
    public const TYPE_FILM_PROGRAMME = 'film_programme';
    public const TYPE_PLACE_LIBEREE = 'place_liberee';
    public const TYPE_FILM_RETIRE = 'film_retire';

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    #[Groups(['lecture'])]
    public ?int $id = null;

    // Pas de #[Groups] : le JSON d'une notification ne montre pas son destinataire.
    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    public ?Utilisateur $utilisateur = null;

    #[ORM\Column(length: 40)]
    #[Groups(['lecture'])]
    public string $type = '';

    #[ORM\Column(length: 255)]
    #[Groups(['lecture'])]
    public string $message = '';

    // Où mène un clic sur la notification : une adresse du site (ex. /mes-reservations)
    #[ORM\Column(length: 255, nullable: true)]
    #[Groups(['lecture'])]
    public ?string $lien = null;

    #[ORM\Column(options: ['default' => false])]
    #[Groups(['lecture'])]
    public bool $est_lue = false;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE)]
    #[Groups(['lecture'])]
    public \DateTimeImmutable $cree_le;

    public function __construct()
    {
        $this->cree_le = new \DateTimeImmutable();
    }
}