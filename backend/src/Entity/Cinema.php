<?php

namespace App\Entity;

use App\Repository\CinemaRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Serializer\Attribute\Groups;

#[ORM\Entity(repositoryClass: CinemaRepository::class)]
#[ORM\Table(name: 'cinema')]
class Cinema
{
    // Services proposés (cases à cocher de l'écran « Mon cinéma »).
    // On stocke des identifiants sans accents ; le site affiche les libellés.
    public const LISTE_DES_SERVICES = ['dolby-atmos', 'acces-pmr', 'salle-4dx', 'bar-confiserie', 'parking'];

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    #[Groups(['lecture'])]
    public ?int $id = null;

    #[ORM\Column(length: 255)]
    #[Groups(['lecture'])]
    public string $nom = '';

    #[ORM\Column(length: 255)]
    #[Groups(['lecture'])]
    public string $adresse = '';

    #[ORM\Column(length: 100)]
    #[Groups(['lecture'])]
    public string $ville = '';

    // Calculées à partir de l'adresse (géocodage). null = adresse introuvable.
    #[ORM\Column(nullable: true)]
    #[Groups(['lecture'])]
    public ?float $latitude = null;

    #[ORM\Column(nullable: true)]
    #[Groups(['lecture'])]
    public ?float $longitude = null;

    #[ORM\Column]
    #[Groups(['lecture'])]
    public int $nombre_salles = 1;

    // Tarifs en CENTIMES : 1150 = 11,50 €. Les nombres à virgule peuvent donner
    // des erreurs d'arrondi (0,1 + 0,2 n'égale pas exactement 0,3) : jamais pour de l'argent.
    #[ORM\Column]
    #[Groups(['lecture'])]
    public int $tarif_plein_centimes = 0;

    #[ORM\Column]
    #[Groups(['lecture'])]
    public int $tarif_reduit_centimes = 0;

    // Liste d'identifiants, stockée en JSON dans une seule colonne
    #[ORM\Column(type: Types::JSON)]
    #[Groups(['lecture'])]
    public array $services = [];

    #[ORM\Column(length: 255, nullable: true)]
    #[Groups(['lecture'])]
    public ?string $photo_chemin = null;

    // Le gérant : un compte Utilisateur. ManyToOne = plusieurs cinémas pourraient avoir
    // le même gérant. onDelete CASCADE : si le compte disparaît, ses cinémas aussi.
    // Pas de #[Groups] : on ne montre pas le gérant dans le JSON public.
    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    public ?Utilisateur $gerant = null;

    // Calculée à chaque recherche "près de moi", jamais enregistrée en base (pas de #[ORM\Column]).
    // Elle vaut null quand on ne cherche pas autour d'un point.
    #[Groups(['lecture'])]
    public ?float $distance_km = null;
}