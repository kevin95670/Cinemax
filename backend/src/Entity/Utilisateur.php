<?php

namespace App\Entity;

use App\Repository\UtilisateurRepository;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Security\Core\User\PasswordAuthenticatedUserInterface;
use Symfony\Component\Security\Core\User\UserInterface;
use Symfony\Component\Serializer\Attribute\Groups;

// Pour que Symfony Security connaisse nos comptes, la classe doit implémenter
// UserInterface (c'est le rôle de "Authenticatable" dans Laravel).
#[ORM\Entity(repositoryClass: UtilisateurRepository::class)]
#[ORM\Table(name: 'utilisateur')]
class Utilisateur implements UserInterface, PasswordAuthenticatedUserInterface
{
    // Les deux types de comptes. Utilisateur::ROLES_POSSIBLES pour la liste.
    public const ROLE_SPECTATEUR = 'spectateur';
    public const ROLE_GERANT = 'gerant';
    public const ROLES_POSSIBLES = [self::ROLE_SPECTATEUR, self::ROLE_GERANT];

    // #[Groups(['lecture'])] : liste BLANCHE de ce qui sort dans le JSON.
    // Sans ça, le serializer exposerait aussi le mot de passe haché.

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    #[Groups(['lecture'])]
    public ?int $id = null;

    #[ORM\Column(length: 255)]
    #[Groups(['lecture'])]
    public string $nom = '';

    // unique: true -> contrainte d'unicité dans la base : deux comptes ne peuvent pas avoir le même e-mail
    #[ORM\Column(length: 180, unique: true)]
    #[Groups(['lecture'])]
    public string $email = '';

    // Le mot de passe est toujours stocké HACHÉ, jamais en clair.
    #[ORM\Column(length: 255)]
    public string $mot_de_passe = '';

    #[ORM\Column(length: 20)]
    #[Groups(['lecture'])]
    public string $role = self::ROLE_SPECTATEUR;

    // Position de la personne, pour trier les cinémas par distance (étape « Près de moi »)
    #[ORM\Column(length: 100, nullable: true)]
    #[Groups(['lecture'])]
    public ?string $ville = null;

    #[ORM\Column(nullable: true)]
    #[Groups(['lecture'])]
    public ?float $latitude = null;

    #[ORM\Column(nullable: true)]
    #[Groups(['lecture'])]
    public ?float $longitude = null;

    #[ORM\Column]
    public \DateTimeImmutable $cree_le;

    public function __construct()
    {
        $this->cree_le = new \DateTimeImmutable();
    }

    // ----- Méthodes imposées par Symfony Security (leurs noms sont en anglais) -----

    // L'identifiant de connexion : ici l'e-mail.
    public function getUserIdentifier(): string
    {
        return $this->email;
    }

    // Les rôles de Symfony commencent par ROLE_ : "gerant" devient ROLE_GERANT.
    // Dans les contrôleurs, #[IsGranted('ROLE_GERANT')] suffira à réserver une route aux gérants.
    public function getRoles(): array
    {
        return ['ROLE_' . strtoupper($this->role)];
    }

    public function getPassword(): ?string
    {
        return $this->mot_de_passe;
    }

    // Rien à effacer : on ne garde pas de mot de passe en clair dans l'objet.
    public function eraseCredentials(): void
    {
    }
}