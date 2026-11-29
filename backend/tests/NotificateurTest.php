<?php

namespace App\Tests;

use App\Entity\Notification;
use App\Entity\Utilisateur;
use App\Service\Notificateur;
use Psr\Log\NullLogger;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Mailer\Envelope;
use Symfony\Component\Mailer\Exception\TransportException;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Mime\RawMessage;

class NotificateurTest extends KernelTestCase
{
    // Un faux serveur d'e-mails : il garde dans $envoyes ce qu'on lui demande d'envoyer
    private function mailer_qui_garde_les_messages(): MailerInterface
    {
        return new class implements MailerInterface {
            public array $envoyes = [];

            public function send(RawMessage $message, ?Envelope $envelope = null): void
            {
                $this->envoyes[] = $message;
            }
        };
    }

    private function mailer_en_panne(): MailerInterface
    {
        return new class implements MailerInterface {
            public function send(RawMessage $message, ?Envelope $envelope = null): void
            {
                throw new TransportException('Serveur d\'e-mails indisponible');
            }
        };
    }

    private function creer_utilisateur(): Utilisateur
    {
        $gestionnaire = static::getContainer()->get('doctrine')->getManager();

        $utilisateur = new Utilisateur();
        $utilisateur->nom = 'Léa Fontaine';
        $utilisateur->email = 'lea@exemple.fr';
        $utilisateur->role = 'spectateur';
        $utilisateur->mot_de_passe = 'inutile-dans-ces-tests';
        $gestionnaire->persist($utilisateur);
        $gestionnaire->flush();

        return $utilisateur;
    }

    public function test_une_notification_est_enregistree_et_un_e_mail_est_envoye(): void
    {
        self::bootKernel();
        $gestionnaire = static::getContainer()->get('doctrine')->getManager();
        $utilisateur = $this->creer_utilisateur();
        $mailer = $this->mailer_qui_garde_les_messages();

        (new Notificateur($gestionnaire, $mailer, new NullLogger()))
            ->notifier($utilisateur, Notification::TYPE_RESERVATION_ANNULEE, 'un sujet', 'Un message', '/mes-reservations');

        $notifications = $gestionnaire->getRepository(Notification::class)->findBy(['utilisateur' => $utilisateur]);
        $this->assertCount(1, $notifications);
        $this->assertSame('Un message', $notifications[0]->message);
        $this->assertSame('/mes-reservations', $notifications[0]->lien);
        $this->assertFalse($notifications[0]->est_lue);

        $this->assertCount(1, $mailer->envoyes);
    }

    public function test_l_e_mail_va_a_la_bonne_personne_avec_le_bon_contenu(): void
    {
        self::bootKernel();
        $gestionnaire = static::getContainer()->get('doctrine')->getManager();
        $mailer = $this->mailer_qui_garde_les_messages();

        (new Notificateur($gestionnaire, $mailer, new NullLogger()))
            ->notifier($this->creer_utilisateur(), Notification::TYPE_RESERVATION_ANNULEE, 'un sujet', 'Un message');

        $courriel = $mailer->envoyes[0];
        $this->assertSame('lea@exemple.fr', $courriel->getTo()[0]->getAddress());
        $this->assertSame('Cinemax : un sujet', $courriel->getSubject());
        $this->assertStringContainsString('Un message', $courriel->getTextBody());
    }

    public function test_une_panne_d_e_mail_ne_fait_pas_echouer_la_notification(): void
    {
        self::bootKernel();
        $gestionnaire = static::getContainer()->get('doctrine')->getManager();
        $utilisateur = $this->creer_utilisateur();

        (new Notificateur($gestionnaire, $this->mailer_en_panne(), new NullLogger()))
            ->notifier($utilisateur, Notification::TYPE_RESERVATION_ANNULEE, 'un sujet', 'Un message');

        // Pas d'exception, et la notification est bien là
        $this->assertCount(1, $gestionnaire->getRepository(Notification::class)->findBy(['utilisateur' => $utilisateur]));
    }
}