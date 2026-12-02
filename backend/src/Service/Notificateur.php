<?php

namespace App\Service;

use App\Entity\Notification;
use App\Entity\Utilisateur;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Log\LoggerInterface;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Mime\Email;

// Prévient une personne : une notification dans la cloche, ET un e-mail.
class Notificateur
{
    public const EXPEDITEUR = 'cinemax@cinemax.kevinleonard.fr';

    public function __construct(
        private EntityManagerInterface $gestionnaire,
        private MailerInterface $mailer,
        private LoggerInterface $journal,
    ) {
    }

    public function notifier(Utilisateur $destinataire, string $type, string $sujet, string $message, ?string $lien = null): void
    {
        $notification = new Notification();
        $notification->utilisateur = $destinataire;
        $notification->type = $type;
        $notification->message = $message;
        $notification->lien = $lien;

        $this->gestionnaire->persist($notification);
        $this->gestionnaire->flush();

        // L'e-mail vient APRÈS l'enregistrement, et ses erreurs sont attrapées : si le serveur d'e-mails
        // est en panne, la notification existe quand même et l'action (ex. une annulation) n'échoue pas.
        try {
            $this->mailer->send(
                (new Email())
                    ->from(self::EXPEDITEUR)
                    ->to($destinataire->email)
                    ->subject('Cinemax : ' . $sujet)
                    ->text($message . "\n\n— Cinemax"),
            );
        } catch (\Throwable $erreur) {
            $this->journal->error("E-mail de notification non envoyé : " . $erreur->getMessage());
        }
    }
}