<?php

namespace App\Entity;

use App\Repository\AlertePlaceRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

// « Prévenez-moi si une place se libère sur cette séance complète ».
#[ORM\Entity(repositoryClass: AlertePlaceRepository::class)]
#[ORM\Table(name: 'alerte_place')]
// Une seule alerte par personne et par séance
#[ORM\UniqueConstraint(columns: ['utilisateur_id', 'seance_id'])]
class AlertePlace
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
    public ?Seance $seance = null;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE)]
    public \DateTimeImmutable $cree_le;

    public function __construct()
    {
        $this->cree_le = new \DateTimeImmutable();
    }
}