<?php

namespace App\Service;

use App\Entity\ReinitialisationMotDePasse;
use App\Repository\ReinitialisationMotDePasseRepository;
use App\Repository\UtilisateurRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Mime\Email;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

// Mot de passe oublié : envoi du lien par e-mail, puis choix du nouveau mot de passe.
class DemandeReinitialisation
{
    public function __construct(
        private EntityManagerInterface $gestionnaire,
        private UtilisateurRepository $depot_utilisateurs,
        private ReinitialisationMotDePasseRepository $depot_liens,
        private MailerInterface $courrier,
        private UserPasswordHasherInterface $hacheur,
        // Adresse du site (variable d'environnement URL_SITE). Si elle n'existe pas : le site en local.
        #[Autowire(env: 'default::URL_SITE')]
        private ?string $url_site = null,
    ) {
    }

    // Envoie le lien si un compte existe pour cette adresse. Ne dit rien dans le cas contraire :
    // l'appelant répond la même chose dans les deux cas.
    public function demander(string $email): void
    {
        $utilisateur = $this->depot_utilisateurs->findOneBy(['email' => trim($email)]);
        if ($utilisateur === null) {
            return;
        }

        // Une nouvelle demande invalide les précédentes
        $this->depot_liens->supprimer_de($utilisateur);

        $jeton = bin2hex(random_bytes(32));

        $lien = new ReinitialisationMotDePasse();
        $lien->utilisateur = $utilisateur;
        $lien->jeton_hache = hash('sha256', $jeton);
        $this->gestionnaire->persist($lien);
        $this->gestionnaire->flush();

        $adresse = rtrim($this->url_site ?: 'http://localhost:5173', '/') . '/reinitialiser-mot-de-passe?jeton=' . $jeton;

        $this->courrier->send(
            (new Email())
                ->from('Cinemax <cinemax@cinemax.kevinleonard.fr>')
                ->to($utilisateur->email)
                ->subject('Cinemax : réinitialisation de votre mot de passe')
                ->text(
                    "Bonjour {$utilisateur->nom},\n\n"
                    . "Vous avez demandé à réinitialiser votre mot de passe. Ouvrez ce lien pour en choisir un nouveau (valable 1 heure) :\n\n"
                    . $adresse . "\n\n"
                    . "Si vous n'êtes pas à l'origine de cette demande, ignorez simplement ce message : votre mot de passe reste inchangé.\n\n"
                    . "L'équipe Cinemax"
                )
        );
    }

    // Change le mot de passe si le lien est valable. Renvoie false sinon (inconnu, expiré ou déjà utilisé).
    public function reinitialiser(string $jeton, string $nouveau_mot_de_passe): bool
    {
        $lien = $this->depot_liens->trouver_valide(hash('sha256', $jeton));
        if ($lien === null) {
            return false;
        }

        $utilisateur = $lien->utilisateur;
        $utilisateur->mot_de_passe = $this->hacheur->hashPassword($utilisateur, $nouveau_mot_de_passe);

        // Le lien ne sert qu'une fois (et tous les autres liens de cette personne tombent aussi)
        $this->depot_liens->supprimer_de($utilisateur);
        $this->gestionnaire->flush();

        return true;
    }
}