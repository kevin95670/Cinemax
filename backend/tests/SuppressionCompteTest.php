<?php

namespace App\Tests;

use App\Entity\AlertePlace;
use App\Entity\Cinema;
use App\Entity\Film;
use App\Entity\Notification;
use App\Entity\Reservation;
use App\Entity\Seance;
use App\Entity\Utilisateur;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

class SuppressionCompteTest extends WebTestCase
{
    private function gestionnaire()
    {
        return static::getContainer()->get('doctrine')->getManager();
    }

    private function creer_utilisateur(string $role, string $email): Utilisateur
    {
        $utilisateur = new Utilisateur();
        $utilisateur->nom = 'Personne';
        $utilisateur->email = $email;
        $utilisateur->role = $role;
        $utilisateur->mot_de_passe = static::getContainer()->get(UserPasswordHasherInterface::class)
            ->hashPassword($utilisateur, 'monmotdepasse');
        $this->gestionnaire()->persist($utilisateur);
        $this->gestionnaire()->flush();

        return $utilisateur;
    }

    private function creer_film(?Utilisateur $createur = null): Film
    {
        $film = new Film();
        $film->titre = 'Film de test';
        $film->genre = 'drame';
        $film->duree_minutes = 100;
        $film->date_sortie = new \DateTimeImmutable('2026-01-01');
        $film->cree_par = $createur;
        $this->gestionnaire()->persist($film);
        $this->gestionnaire()->flush();

        return $film;
    }

    private function creer_cinema(Utilisateur $gerant): Cinema
    {
        $cinema = new Cinema();
        $cinema->nom = 'Ciné du Test';
        $cinema->adresse = '1 rue du Test';
        $cinema->ville = 'Paris';
        $cinema->gerant = $gerant;
        $this->gestionnaire()->persist($cinema);
        $this->gestionnaire()->flush();

        return $cinema;
    }

    private function creer_seance(Cinema $cinema, Film $film, string $decalage, int $places, int $reservees): Seance
    {
        $seance = new Seance();
        $seance->film = $film;
        $seance->cinema = $cinema;
        $seance->salle = 'Salle 1';
        $seance->date_heure = new \DateTimeImmutable($decalage);
        $seance->version = 'VF';
        $seance->nombre_places = $places;
        $seance->places_reservees = $reservees;
        $this->gestionnaire()->persist($seance);
        $this->gestionnaire()->flush();

        return $seance;
    }

    private function creer_reservation(Seance $seance, Utilisateur $spectateur, int $places, bool $venue = false): Reservation
    {
        $reservation = new Reservation();
        $reservation->utilisateur = $spectateur;
        $reservation->seance = $seance;
        $reservation->nombre_places = $places;
        $reservation->code = Reservation::generer_code();
        $reservation->est_venue = $venue;
        $this->gestionnaire()->persist($reservation);
        $this->gestionnaire()->flush();

        return $reservation;
    }

    private function supprimer_le_compte(KernelBrowser $client, string $mot_de_passe = 'monmotdepasse'): void
    {
        $client->request('DELETE', '/api/utilisateur', [], [], ['CONTENT_TYPE' => 'application/json'], json_encode(['mot_de_passe' => $mot_de_passe]));
    }

    private function compte_existe(int $id): bool
    {
        $this->gestionnaire()->clear();

        return $this->gestionnaire()->find(Utilisateur::class, $id) !== null;
    }

    public function test_on_supprime_son_compte(): void
    {
        $client = static::createClient();
        $spectateur = $this->creer_utilisateur('spectateur', 'spectateur@exemple.fr');
        $id = $spectateur->id;
        $client->loginUser($spectateur);

        $this->supprimer_le_compte($client);

        $this->assertResponseIsSuccessful();
        $this->assertFalse($this->compte_existe($id));
    }

    public function test_un_mauvais_mot_de_passe_ne_supprime_rien(): void
    {
        $client = static::createClient();
        $spectateur = $this->creer_utilisateur('spectateur', 'spectateur@exemple.fr');
        $id = $spectateur->id;
        $client->loginUser($spectateur);

        $this->supprimer_le_compte($client, 'pas-le-bon');

        $this->assertResponseStatusCodeSame(422);
        $reponse = json_decode($client->getResponse()->getContent(), true);
        $this->assertArrayHasKey('mot_de_passe', $reponse['errors']);
        $this->assertTrue($this->compte_existe($id));
    }

    public function test_il_faut_etre_connecte(): void
    {
        $client = static::createClient();

        $this->supprimer_le_compte($client);

        $this->assertResponseStatusCodeSame(401);
    }

    public function test_la_session_est_fermee_apres_la_suppression(): void
    {
        $client = static::createClient();
        $client->loginUser($this->creer_utilisateur('spectateur', 'spectateur@exemple.fr'));

        $this->supprimer_le_compte($client);
        $this->assertResponseIsSuccessful();

        $client->request('GET', '/api/utilisateur');
        $this->assertResponseStatusCodeSame(401);
    }

    public function test_les_reservations_a_venir_sont_annulees_et_les_places_liberees(): void
    {
        $client = static::createClient();
        $gerant = $this->creer_utilisateur('gerant', 'gerant@exemple.fr');
        $spectateur = $this->creer_utilisateur('spectateur', 'spectateur@exemple.fr');
        $seance = $this->creer_seance($this->creer_cinema($gerant), $this->creer_film(), '+3 days', 50, 14);
        $reservation = $this->creer_reservation($seance, $spectateur, 4);
        $reservation_id = $reservation->id;
        $seance_id = $seance->id;
        $client->loginUser($spectateur);

        $this->supprimer_le_compte($client);

        $this->assertResponseIsSuccessful();
        $this->gestionnaire()->clear();
        $reservation = $this->gestionnaire()->find(Reservation::class, $reservation_id);
        $this->assertTrue($reservation->est_annulee);
        $this->assertNull($reservation->utilisateur);
        $this->assertSame(10, $this->gestionnaire()->find(Seance::class, $seance_id)->places_reservees);
    }

    public function test_une_reservation_deja_annulee_ne_libere_pas_deux_fois(): void
    {
        $client = static::createClient();
        $gerant = $this->creer_utilisateur('gerant', 'gerant@exemple.fr');
        $spectateur = $this->creer_utilisateur('spectateur', 'spectateur@exemple.fr');
        $seance = $this->creer_seance($this->creer_cinema($gerant), $this->creer_film(), '+3 days', 50, 10);
        $reservation = $this->creer_reservation($seance, $spectateur, 4);
        $reservation->est_annulee = true;
        $this->gestionnaire()->flush();
        $seance_id = $seance->id;
        $client->loginUser($spectateur);

        $this->supprimer_le_compte($client);

        $this->gestionnaire()->clear();
        $this->assertSame(10, $this->gestionnaire()->find(Seance::class, $seance_id)->places_reservees);
    }

    public function test_une_reservation_passee_est_gardee_mais_anonyme(): void
    {
        $client = static::createClient();
        $gerant = $this->creer_utilisateur('gerant', 'gerant@exemple.fr');
        $spectateur = $this->creer_utilisateur('spectateur', 'spectateur@exemple.fr');
        $seance = $this->creer_seance($this->creer_cinema($gerant), $this->creer_film(), '-3 days', 50, 4);
        $reservation_id = $this->creer_reservation($seance, $spectateur, 4, venue: true)->id;
        $seance_id = $seance->id;
        $client->loginUser($spectateur);

        $this->supprimer_le_compte($client);

        $this->gestionnaire()->clear();
        $reservation = $this->gestionnaire()->find(Reservation::class, $reservation_id);
        $this->assertNotNull($reservation);
        $this->assertNull($reservation->utilisateur);
        $this->assertFalse($reservation->est_annulee);
        $this->assertTrue($reservation->est_venue);
        $this->assertSame(4, $this->gestionnaire()->find(Seance::class, $seance_id)->places_reservees);
    }

    public function test_une_personne_en_attente_est_prevenue_de_la_place_liberee(): void
    {
        $client = static::createClient();
        $gerant = $this->creer_utilisateur('gerant', 'gerant@exemple.fr');
        $partant = $this->creer_utilisateur('spectateur', 'partant@exemple.fr');
        $en_attente = $this->creer_utilisateur('spectateur', 'attente@exemple.fr');
        $seance = $this->creer_seance($this->creer_cinema($gerant), $this->creer_film(), '+3 days', 10, 10);
        $this->creer_reservation($seance, $partant, 2);

        $alerte = new AlertePlace();
        $alerte->utilisateur = $en_attente;
        $alerte->seance = $seance;
        $this->gestionnaire()->persist($alerte);
        $this->gestionnaire()->flush();
        $en_attente_id = $en_attente->id;
        $client->loginUser($partant);

        $this->supprimer_le_compte($client);

        $this->assertResponseIsSuccessful();
        $this->gestionnaire()->clear();
        $notifications = $this->gestionnaire()->getRepository(Notification::class)->findBy(['utilisateur' => $en_attente_id]);
        $this->assertCount(1, $notifications);
        $this->assertSame(Notification::TYPE_PLACE_LIBEREE, $notifications[0]->type);
    }

    public function test_ses_alertes_et_notifications_disparaissent(): void
    {
        $client = static::createClient();
        $gerant = $this->creer_utilisateur('gerant', 'gerant@exemple.fr');
        $spectateur = $this->creer_utilisateur('spectateur', 'spectateur@exemple.fr');
        $seance = $this->creer_seance($this->creer_cinema($gerant), $this->creer_film(), '+3 days', 10, 10);

        $alerte = new AlertePlace();
        $alerte->utilisateur = $spectateur;
        $alerte->seance = $seance;
        $this->gestionnaire()->persist($alerte);
        $notification = new Notification();
        $notification->utilisateur = $spectateur;
        $notification->type = Notification::TYPE_FILM_PROGRAMME;
        $notification->message = 'Un film est programmé.';
        $this->gestionnaire()->persist($notification);
        $this->gestionnaire()->flush();
        $client->loginUser($spectateur);

        $this->supprimer_le_compte($client);

        $this->assertResponseIsSuccessful();
        $this->gestionnaire()->clear();
        $this->assertCount(0, $this->gestionnaire()->getRepository(AlertePlace::class)->findAll());
        $this->assertCount(0, $this->gestionnaire()->getRepository(Notification::class)->findAll());
    }

    public function test_un_gerant_avec_un_cinema_ne_peut_pas_supprimer_son_compte(): void
    {
        $client = static::createClient();
        $gerant = $this->creer_utilisateur('gerant', 'gerant@exemple.fr');
        $id = $gerant->id;
        $this->creer_cinema($gerant);
        $client->loginUser($gerant);

        $this->supprimer_le_compte($client);

        $this->assertResponseStatusCodeSame(409);
        $this->assertTrue($this->compte_existe($id));
    }

    public function test_un_gerant_sans_cinema_garde_ses_films_apres_la_suppression(): void
    {
        $client = static::createClient();
        $gerant = $this->creer_utilisateur('gerant', 'gerant@exemple.fr');
        $id = $gerant->id;
        $film_id = $this->creer_film($gerant)->id;
        $client->loginUser($gerant);

        $this->supprimer_le_compte($client);

        $this->assertResponseIsSuccessful();
        $this->assertFalse($this->compte_existe($id));
        $film = $this->gestionnaire()->find(Film::class, $film_id);
        $this->assertNotNull($film);
        $this->assertNull($film->cree_par);
    }
}