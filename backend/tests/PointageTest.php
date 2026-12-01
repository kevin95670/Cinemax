<?php

namespace App\Tests;

use App\Entity\Cinema;
use App\Entity\Film;
use App\Entity\Reservation;
use App\Entity\Seance;
use App\Entity\Utilisateur;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

class PointageTest extends WebTestCase
{
    private function gestionnaire()
    {
        return static::getContainer()->get('doctrine')->getManager();
    }

    private function creer_utilisateur(string $role, string $email, string $nom = 'Personne'): Utilisateur
    {
        $utilisateur = new Utilisateur();
        $utilisateur->nom = $nom;
        $utilisateur->email = $email;
        $utilisateur->role = $role;
        $utilisateur->mot_de_passe = 'inutile-dans-ces-tests';
        $this->gestionnaire()->persist($utilisateur);
        $this->gestionnaire()->flush();

        return $utilisateur;
    }

    // Le gérant, un spectateur, une séance qui commence dans $decalage, et une réservation
    private function decor(string $decalage = '+1 hour', bool $annulee = false): array
    {
        $gerant = $this->creer_utilisateur('gerant', 'gerant' . uniqid() . '@exemple.fr');
        $spectateur = $this->creer_utilisateur('spectateur', 'spectateur' . uniqid() . '@exemple.fr', 'Léa Martin');

        $film = new Film();
        $film->titre = 'Le Dernier Phare';
        $film->genre = 'drame';
        $film->duree_minutes = 100;
        $film->date_sortie = new \DateTimeImmutable('2026-01-01');
        $this->gestionnaire()->persist($film);

        $cinema = new Cinema();
        $cinema->nom = 'Ciné du Test';
        $cinema->adresse = '1 rue du Test';
        $cinema->ville = 'Paris';
        $cinema->gerant = $gerant;
        $this->gestionnaire()->persist($cinema);

        $seance = new Seance();
        $seance->film = $film;
        $seance->cinema = $cinema;
        $seance->salle = 'Salle 1';
        $seance->date_heure = new \DateTimeImmutable($decalage);
        $seance->version = 'VF';
        $seance->nombre_places = 50;
        $seance->places_reservees = $annulee ? 0 : 2;
        $this->gestionnaire()->persist($seance);

        $reservation = new Reservation();
        $reservation->utilisateur = $spectateur;
        $reservation->seance = $seance;
        $reservation->nombre_places = 2;
        $reservation->code = Reservation::generer_code();
        $reservation->est_annulee = $annulee;
        $this->gestionnaire()->persist($reservation);
        $this->gestionnaire()->flush();

        return [$gerant, $spectateur, $reservation];
    }

    private function lire_reponse($client): array
    {
        return json_decode($client->getResponse()->getContent(), true);
    }

    public function test_le_gerant_retrouve_une_reservation_par_son_code(): void
    {
        $client = static::createClient();
        [$gerant, , $reservation] = $this->decor();
        $client->loginUser($gerant);

        $client->request('GET', '/api/mon-cinema/reservations/code/' . $reservation->code);

        $this->assertResponseIsSuccessful();
        $reponse = $this->lire_reponse($client);
        $this->assertSame($reservation->code, $reponse['code']);
        $this->assertSame('Léa Martin', $reponse['spectateur']);
        $this->assertSame('Le Dernier Phare', $reponse['seance']['film']);
        $this->assertFalse($reponse['est_venue']);
        // Le gérant ne voit jamais l'e-mail du spectateur
        $this->assertArrayNotHasKey('email', $reponse);
    }

    public function test_le_code_se_tape_en_minuscules_ou_sans_le_prefixe(): void
    {
        $client = static::createClient();
        [$gerant, , $reservation] = $this->decor();
        $client->loginUser($gerant);

        $client->request('GET', '/api/mon-cinema/reservations/code/' . strtolower($reservation->code));
        $this->assertResponseIsSuccessful();

        $client->request('GET', '/api/mon-cinema/reservations/code/' . substr($reservation->code, 3));
        $this->assertResponseIsSuccessful();
        $this->assertSame($reservation->code, $this->lire_reponse($client)['code']);
    }

    public function test_un_code_inconnu_renvoie_404(): void
    {
        $client = static::createClient();
        [$gerant] = $this->decor();
        $client->loginUser($gerant);

        $client->request('GET', '/api/mon-cinema/reservations/code/CX-AAAAA');

        $this->assertResponseStatusCodeSame(404);
    }

    public function test_le_code_d_un_autre_cinema_renvoie_404(): void
    {
        $client = static::createClient();
        [, , $reservation] = $this->decor();
        $client->loginUser($this->creer_utilisateur('gerant', 'autre@exemple.fr'));

        $client->request('GET', '/api/mon-cinema/reservations/code/' . $reservation->code);

        $this->assertResponseStatusCodeSame(404);
    }

    public function test_un_spectateur_ne_peut_pas_chercher_un_code(): void
    {
        $client = static::createClient();
        [, $spectateur, $reservation] = $this->decor();
        $client->loginUser($spectateur);

        $client->request('GET', '/api/mon-cinema/reservations/code/' . $reservation->code);

        $this->assertResponseStatusCodeSame(403);
    }

    public function test_le_gerant_pointe_une_reservation(): void
    {
        $client = static::createClient();
        [$gerant, , $reservation] = $this->decor();
        $client->loginUser($gerant);

        $client->request('POST', '/api/reservations/' . $reservation->id . '/venue');

        $this->assertResponseIsSuccessful();
        $reponse = $this->lire_reponse($client);
        $this->assertTrue($reponse['est_venue']);
        $this->assertNotNull($reponse['venue_le']);
    }

    public function test_le_pointage_n_ouvre_que_deux_heures_avant_la_seance(): void
    {
        $client = static::createClient();
        [$gerant, , $reservation] = $this->decor('+2 days');
        $client->loginUser($gerant);

        $client->request('POST', '/api/reservations/' . $reservation->id . '/venue');

        $this->assertResponseStatusCodeSame(409);
    }

    public function test_on_ne_pointe_pas_une_reservation_annulee(): void
    {
        $client = static::createClient();
        [$gerant, , $reservation] = $this->decor('+1 hour', true);
        $client->loginUser($gerant);

        $client->request('POST', '/api/reservations/' . $reservation->id . '/venue');

        $this->assertResponseStatusCodeSame(409);
    }

    public function test_un_code_deja_pointe_est_signale(): void
    {
        $client = static::createClient();
        [$gerant, , $reservation] = $this->decor();
        $client->loginUser($gerant);

        $client->request('POST', '/api/reservations/' . $reservation->id . '/venue');
        $client->request('POST', '/api/reservations/' . $reservation->id . '/venue');

        $this->assertResponseStatusCodeSame(409);
        $this->assertStringContainsString('déjà pointée', $this->lire_reponse($client)['message']);
    }

    public function test_un_autre_gerant_ne_peut_pas_pointer(): void
    {
        $client = static::createClient();
        [, , $reservation] = $this->decor();
        $client->loginUser($this->creer_utilisateur('gerant', 'autre@exemple.fr'));

        $client->request('POST', '/api/reservations/' . $reservation->id . '/venue');

        $this->assertResponseStatusCodeSame(403);
    }

    public function test_on_peut_corriger_une_erreur_de_pointage(): void
    {
        $client = static::createClient();
        [$gerant, , $reservation] = $this->decor();
        $client->loginUser($gerant);
        $client->request('POST', '/api/reservations/' . $reservation->id . '/venue');

        $client->request('DELETE', '/api/reservations/' . $reservation->id . '/venue');

        $this->assertResponseIsSuccessful();
        $reponse = $this->lire_reponse($client);
        $this->assertFalse($reponse['est_venue']);
        $this->assertNull($reponse['venue_le']);
    }

    public function test_une_reservation_pointee_ne_peut_plus_etre_annulee(): void
    {
        $client = static::createClient();
        [$gerant, , $reservation] = $this->decor();
        $client->loginUser($gerant);
        $client->request('POST', '/api/reservations/' . $reservation->id . '/venue');

        $client->request('DELETE', '/api/reservations/' . $reservation->id);

        $this->assertResponseStatusCodeSame(409);
    }
}