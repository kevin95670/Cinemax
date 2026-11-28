<?php

namespace App\Tests;

use App\Entity\Cinema;
use App\Entity\Film;
use App\Entity\Seance;
use App\Entity\Utilisateur;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

class ReservationTest extends WebTestCase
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

    private function creer_cinema(Utilisateur $gerant): Cinema
    {
        $gestionnaire = static::getContainer()->get('doctrine')->getManager();

        $cinema = new Cinema();
        $cinema->nom = 'Ciné de ' . $gerant->email;
        $cinema->adresse = '1 rue du Test';
        $cinema->ville = 'Paris';
        $cinema->gerant = $gerant;
        $gestionnaire->persist($cinema);
        $gestionnaire->flush();

        return $cinema;
    }

    private function creer_seance(Cinema $cinema, string $quand = '+2 days 14:00', int $places = 10, bool $retiree = false): Seance
    {
        $gestionnaire = static::getContainer()->get('doctrine')->getManager();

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
        $seance->date_heure = new \DateTimeImmutable($quand);
        $seance->nombre_places = $places;
        $seance->est_retiree = $retiree;
        $gestionnaire->persist($seance);
        $gestionnaire->flush();

        return $seance;
    }

    // Une séance prête à réserver, avec son gérant et un spectateur
    private function installer(string $quand = '+2 days 14:00', int $places = 10): array
    {
        $gerant = $this->creer_utilisateur('gerant', 'gerant@exemple.fr', 'Gérante');
        $spectateur = $this->creer_utilisateur('spectateur', 'spectateur@exemple.fr', 'Léa Martin');
        $seance = $this->creer_seance($this->creer_cinema($gerant), $quand, $places);

        return [$gerant, $spectateur, $seance];
    }

    private function reserver($client, Seance $seance, int $nombre_places): void
    {
        $client->jsonRequest('POST', '/api/seances/' . $seance->id . '/reservations', ['nombre_places' => $nombre_places]);
    }

    private function lire_reponse($client): array
    {
        return json_decode($client->getResponse()->getContent(), true);
    }

    public function test_un_spectateur_peut_reserver_des_places(): void
    {
        $client = static::createClient();
        [, $spectateur, $seance] = $this->installer();

        $client->loginUser($spectateur);
        $this->reserver($client, $seance, 2);

        $this->assertResponseStatusCodeSame(201);
        $reponse = $this->lire_reponse($client);
        $this->assertSame(2, $reponse['nombre_places']);
        $this->assertMatchesRegularExpression('/^CX-[A-HJ-NP-Z2-9]{5}$/', $reponse['code']);
        $this->assertFalse($reponse['est_annulee']);
        // Les places restantes ont diminué : 10 - 2
        $this->assertSame(8, $reponse['seance']['places_restantes']);
    }

    public function test_on_ne_peut_pas_reserver_sans_etre_connecte(): void
    {
        $client = static::createClient();
        [, , $seance] = $this->installer();

        $this->reserver($client, $seance, 2);

        $this->assertResponseStatusCodeSame(401);
    }

    public function test_un_gerant_ne_peut_pas_reserver(): void
    {
        $client = static::createClient();
        [$gerant, , $seance] = $this->installer();

        $client->loginUser($gerant);
        $this->reserver($client, $seance, 2);

        $this->assertResponseStatusCodeSame(403);
    }

    public function test_on_ne_peut_pas_reserver_plus_de_6_places(): void
    {
        $client = static::createClient();
        [, $spectateur, $seance] = $this->installer();

        $client->loginUser($spectateur);
        $this->reserver($client, $seance, 7);

        $this->assertResponseStatusCodeSame(422);
        $this->assertArrayHasKey('nombre_places', $this->lire_reponse($client)['errors']);
    }

    public function test_on_ne_peut_pas_reserver_zero_place(): void
    {
        $client = static::createClient();
        [, $spectateur, $seance] = $this->installer();

        $client->loginUser($spectateur);
        $this->reserver($client, $seance, 0);

        $this->assertResponseStatusCodeSame(422);
    }

    public function test_on_ne_peut_pas_depasser_la_capacite_de_la_seance(): void
    {
        $client = static::createClient();
        [, $spectateur, $seance] = $this->installer(places: 10);
        $client->loginUser($spectateur);

        $this->reserver($client, $seance, 6);
        $this->assertResponseStatusCodeSame(201);

        // Il reste 4 places : en demander 6 est refusé
        $this->reserver($client, $seance, 6);
        $this->assertResponseStatusCodeSame(409);
        $this->assertStringContainsString('4 place', $this->lire_reponse($client)['message']);

        // En demander 4 passe, et la séance est alors complète
        $this->reserver($client, $seance, 4);
        $this->assertResponseStatusCodeSame(201);
        $this->assertSame(0, $this->lire_reponse($client)['seance']['places_restantes']);

        $this->reserver($client, $seance, 1);
        $this->assertResponseStatusCodeSame(409);
        $this->assertSame('Cette séance est complète.', $this->lire_reponse($client)['message']);
    }

    public function test_on_ne_peut_pas_reserver_une_seance_passee_ou_retiree(): void
    {
        $client = static::createClient();
        $gerant = $this->creer_utilisateur('gerant', 'gerant@exemple.fr');
        $spectateur = $this->creer_utilisateur('spectateur', 'spectateur@exemple.fr');
        $cinema = $this->creer_cinema($gerant);
        $passee = $this->creer_seance($cinema, '-1 hour');
        $retiree = $this->creer_seance($cinema, '+2 days 14:00', retiree: true);
        $client->loginUser($spectateur);

        $this->reserver($client, $passee, 1);
        $this->assertResponseStatusCodeSame(409);

        $this->reserver($client, $retiree, 1);
        $this->assertResponseStatusCodeSame(409);
    }

    public function test_un_spectateur_ne_voit_que_ses_reservations(): void
    {
        $client = static::createClient();
        [, $spectateur, $seance] = $this->installer();
        $autre = $this->creer_utilisateur('spectateur', 'autre@exemple.fr');

        $client->loginUser($autre);
        $this->reserver($client, $seance, 1);
        $client->loginUser($spectateur);
        $this->reserver($client, $seance, 2);

        $client->request('GET', '/api/mes-reservations');

        $this->assertResponseIsSuccessful();
        $reservations = $this->lire_reponse($client);
        $this->assertCount(1, $reservations);
        $this->assertSame(2, $reservations[0]['nombre_places']);
    }

    public function test_un_spectateur_peut_annuler_sa_reservation_et_les_places_sont_liberees(): void
    {
        $client = static::createClient();
        [, $spectateur, $seance] = $this->installer();
        $client->loginUser($spectateur);
        $this->reserver($client, $seance, 3);
        $id = $this->lire_reponse($client)['id'];

        $client->request('DELETE', '/api/reservations/' . $id);

        $this->assertResponseIsSuccessful();
        $reponse = $this->lire_reponse($client);
        $this->assertTrue($reponse['est_annulee']);
        $this->assertSame(10, $reponse['seance']['places_restantes']);
    }

    public function test_on_ne_peut_pas_annuler_deux_fois(): void
    {
        $client = static::createClient();
        [, $spectateur, $seance] = $this->installer();
        $client->loginUser($spectateur);
        $this->reserver($client, $seance, 1);
        $id = $this->lire_reponse($client)['id'];

        $client->request('DELETE', '/api/reservations/' . $id);
        $client->request('DELETE', '/api/reservations/' . $id);

        $this->assertResponseStatusCodeSame(409);
    }

    public function test_un_spectateur_ne_peut_pas_annuler_moins_d_une_heure_avant(): void
    {
        $client = static::createClient();
        [, $spectateur, $seance] = $this->installer('+30 minutes');
        $client->loginUser($spectateur);
        $this->reserver($client, $seance, 1);
        $id = $this->lire_reponse($client)['id'];

        $client->request('DELETE', '/api/reservations/' . $id);

        $this->assertResponseStatusCodeSame(409);
        $this->assertStringContainsString('une heure', $this->lire_reponse($client)['message']);
    }

    public function test_un_spectateur_ne_peut_pas_annuler_la_reservation_d_un_autre(): void
    {
        $client = static::createClient();
        [, $spectateur, $seance] = $this->installer();
        $intrus = $this->creer_utilisateur('spectateur', 'intrus@exemple.fr');
        $client->loginUser($spectateur);
        $this->reserver($client, $seance, 1);
        $id = $this->lire_reponse($client)['id'];

        $client->loginUser($intrus);
        $client->request('DELETE', '/api/reservations/' . $id);

        $this->assertResponseStatusCodeSame(403);
    }

    public function test_le_gerant_peut_annuler_meme_a_moins_d_une_heure(): void
    {
        $client = static::createClient();
        [$gerant, $spectateur, $seance] = $this->installer('+30 minutes');
        $client->loginUser($spectateur);
        $this->reserver($client, $seance, 2);
        $id = $this->lire_reponse($client)['id'];

        $client->loginUser($gerant);
        $client->request('DELETE', '/api/reservations/' . $id);

        $this->assertResponseIsSuccessful();
        $this->assertTrue($this->lire_reponse($client)['est_annulee']);
    }

    public function test_le_gerant_d_un_autre_cinema_ne_peut_pas_annuler(): void
    {
        $client = static::createClient();
        [, $spectateur, $seance] = $this->installer();
        $autre_gerant = $this->creer_utilisateur('gerant', 'autre-gerant@exemple.fr');
        $client->loginUser($spectateur);
        $this->reserver($client, $seance, 1);
        $id = $this->lire_reponse($client)['id'];

        $client->loginUser($autre_gerant);
        $client->request('DELETE', '/api/reservations/' . $id);

        $this->assertResponseStatusCodeSame(403);
    }

    public function test_le_gerant_voit_les_reservations_de_son_cinema_sans_l_email_du_spectateur(): void
    {
        $client = static::createClient();
        [$gerant, $spectateur, $seance] = $this->installer();
        $client->loginUser($spectateur);
        $this->reserver($client, $seance, 2);

        $client->loginUser($gerant);
        $client->request('GET', '/api/mon-cinema/reservations');

        $this->assertResponseIsSuccessful();
        $reservations = $this->lire_reponse($client);
        $this->assertCount(1, $reservations);
        $this->assertSame('Léa Martin', $reservations[0]['spectateur']);
        $this->assertSame(2, $reservations[0]['seance']['places_reservees']);
        $this->assertStringNotContainsString('spectateur@exemple.fr', $client->getResponse()->getContent());
    }

    public function test_un_gerant_ne_peut_pas_descendre_la_capacite_sous_les_places_reservees(): void
    {
        $client = static::createClient();
        [$gerant, $spectateur, $seance] = $this->installer(places: 10);
        $client->loginUser($spectateur);
        $this->reserver($client, $seance, 5);

        $client->loginUser($gerant);
        $client->jsonRequest('PUT', '/api/seances/' . $seance->id, [
            'film_id' => $seance->film->id,
            'cinema_id' => $seance->cinema->id,
            'salle' => 'Salle 1',
            'date_heure' => (new \DateTimeImmutable('+3 days 20:00'))->format('Y-m-d\TH:i'),
            'version' => 'VF',
            'nombre_places' => 3,
        ]);

        $this->assertResponseStatusCodeSame(422);
        $this->assertArrayHasKey('nombre_places', $this->lire_reponse($client)['errors']);
    }
}