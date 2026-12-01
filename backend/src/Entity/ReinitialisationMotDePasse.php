<?php

namespace App\Entity;

use App\Repository\ReinitialisationMotDePasseRepository;
use Doctrine\ORM\Mapping as ORM;

// Un lien « mot de passe oublié » en attente. On ne garde que l'empreinte (SHA-256) du jeton :
// même quelqu'un qui lirait la base ne pourrait pas reconstruire les liens envoyés.
#[ORM\Entity(repositoryClass: ReinitialisationMotDePasseRepository::class)]
#[ORM\Table(name: 'reinitialisation_mot_de_passe')]
class ReinitialisationMotDePasse
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    public ?int $id = null;

    // Supprimé avec le compte
    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    public Utilisateur $utilisateur;

    #[ORM\Column(length: 64, unique: true)]
    public string $jeton_hache = '';

    #[ORM\Column]
    public \DateTimeImmutable $expire_le;

    #[ORM\Column]
    public \DateTimeImmutable $cree_le;

    public function __construct()
    {
        $this->cree_le = new \DateTimeImmutable();
        $this->expire_le = $this->cree_le->modify('+1 hour');
    }
}