<?php

namespace App\Tests;

use App\Entity\Cinema;
use App\Entity\Film;
use App\Entity\Reservation;
use App\Entity\Seance;
use App\Entity\Utilisateur;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

class StatistiquesTest extends WebTestCase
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
        $utilisateur->mot_de_passe = 'inutile-dans-ces-tests';
        $this->gestionnaire()->persist($utilisateur);
        $this->gestionnaire()->flush();

        return $utilisateur;
    }

    private function creer_film(string $titre): Film
    {
        $film = new Film();
        $film->titre = $titre;
        $film->genre = 'drame';
        $film->duree_minutes = 100;
        $film->date_sortie = new \DateTimeImmutable('2026-01-01');
        $this->gestionnaire()->persist($film);
        $this->gestionnaire()->flush();

        return $film;
    }

    private function creer_cinema(Utilisateur $gerant, string $nom = 'Ciné du Test'): Cinema
    {
        $cinema = new Cinema();
        $cinema->nom = $nom;
        $cinema->adresse = '1 rue du Test';
        $cinema->ville = 'Paris';
        $cinema->gerant = $gerant;
        $this->gestionnaire()->persist($cinema);
        $this->gestionnaire()->flush();

        return $cinema;
    }

    // Une séance ($decalage : '-2 days' pour une séance passée, '+2 days' pour une à venir)
    private function creer_seance(Cinema $cinema, Film $film, string $decalage, int $places, int $reservees, bool $retiree = false): Seance
    {
        $seance = new Seance();
        $seance->film = $film;
        $seance->cinema = $cinema;
        $seance->salle = 'Salle 1';
        $seance->date_heure = new \DateTimeImmutable($decalage);
        $seance->version = 'VF';
        $seance->nombre_places = $places;
        $seance->places_reservees = $reservees;
        $seance->est_retiree = $retiree;
        $this->gestionnaire()->persist($seance);
        $this->gestionnaire()->flush();

        return $seance;
    }

    private function creer_reservation(Seance $seance, Utilisateur $spectateur, int $places, bool $venue = false, bool $annulee = false): void
    {
        $reservation = new Reservation();
        $reservation->utilisateur = $spectateur;
        $reservation->seance = $seance;
        $reservation->nombre_places = $places;
        $reservation->code = Reservation::generer_code();
        $reservation->est_venue = $venue;
        $reservation->est_annulee = $annulee;
        $this->gestionnaire()->persist($reservation);
        $this->gestionnaire()->flush();
    }

    private function lire_reponse($client): array
    {
        return json_decode($client->getResponse()->getContent(), true);
    }

    public function test_les_chiffres_du_passe(): void
    {
        $client = static::createClient();
        $gerant = $this->creer_utilisateur('gerant', 'gerant@exemple.fr');
        $spectateur = $this->creer_utilisateur('spectateur', 'spectateur@exemple.fr');
        $cinema = $this->creer_cinema($gerant);
        $film_a = $this->creer_film('Film A');
        $film_b = $this->creer_film('Film B');

        $seance_a = $this->creer_seance($cinema, $film_a, '-2 days', 100, 60);
        $this->creer_seance($cinema, $film_b, '-5 days', 50, 10);
        $this->creer_reservation($seance_a, $spectateur, 40, venue: true);
        $this->creer_reservation($seance_a, $spectateur, 1, annulee: true);
        $client->loginUser($gerant);

        $client->request('GET', '/api/mon-cinema/statistiques');

        $this->assertResponseIsSuccessful();
        $passe = $this->lire_reponse($client)['passe'];
        $this->assertSame(2, $passe['seances']);
        $this->assertSame(150, $passe['places']);
        $this->assertSame(70, $passe['reservees']);
        $this->assertEqualsWithDelta(46.7, $passe['taux_remplissage'], 0.01);
        $this->assertSame(40, $passe['venues']);
        $this->assertEqualsWithDelta(57.1, $passe['taux_presence'], 0.01);
        $this->assertSame(1, $passe['annulations']);

        // Les films sont classés du plus réservé au moins réservé
        $this->assertSame('Film A', $passe['par_film'][0]['titre']);
        $this->assertSame(60, $passe['par_film'][0]['reservees']);
        $this->assertEqualsWithDelta(60.0, $passe['par_film'][0]['taux_remplissage'], 0.01);
    }

    public function test_les_chiffres_des_sept_prochains_jours(): void
    {
        $client = static::createClient();
        $gerant = $this->creer_utilisateur('gerant', 'gerant@exemple.fr');
        $cinema = $this->creer_cinema($gerant);
        $film = $this->creer_film('Film A');
        $this->creer_seance($cinema, $film, '+2 days', 100, 25);
        $this->creer_seance($cinema, $film, '+20 days', 100, 90);   // trop loin : pas compté
        $client->loginUser($gerant);

        $client->request('GET', '/api/mon-cinema/statistiques');

        $a_venir = $this->lire_reponse($client)['a_venir'];
        $this->assertSame(1, $a_venir['seances']);
        $this->assertSame(25, $a_venir['reservees']);
        $this->assertEqualsWithDelta(25.0, $a_venir['taux_remplissage'], 0.01);
    }

    public function test_la_periode_limite_les_seances_passees(): void
    {
        $client = static::createClient();
        $gerant = $this->creer_utilisateur('gerant', 'gerant@exemple.fr');
        $cinema = $this->creer_cinema($gerant);
        $film = $this->creer_film('Film A');
        $this->creer_seance($cinema, $film, '-2 days', 100, 50);
        $this->creer_seance($cinema, $film, '-20 days', 100, 50);
        $client->loginUser($gerant);

        $client->request('GET', '/api/mon-cinema/statistiques?periode=7');
        $this->assertSame(1, $this->lire_reponse($client)['passe']['seances']);

        $client->request('GET', '/api/mon-cinema/statistiques?periode=30');
        $this->assertSame(2, $this->lire_reponse($client)['passe']['seances']);
    }

    public function test_les_seances_retirees_ne_comptent_pas(): void
    {
        $client = static::createClient();
        $gerant = $this->creer_utilisateur('gerant', 'gerant@exemple.fr');
        $cinema = $this->creer_cinema($gerant);
        $film = $this->creer_film('Film A');
        $this->creer_seance($cinema, $film, '-2 days', 100, 50, retiree: true);
        $client->loginUser($gerant);

        $client->request('GET', '/api/mon-cinema/statistiques');

        $this->assertSame(0, $this->lire_reponse($client)['passe']['seances']);
    }

    public function test_on_peut_filtrer_par_cinema(): void
    {
        $client = static::createClient();
        $gerant = $this->creer_utilisateur('gerant', 'gerant@exemple.fr');
        $cinema_un = $this->creer_cinema($gerant, 'Premier');
        $cinema_deux = $this->creer_cinema($gerant, 'Second');
        $film = $this->creer_film('Film A');
        $this->creer_seance($cinema_un, $film, '-2 days', 100, 50);
        $this->creer_seance($cinema_deux, $film, '-2 days', 40, 10);
        $client->loginUser($gerant);

        $client->request('GET', '/api/mon-cinema/statistiques');
        $this->assertSame(2, $this->lire_reponse($client)['passe']['seances']);

        $client->request('GET', '/api/mon-cinema/statistiques?cinema_id=' . $cinema_deux->id);
        $passe = $this->lire_reponse($client)['passe'];
        $this->assertSame(1, $passe['seances']);
        $this->assertSame(40, $passe['places']);
    }

    public function test_le_cinema_d_un_autre_gerant_est_interdit(): void
    {
        $client = static::createClient();
        $cinema = $this->creer_cinema($this->creer_utilisateur('gerant', 'createur@exemple.fr'));
        $client->loginUser($this->creer_utilisateur('gerant', 'autre@exemple.fr'));

        $client->request('GET', '/api/mon-cinema/statistiques?cinema_id=' . $cinema->id);

        $this->assertResponseStatusCodeSame(403);
    }

    public function test_un_gerant_sans_seance_n_a_que_des_zeros(): void
    {
        $client = static::createClient();
        $client->loginUser($this->creer_utilisateur('gerant', 'gerant@exemple.fr'));

        $client->request('GET', '/api/mon-cinema/statistiques');

        $this->assertResponseIsSuccessful();
        $passe = $this->lire_reponse($client)['passe'];
        $this->assertSame(0, $passe['seances']);
        $this->assertNull($passe['taux_remplissage']);
        $this->assertNull($passe['taux_presence']);
        $this->assertSame([], $passe['par_film']);
    }

    public function test_une_periode_invalide_est_refusee(): void
    {
        $client = static::createClient();
        $client->loginUser($this->creer_utilisateur('gerant', 'gerant@exemple.fr'));

        $client->request('GET', '/api/mon-cinema/statistiques?periode=15');

        $this->assertResponseStatusCodeSame(400);
    }

    public function test_il_faut_etre_gerant(): void
    {
        $client = static::createClient();

        $client->request('GET', '/api/mon-cinema/statistiques');
        $this->assertResponseStatusCodeSame(401);

        $client->loginUser($this->creer_utilisateur('spectateur', 'spectateur@exemple.fr'));
        $client->request('GET', '/api/mon-cinema/statistiques');
        $this->assertResponseStatusCodeSame(403);
    }
}