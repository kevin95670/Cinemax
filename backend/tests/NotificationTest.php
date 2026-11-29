<?php

namespace App\Tests;

use App\Entity\Cinema;
use App\Entity\Film;
use App\Entity\Notification;
use App\Entity\Seance;
use App\Entity\Utilisateur;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

class NotificationTest extends WebTestCase
{
    private function creer_utilisateur(string $role, string $email, string $nom = 'Personne'): Utilisateur
    {
        $gestionnaire = static::getContainer()->get('doctrine')->getManager();

        $utilisateur = new Utilisateur();
        $utilisateur->nom = $nom;
        $utilisateur->email = $email;
        $utilisateur->role = $role;
        $utilisateur->mot_de_passe = 'inutile-dans-ces-tests';
        $gestionnaire->persist($utilisateur);
        $gestionnaire->flush();

        return $utilisateur;
    }

    private function creer_notification(Utilisateur $destinataire, string $message, bool $lue = false): void
    {
        $gestionnaire = static::getContainer()->get('doctrine')->getManager();

        $notification = new Notification();
        $notification->utilisateur = $destinataire;
        $notification->type = Notification::TYPE_RESERVATION_ANNULEE;
        $notification->message = $message;
        $notification->est_lue = $lue;
        $gestionnaire->persist($notification);
        $gestionnaire->flush();
    }

    // Une séance dans 2 jours, avec son gérant et un spectateur
    private function installer_une_seance(): array
    {
        $gestionnaire = static::getContainer()->get('doctrine')->getManager();

        $gerant = $this->creer_utilisateur('gerant', 'gerant@exemple.fr', 'Gérante');
        $spectateur = $this->creer_utilisateur('spectateur', 'spectateur@exemple.fr', 'Léa Martin');

        $cinema = new Cinema();
        $cinema->nom = 'Ciné du Test';
        $cinema->adresse = '1 rue du Test';
        $cinema->ville = 'Paris';
        $cinema->gerant = $gerant;
        $gestionnaire->persist($cinema);

        $film = new Film();
        $film->titre = 'Un film';
        $film->genre = 'drame';
        $film->duree_minutes = 100;
        $film->date_sortie = new \DateTimeImmutable('2026-01-01');
        $gestionnaire->persist($film);

        $seance = new Seance();
        $seance->cinema = $cinema;
        $seance->film = $film;
        $seance->salle = 'Salle 1';
        $seance->date_heure = new \DateTimeImmutable('+2 days 14:00');
        $seance->nombre_places = 10;
        $gestionnaire->persist($seance);
        $gestionnaire->flush();

        return [$gerant, $spectateur, $seance];
    }

    private function lire_reponse($client): array
    {
        return json_decode($client->getResponse()->getContent(), true);
    }

    public function test_il_faut_etre_connecte(): void
    {
        $client = static::createClient();

        $client->request('GET', '/api/notifications');
        $this->assertResponseStatusCodeSame(401);

        $client->request('POST', '/api/notifications/lues');
        $this->assertResponseStatusCodeSame(401);
    }

    public function test_une_personne_sans_notification_recoit_une_liste_vide(): void
    {
        $client = static::createClient();
        $client->loginUser($this->creer_utilisateur('spectateur', 'spectateur@exemple.fr'));

        $client->request('GET', '/api/notifications');

        $this->assertResponseIsSuccessful();
        $this->assertSame(['notifications' => [], 'non_lues' => 0], $this->lire_reponse($client));
    }

    public function test_on_ne_voit_que_ses_notifications_les_plus_recentes_d_abord(): void
    {
        $client = static::createClient();
        $moi = $this->creer_utilisateur('spectateur', 'moi@exemple.fr');
        $autre = $this->creer_utilisateur('spectateur', 'autre@exemple.fr');
        $this->creer_notification($moi, 'La plus ancienne', lue: true);
        $this->creer_notification($autre, "Celle de quelqu'un d'autre");
        $this->creer_notification($moi, 'La plus récente');

        $client->loginUser($moi);
        $client->request('GET', '/api/notifications');

        $reponse = $this->lire_reponse($client);
        $this->assertSame(['La plus récente', 'La plus ancienne'], array_column($reponse['notifications'], 'message'));
        $this->assertSame(1, $reponse['non_lues']);
    }

    public function test_tout_marquer_comme_lu_ne_touche_que_ses_notifications(): void
    {
        $client = static::createClient();
        $moi = $this->creer_utilisateur('spectateur', 'moi@exemple.fr');
        $autre = $this->creer_utilisateur('spectateur', 'autre@exemple.fr');
        $this->creer_notification($moi, 'Pour moi');
        $this->creer_notification($autre, 'Pour un autre');

        $client->loginUser($moi);
        $client->request('POST', '/api/notifications/lues');
        $this->assertResponseIsSuccessful();

        $client->request('GET', '/api/notifications');
        $this->assertSame(0, $this->lire_reponse($client)['non_lues']);

        $client->loginUser($autre);
        $client->request('GET', '/api/notifications');
        $this->assertSame(1, $this->lire_reponse($client)['non_lues']);
    }

    public function test_quand_le_gerant_annule_le_spectateur_recoit_une_notification(): void
    {
        $client = static::createClient();
        [$gerant, $spectateur, $seance] = $this->installer_une_seance();

        $client->loginUser($spectateur);
        $client->jsonRequest('POST', '/api/seances/' . $seance->id . '/reservations', ['nombre_places' => 2]);
        $reservation = $this->lire_reponse($client);

        $client->loginUser($gerant);
        $client->request('DELETE', '/api/reservations/' . $reservation['id']);
        $this->assertResponseIsSuccessful();

        $client->loginUser($spectateur);
        $client->request('GET', '/api/notifications');
        $reponse = $this->lire_reponse($client);

        $this->assertSame(1, $reponse['non_lues']);
        $notification = $reponse['notifications'][0];
        $this->assertSame('reservation_annulee', $notification['type']);
        $this->assertSame('/mes-reservations', $notification['lien']);
        $this->assertStringContainsString($reservation['code'], $notification['message']);
        $this->assertStringContainsString('Ciné du Test', $notification['message']);
    }

    public function test_quand_le_spectateur_annule_lui_meme_il_n_a_pas_de_notification(): void
    {
        $client = static::createClient();
        [, $spectateur, $seance] = $this->installer_une_seance();

        $client->loginUser($spectateur);
        $client->jsonRequest('POST', '/api/seances/' . $seance->id . '/reservations', ['nombre_places' => 1]);
        $client->request('DELETE', '/api/reservations/' . $this->lire_reponse($client)['id']);
        $this->assertResponseIsSuccessful();

        $client->request('GET', '/api/notifications');
        $this->assertSame(0, $this->lire_reponse($client)['non_lues']);
    }
}