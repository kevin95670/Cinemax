<?php

namespace App\Tests;

use App\Entity\Cinema;
use App\Entity\Film;
use App\Entity\Seance;
use App\Entity\Utilisateur;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

class SeanceTest extends WebTestCase
{
    private function creer_utilisateur(string $role, string $email): Utilisateur
    {
        $gestionnaire = static::getContainer()->get('doctrine')->getManager();

        $utilisateur = new Utilisateur();
        $utilisateur->nom = 'Personne ' . $role;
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

    // $quand : n'importe quelle date écrite en anglais, ex. '+1 day 14:00' ou '-1 day'
    private function creer_seance(Cinema $cinema, Film $film, string $quand = '+1 day 14:00', bool $retiree = false): Seance
    {
        $gestionnaire = static::getContainer()->get('doctrine')->getManager();

        $seance = new Seance();
        $seance->cinema = $cinema;
        $seance->film = $film;
        $seance->salle = 'Salle 1';
        $seance->date_heure = new \DateTimeImmutable($quand);
        $seance->est_retiree = $retiree;
        $gestionnaire->persist($seance);
        $gestionnaire->flush();

        return $seance;
    }

    private function donnees_seance(Cinema $cinema, Film $film, array $changements = []): array
    {
        return array_merge([
            'film_id' => $film->id,
            'cinema_id' => $cinema->id,
            'salle' => 'Salle 3',
            'date_heure' => (new \DateTimeImmutable('+2 days 20:45'))->format('Y-m-d\TH:i'),
            'version' => 'VOST',
            'nombre_places' => 80,
        ], $changements);
    }

    private function lire_reponse($client): array
    {
        return json_decode($client->getResponse()->getContent(), true);
    }

    public function test_un_gerant_peut_programmer_une_seance_dans_son_cinema(): void
    {
        $client = static::createClient();
        $gerant = $this->creer_utilisateur('gerant', 'gerant@exemple.fr');
        $cinema = $this->creer_cinema($gerant);
        $film = $this->creer_film();

        $client->loginUser($gerant);
        $client->jsonRequest('POST', '/api/seances', $this->donnees_seance($cinema, $film));

        $this->assertResponseStatusCodeSame(201);
        $reponse = $this->lire_reponse($client);
        $this->assertSame('VOST', $reponse['version']);
        $this->assertSame(80, $reponse['nombre_places']);
        $this->assertSame('Un film', $reponse['film']['titre']);
    }

    public function test_un_gerant_ne_peut_pas_programmer_dans_le_cinema_d_un_autre(): void
    {
        $client = static::createClient();
        $proprietaire = $this->creer_utilisateur('gerant', 'proprietaire@exemple.fr');
        $intrus = $this->creer_utilisateur('gerant', 'intrus@exemple.fr');
        $cinema = $this->creer_cinema($proprietaire);
        $film = $this->creer_film();

        $client->loginUser($intrus);
        $client->jsonRequest('POST', '/api/seances', $this->donnees_seance($cinema, $film));

        $this->assertResponseStatusCodeSame(403);
    }

    public function test_un_spectateur_ne_peut_pas_programmer_de_seance(): void
    {
        $client = static::createClient();
        $cinema = $this->creer_cinema($this->creer_utilisateur('gerant', 'gerant@exemple.fr'));
        $film = $this->creer_film();

        $client->loginUser($this->creer_utilisateur('spectateur', 'spectateur@exemple.fr'));
        $client->jsonRequest('POST', '/api/seances', $this->donnees_seance($cinema, $film));

        $this->assertResponseStatusCodeSame(403);
    }

    public function test_une_seance_dans_le_passe_est_refusee(): void
    {
        $client = static::createClient();
        $gerant = $this->creer_utilisateur('gerant', 'gerant@exemple.fr');
        $cinema = $this->creer_cinema($gerant);
        $film = $this->creer_film();

        $client->loginUser($gerant);
        $hier = (new \DateTimeImmutable('-1 day'))->format('Y-m-d\TH:i');
        $client->jsonRequest('POST', '/api/seances', $this->donnees_seance($cinema, $film, ['date_heure' => $hier]));

        $this->assertResponseStatusCodeSame(422);
        $this->assertArrayHasKey('date_heure', $this->lire_reponse($client)['errors']);
    }

    public function test_une_version_inconnue_est_refusee(): void
    {
        $client = static::createClient();
        $gerant = $this->creer_utilisateur('gerant', 'gerant@exemple.fr');
        $cinema = $this->creer_cinema($gerant);
        $film = $this->creer_film();

        $client->loginUser($gerant);
        $client->jsonRequest('POST', '/api/seances', $this->donnees_seance($cinema, $film, ['version' => 'VO']));

        $this->assertResponseStatusCodeSame(422);
    }

    public function test_un_film_inexistant_est_refuse(): void
    {
        $client = static::createClient();
        $gerant = $this->creer_utilisateur('gerant', 'gerant@exemple.fr');
        $cinema = $this->creer_cinema($gerant);
        $film = $this->creer_film();

        $client->loginUser($gerant);
        $client->jsonRequest('POST', '/api/seances', $this->donnees_seance($cinema, $film, ['film_id' => 999999]));

        $this->assertResponseStatusCodeSame(422);
        $this->assertArrayHasKey('film_id', $this->lire_reponse($client)['errors']);
    }

    public function test_un_gerant_peut_modifier_sa_seance(): void
    {
        $client = static::createClient();
        $gerant = $this->creer_utilisateur('gerant', 'gerant@exemple.fr');
        $cinema = $this->creer_cinema($gerant);
        $film = $this->creer_film();
        $seance = $this->creer_seance($cinema, $film);

        $client->loginUser($gerant);
        $client->jsonRequest('PUT', '/api/seances/' . $seance->id, $this->donnees_seance($cinema, $film, ['salle' => 'Salle 9']));

        $this->assertResponseIsSuccessful();
        $this->assertSame('Salle 9', $this->lire_reponse($client)['salle']);
    }

    public function test_un_gerant_ne_peut_pas_modifier_la_seance_d_un_autre(): void
    {
        $client = static::createClient();
        $proprietaire = $this->creer_utilisateur('gerant', 'proprietaire@exemple.fr');
        $intrus = $this->creer_utilisateur('gerant', 'intrus@exemple.fr');
        $cinema = $this->creer_cinema($proprietaire);
        $film = $this->creer_film();
        $seance = $this->creer_seance($cinema, $film);

        $client->loginUser($intrus);
        $client->jsonRequest('PUT', '/api/seances/' . $seance->id, $this->donnees_seance($cinema, $film));

        $this->assertResponseStatusCodeSame(403);
    }

    public function test_la_liste_d_un_film_ne_montre_que_les_seances_a_venir_non_retirees(): void
    {
        $client = static::createClient();
        $cinema = $this->creer_cinema($this->creer_utilisateur('gerant', 'gerant@exemple.fr'));
        $film = $this->creer_film();
        $this->creer_seance($cinema, $film, '-1 day');                       // passée
        $this->creer_seance($cinema, $film, '+1 day 14:00', retiree: true);  // retirée
        $this->creer_seance($cinema, $film, '+3 days 14:00');                // à venir, plus tard
        $this->creer_seance($cinema, $film, '+1 day 20:00');                 // à venir, plus tôt

        $client->request('GET', '/api/films/' . $film->id . '/seances');

        $this->assertResponseIsSuccessful();
        $seances = $this->lire_reponse($client);
        $this->assertCount(2, $seances);
        // Triées de la plus proche à la plus lointaine
        $this->assertLessThan($seances[1]['date_heure'], $seances[0]['date_heure']);
    }

    public function test_on_peut_filtrer_les_seances_par_jour(): void
    {
        $client = static::createClient();
        $cinema = $this->creer_cinema($this->creer_utilisateur('gerant', 'gerant@exemple.fr'));
        $film = $this->creer_film();
        $this->creer_seance($cinema, $film, 'tomorrow 14:00');
        $this->creer_seance($cinema, $film, '+3 days 14:00');
        $demain = (new \DateTimeImmutable('tomorrow'))->format('Y-m-d');

        $client->request('GET', '/api/films/' . $film->id . '/seances?jour=' . $demain);

        $this->assertCount(1, $this->lire_reponse($client));
    }

    public function test_un_jour_mal_ecrit_donne_400(): void
    {
        $client = static::createClient();
        $film = $this->creer_film();

        $client->request('GET', '/api/films/' . $film->id . '/seances?jour=demain');

        $this->assertResponseStatusCodeSame(400);
    }

    public function test_la_liste_d_un_cinema_ne_montre_que_ses_seances(): void
    {
        $client = static::createClient();
        $cinema = $this->creer_cinema($this->creer_utilisateur('gerant', 'gerant@exemple.fr'));
        $autre_cinema = $this->creer_cinema($this->creer_utilisateur('gerant', 'autre@exemple.fr'));
        $film = $this->creer_film();
        $this->creer_seance($cinema, $film);
        $this->creer_seance($autre_cinema, $film);

        $client->request('GET', '/api/cinemas/' . $cinema->id . '/seances');

        $this->assertCount(1, $this->lire_reponse($client));
    }

    public function test_ne_plus_jouer_un_film_cache_ses_seances_et_reprogrammer_les_remet(): void
    {
        $client = static::createClient();
        $gerant = $this->creer_utilisateur('gerant', 'gerant@exemple.fr');
        $cinema = $this->creer_cinema($gerant);
        $film = $this->creer_film();
        $this->creer_seance($cinema, $film, '+1 day 14:00');
        $this->creer_seance($cinema, $film, '+2 days 14:00');
        $client->loginUser($gerant);

        $client->request('POST', "/api/cinemas/{$cinema->id}/films/{$film->id}/retrait");
        $this->assertResponseIsSuccessful();
        $this->assertSame(2, $this->lire_reponse($client)['seances_modifiees']);

        $client->request('GET', '/api/films/' . $film->id . '/seances');
        $this->assertCount(0, $this->lire_reponse($client));

        // Le gérant, lui, voit toujours ses séances retirées
        $client->request('GET', '/api/mon-cinema/seances');
        $this->assertCount(2, $this->lire_reponse($client));

        $client->request('DELETE', "/api/cinemas/{$cinema->id}/films/{$film->id}/retrait");
        $this->assertResponseIsSuccessful();

        $client->request('GET', '/api/films/' . $film->id . '/seances');
        $this->assertCount(2, $this->lire_reponse($client));
    }

    public function test_un_gerant_ne_peut_pas_retirer_un_film_du_cinema_d_un_autre(): void
    {
        $client = static::createClient();
        $proprietaire = $this->creer_utilisateur('gerant', 'proprietaire@exemple.fr');
        $intrus = $this->creer_utilisateur('gerant', 'intrus@exemple.fr');
        $cinema = $this->creer_cinema($proprietaire);
        $film = $this->creer_film();
        $this->creer_seance($cinema, $film);

        $client->loginUser($intrus);
        $client->request('POST', "/api/cinemas/{$cinema->id}/films/{$film->id}/retrait");

        $this->assertResponseStatusCodeSame(403);
    }
}