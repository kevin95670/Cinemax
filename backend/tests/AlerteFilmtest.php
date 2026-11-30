<?php

namespace App\Tests;

use App\Entity\AlerteFilm;
use App\Entity\Cinema;
use App\Entity\Film;
use App\Entity\Utilisateur;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

class AlerteFilmTest extends WebTestCase
{
    // Centre de Paris : Versailles est à ≈ 17,9 km, Meaux à ≈ 40 km
    private const PARIS_LATITUDE = 48.8566;
    private const PARIS_LONGITUDE = 2.3522;
    private const VERSAILLES = [48.8049, 2.1204];
    private const MEAUX = [48.9600, 2.8788];

    private function creer_utilisateur(string $role, string $email): Utilisateur
    {
        $gestionnaire = static::getContainer()->get('doctrine')->getManager();

        $utilisateur = new Utilisateur();
        $utilisateur->nom = 'Personne';
        $utilisateur->email = $email;
        $utilisateur->role = $role;
        $utilisateur->mot_de_passe = 'inutile-dans-ces-tests';
        $gestionnaire->persist($utilisateur);
        $gestionnaire->flush();

        return $utilisateur;
    }

    private function creer_film(string $titre = 'Un film'): Film
    {
        $gestionnaire = static::getContainer()->get('doctrine')->getManager();

        $film = new Film();
        $film->titre = $titre;
        $film->genre = 'drame';
        $film->duree_minutes = 100;
        $film->date_sortie = new \DateTimeImmutable('2026-01-01');
        $gestionnaire->persist($film);
        $gestionnaire->flush();

        return $film;
    }

    private function creer_cinema(Utilisateur $gerant, ?array $position): Cinema
    {
        $gestionnaire = static::getContainer()->get('doctrine')->getManager();

        $cinema = new Cinema();
        $cinema->nom = 'Ciné du Test';
        $cinema->adresse = '1 rue du Test';
        $cinema->ville = 'Paris';
        $cinema->latitude = $position[0] ?? null;
        $cinema->longitude = $position[1] ?? null;
        $cinema->gerant = $gerant;
        $gestionnaire->persist($cinema);
        $gestionnaire->flush();

        return $cinema;
    }

    // Une alerte posée directement en base : « prévenez-moi dans 25 km autour de Paris »
    private function creer_alerte(Utilisateur $spectateur, Film $film, int $rayon_km = 25): void
    {
        $gestionnaire = static::getContainer()->get('doctrine')->getManager();

        $alerte = new AlerteFilm();
        $alerte->utilisateur = $spectateur;
        $alerte->film = $film;
        $alerte->latitude = self::PARIS_LATITUDE;
        $alerte->longitude = self::PARIS_LONGITUDE;
        $alerte->rayon_km = $rayon_km;
        $gestionnaire->persist($alerte);
        $gestionnaire->flush();
    }

    private function lire_reponse($client): array
    {
        return json_decode($client->getResponse()->getContent(), true);
    }

    private function demander_alerte($client, Film $film, array $corps): void
    {
        $client->jsonRequest('PUT', '/api/films/' . $film->id . '/alerte', $corps);
    }

    // Le gérant ajoute une séance de ce film dans ce cinéma
    private function ajouter_seance($client, Film $film, Cinema $cinema): void
    {
        $client->jsonRequest('POST', '/api/seances', [
            'film_id' => $film->id,
            'cinema_id' => $cinema->id,
            'salle' => 'Salle 1',
            'date_heure' => (new \DateTimeImmutable('+3 days 20:00'))->format('Y-m-d\TH:i'),
            'version' => 'VF',
            'nombre_places' => 50,
        ]);
        $this->assertResponseIsSuccessful();
    }

    // Les notifications de cette personne
    private function notifications_de($client, Utilisateur $utilisateur): array
    {
        $client->loginUser($utilisateur);
        $client->request('GET', '/api/notifications');

        return $this->lire_reponse($client)['notifications'];
    }

    public function test_un_spectateur_active_une_alerte(): void
    {
        $client = static::createClient();
        $film = $this->creer_film();
        $client->loginUser($this->creer_utilisateur('spectateur', 'spectateur@exemple.fr'));

        $this->demander_alerte($client, $film, ['latitude' => self::PARIS_LATITUDE, 'longitude' => self::PARIS_LONGITUDE, 'rayon_km' => 25]);

        $this->assertResponseIsSuccessful();
        $this->assertSame(['actif' => true, 'rayon_km' => 25], $this->lire_reponse($client));
    }

    public function test_sans_alerte_le_film_est_inactif(): void
    {
        $client = static::createClient();
        $film = $this->creer_film();
        $client->loginUser($this->creer_utilisateur('spectateur', 'spectateur@exemple.fr'));

        $client->request('GET', '/api/films/' . $film->id . '/alerte');

        $this->assertSame(['actif' => false, 'rayon_km' => null], $this->lire_reponse($client));
    }

    public function test_il_faut_etre_spectateur(): void
    {
        $client = static::createClient();
        $film = $this->creer_film();

        $this->demander_alerte($client, $film, ['latitude' => 48.8, 'longitude' => 2.3, 'rayon_km' => 25]);
        $this->assertResponseStatusCodeSame(401);

        $client->loginUser($this->creer_utilisateur('gerant', 'gerant@exemple.fr'));
        $this->demander_alerte($client, $film, ['latitude' => 48.8, 'longitude' => 2.3, 'rayon_km' => 25]);
        $this->assertResponseStatusCodeSame(403);
    }

    public function test_un_rayon_ou_une_position_invalide_est_refuse(): void
    {
        $client = static::createClient();
        $film = $this->creer_film();
        $client->loginUser($this->creer_utilisateur('spectateur', 'spectateur@exemple.fr'));

        $this->demander_alerte($client, $film, ['latitude' => 48.8, 'longitude' => 2.3, 'rayon_km' => 30]);
        $this->assertResponseStatusCodeSame(422);
        $this->assertArrayHasKey('rayon_km', $this->lire_reponse($client)['errors']);

        $this->demander_alerte($client, $film, ['latitude' => 120, 'longitude' => 2.3, 'rayon_km' => 25]);
        $this->assertResponseStatusCodeSame(422);
        $this->assertArrayHasKey('latitude', $this->lire_reponse($client)['errors']);
    }

    public function test_reactiver_une_alerte_la_met_a_jour_sans_la_dupliquer(): void
    {
        $client = static::createClient();
        $film = $this->creer_film();
        $client->loginUser($this->creer_utilisateur('spectateur', 'spectateur@exemple.fr'));

        $this->demander_alerte($client, $film, ['latitude' => 48.8, 'longitude' => 2.3, 'rayon_km' => 25]);
        $this->demander_alerte($client, $film, ['latitude' => 48.8, 'longitude' => 2.3, 'rayon_km' => 50]);

        $this->assertSame(50, $this->lire_reponse($client)['rayon_km']);
        $this->assertSame(1, static::getContainer()->get('doctrine')->getRepository(AlerteFilm::class)->count([]));
    }

    public function test_on_peut_annuler_son_alerte(): void
    {
        $client = static::createClient();
        $film = $this->creer_film();
        $client->loginUser($this->creer_utilisateur('spectateur', 'spectateur@exemple.fr'));
        $this->demander_alerte($client, $film, ['latitude' => 48.8, 'longitude' => 2.3, 'rayon_km' => 25]);

        $client->request('DELETE', '/api/films/' . $film->id . '/alerte');
        $this->assertResponseIsSuccessful();

        $client->request('GET', '/api/films/' . $film->id . '/alerte');
        $this->assertFalse($this->lire_reponse($client)['actif']);
    }

    public function test_une_nouvelle_seance_dans_le_rayon_previent_la_personne_et_supprime_l_alerte(): void
    {
        $client = static::createClient();
        $gerant = $this->creer_utilisateur('gerant', 'gerant@exemple.fr');
        $spectateur = $this->creer_utilisateur('spectateur', 'spectateur@exemple.fr');
        $film = $this->creer_film('Le Dernier Phare');
        $cinema = $this->creer_cinema($gerant, self::VERSAILLES);
        $this->creer_alerte($spectateur, $film);

        $client->loginUser($gerant);
        $this->ajouter_seance($client, $film, $cinema);

        $notifications = $this->notifications_de($client, $spectateur);
        $this->assertCount(1, $notifications);
        $this->assertSame('film_programme', $notifications[0]['type']);
        $this->assertSame('/films/' . $film->id, $notifications[0]['lien']);
        $this->assertStringContainsString('Le Dernier Phare', $notifications[0]['message']);
        $this->assertStringContainsString('17,9 km', $notifications[0]['message']);

        // L'alerte a rempli son rôle : elle est supprimée
        $client->request('GET', '/api/films/' . $film->id . '/alerte');
        $this->assertFalse($this->lire_reponse($client)['actif']);
    }

    public function test_une_seance_hors_du_rayon_ne_previent_personne(): void
    {
        $client = static::createClient();
        $gerant = $this->creer_utilisateur('gerant', 'gerant@exemple.fr');
        $spectateur = $this->creer_utilisateur('spectateur', 'spectateur@exemple.fr');
        $film = $this->creer_film();
        $cinema = $this->creer_cinema($gerant, self::MEAUX);   // ≈ 40 km : hors des 25 km
        $this->creer_alerte($spectateur, $film);

        $client->loginUser($gerant);
        $this->ajouter_seance($client, $film, $cinema);

        $this->assertSame([], $this->notifications_de($client, $spectateur));

        // L'alerte reste active : on attend toujours une séance plus proche
        $client->request('GET', '/api/films/' . $film->id . '/alerte');
        $this->assertTrue($this->lire_reponse($client)['actif']);
    }

    public function test_une_seance_d_un_autre_film_ne_previent_personne(): void
    {
        $client = static::createClient();
        $gerant = $this->creer_utilisateur('gerant', 'gerant@exemple.fr');
        $spectateur = $this->creer_utilisateur('spectateur', 'spectateur@exemple.fr');
        $film_attendu = $this->creer_film('Le film attendu');
        $autre_film = $this->creer_film('Un autre film');
        $cinema = $this->creer_cinema($gerant, self::VERSAILLES);
        $this->creer_alerte($spectateur, $film_attendu);

        $client->loginUser($gerant);
        $this->ajouter_seance($client, $autre_film, $cinema);

        $this->assertSame([], $this->notifications_de($client, $spectateur));
    }

    public function test_un_cinema_sans_position_est_ignore(): void
    {
        $client = static::createClient();
        $gerant = $this->creer_utilisateur('gerant', 'gerant@exemple.fr');
        $spectateur = $this->creer_utilisateur('spectateur', 'spectateur@exemple.fr');
        $film = $this->creer_film();
        $cinema = $this->creer_cinema($gerant, null);
        $this->creer_alerte($spectateur, $film);

        $client->loginUser($gerant);
        $this->ajouter_seance($client, $film, $cinema);

        $this->assertSame([], $this->notifications_de($client, $spectateur));
    }
}