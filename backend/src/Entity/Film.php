<?php

namespace App\Entity;

use App\Repository\FilmRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Serializer\Attribute\Groups;
use Symfony\Component\Serializer\Attribute\SerializedName;

#[ORM\Entity(repositoryClass: FilmRepository::class)]
#[ORM\Table(name: 'film')]
class Film
{
    // Liste des genres acceptés. Film::LISTE_DES_GENRES pour la lire (comme LISTE_DES_SPORTS).
    public const LISTE_DES_GENRES = [
        'thriller', 'drame', 'comedie', 'science-fiction',
        'aventure', 'animation', 'documentaire', 'autre',
    ];

    // #[Groups(['lecture'])] : ce qui sort dans le JSON quand un autre objet (une séance)
    // contient le film. Même principe que pour Utilisateur et Cinema.

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    #[Groups(['lecture'])]
    public ?int $id = null;

    #[ORM\Column(length: 255)]
    #[Groups(['lecture'])]
    public string $titre = '';

    #[ORM\Column(length: 50)]
    #[Groups(['lecture'])]
    public string $genre = 'autre';

    #[ORM\Column]
    #[Groups(['lecture'])]
    public int $duree_minutes = 0;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    #[Groups(['lecture'])]
    public ?string $synopsis = null;

    #[ORM\Column(length: 150, nullable: true)]
    #[Groups(['lecture'])]
    public ?string $realisateur = null;

    #[ORM\Column(type: Types::DATE_IMMUTABLE)]
    #[Groups(['lecture'])]
    public ?\DateTimeImmutable $date_sortie = null;

    #[ORM\Column(length: 255, nullable: true)]
    #[Groups(['lecture'])]
    public ?string $affiche_chemin = null;

    // Les acteurs principaux, en une ligne de texte (ex. "Léa Marchand, Idris Okoye")
    #[ORM\Column(length: 255, nullable: true)]
    #[Groups(['lecture'])]
    public ?string $acteurs = null;

    // Lien vers la bande-annonce (affichée sur la fiche film à l'étape 7)
    #[ORM\Column(length: 255, nullable: true)]
    #[Groups(['lecture'])]
    public ?string $bande_annonce_url = null;

    // Le gérant qui a ajouté le film : lui seul peut le modifier. Vide pour les films de démo.
    // Pas de #[Groups] : on ne montre pas le compte, seulement son id (voir plus bas).
    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: true, onDelete: 'SET NULL')]
    public ?Utilisateur $cree_par = null;

    // Sort dans le JSON sous le nom cree_par_id
    #[Groups(['lecture'])]
    #[SerializedName('cree_par_id')]
    public function getCreeParId(): ?int
    {
        return $this->cree_par?->id;
    }
}