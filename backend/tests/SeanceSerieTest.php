<?php

namespace App\Tests;

use App\Entity\Cinema;
use App\Entity\Film;
use App\Entity\Seance;
use App\Entity\Utilisateur;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

class SeanceSerieTest extends WebTestCase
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

    // Un film de 100 minutes : une séance à 20h00 occupe la salle jusqu'à 21h55 (marge de 15 minutes comprise)
    private function creer_film(): Film
    {
        $film = new Film();
        $film->titre = 'Un film';
        $film->genre = 'drame';
        $film->duree_minutes = 100;
        $film->date_sortie = new \DateTimeImmutable('2026-01-01');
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

    private function creer_seance_en_base(Cinema $cinema, Film $film, \DateTimeImmutable $date_heure, string $salle = 'Salle 1'): Seance
    {
        $seance = new Seance();
        $seance->film = $film;
        $seance->cinema = $cinema;
        $seance->salle = $salle;
        $seance->date_heure = $date_heure;
        $seance->version = 'VF';
        $seance->nombre_places = 50;
        $this->gestionnaire()->persist($seance);
        $this->gestionnaire()->flush();

        return $seance;
    }

    // Le gérant, son cinéma, un film : le décor de presque tous les tests
    private function decor(): array
    {
        $gerant = $this->creer_utilisateur('gerant', 'gerant' . uniqid() . '@exemple.fr');

        return [$gerant, $this->creer_cinema($gerant), $this->creer_film()];
    }

    // Le prochain lundi à minuit : tous les calculs de dates partent de là
    private function lundi(): \DateTimeImmutable
    {
        return new \DateTimeImmutable('next monday');
    }

    private function donnees_serie(Cinema $cinema, Film $film, array $changements = []): array
    {
        $lundi = $this->lundi();

        return array_merge([
            'film_id' => $film->id,
            'cinema_id' => $cinema->id,
            'salle' => 'Salle 1',
            'heure' => '20:00',
            'date_debut' => $lundi->format('Y-m-d'),
            'date_fin' => $lundi->modify('+13 days')->format('Y-m-d'),
            'jours' => [1, 3],   // lundi et mercredi
            'version' => 'VF',
            'nombre_places' => 50,
        ], $changements);
    }

    private function donnees_seance(Cinema $cinema, Film $film, string $date_heure, string $salle = 'Salle 1'): array
    {
        return [
            'film_id' => $film->id,
            'cinema_id' => $cinema->id,
            'salle' => $salle,
            'date_heure' => $date_heure,
            'version' => 'VF',
            'nombre_places' => 50,
        ];
    }

    private function lire_reponse($client): array
    {
        return json_decode($client->getResponse()->getContent(), true);
    }

    // ---- La série ----

    public function test_la_serie_cree_les_seances_des_jours_choisis(): void
    {
        $client = static::createClient();
        [$gerant, $cinema, $film] = $this->decor();
        $client->loginUser($gerant);

        // Deux semaines, lundi et mercredi : 2 lundis + 2 mercredis
        $client->jsonRequest('POST', '/api/seances/serie', $this->donnees_serie($cinema, $film));

        $this->assertResponseStatusCodeSame(201);
        $this->assertSame(4, $this->lire_reponse($client)['creees']);
        $this->assertSame(4, $this->gestionnaire()->getRepository(Seance::class)->count([]));
    }

    public function test_la_serie_ignore_les_creneaux_deja_pris_et_cree_les_autres(): void
    {
        $client = static::createClient();
        [$gerant, $cinema, $film] = $this->decor();
        // Le lundi à 20h30 : la salle est occupée au moment de la séance de 20h00
        $this->creer_seance_en_base($cinema, $film, $this->lundi()->setTime(20, 30));
        $client->loginUser($gerant);

        $client->jsonRequest('POST', '/api/seances/serie', $this->donnees_serie($cinema, $film, [
            'date_fin' => $this->lundi()->modify('+2 days')->format('Y-m-d'),   // un lundi et un mercredi
        ]));

        $this->assertResponseStatusCodeSame(201);
        $reponse = $this->lire_reponse($client);
        $this->assertSame(1, $reponse['creees']);
        $this->assertCount(1, $reponse['ignorees']);
        $this->assertStringContainsString('déjà occupée', $reponse['ignorees'][0]);
    }

    public function test_une_serie_qui_ne_cree_rien_est_refusee(): void
    {
        $client = static::createClient();
        [$gerant, $cinema, $film] = $this->decor();
        $this->creer_seance_en_base($cinema, $film, $this->lundi()->setTime(20, 30));
        $client->loginUser($gerant);

        // Seulement le lundi, et le lundi est pris
        $client->jsonRequest('POST', '/api/seances/serie', $this->donnees_serie($cinema, $film, [
            'jours' => [1],
            'date_fin' => $this->lundi()->modify('+2 days')->format('Y-m-d'),
        ]));

        $this->assertResponseStatusCodeSame(422);
        $this->assertArrayHasKey('serie', $this->lire_reponse($client)['errors']);
    }

    public function test_une_serie_sans_jour_est_refusee(): void
    {
        $client = static::createClient();
        [$gerant, $cinema, $film] = $this->decor();
        $client->loginUser($gerant);

        $client->jsonRequest('POST', '/api/seances/serie', $this->donnees_serie($cinema, $film, ['jours' => []]));

        $this->assertResponseStatusCodeSame(422);
        $this->assertArrayHasKey('jours', $this->lire_reponse($client)['errors']);
    }

    public function test_une_date_de_fin_avant_le_debut_est_refusee(): void
    {
        $client = static::createClient();
        [$gerant, $cinema, $film] = $this->decor();
        $client->loginUser($gerant);

        $client->jsonRequest('POST', '/api/seances/serie', $this->donnees_serie($cinema, $film, [
            'date_fin' => $this->lundi()->modify('-1 day')->format('Y-m-d'),
        ]));

        $this->assertResponseStatusCodeSame(422);
        $this->assertArrayHasKey('date_fin', $this->lire_reponse($client)['errors']);
    }

    public function test_une_serie_de_plus_de_60_jours_est_refusee(): void
    {
        $client = static::createClient();
        [$gerant, $cinema, $film] = $this->decor();
        $client->loginUser($gerant);

        $client->jsonRequest('POST', '/api/seances/serie', $this->donnees_serie($cinema, $film, [
            'date_fin' => $this->lundi()->modify('+90 days')->format('Y-m-d'),
        ]));

        $this->assertResponseStatusCodeSame(422);
        $this->assertArrayHasKey('date_fin', $this->lire_reponse($client)['errors']);
    }

    public function test_un_gerant_ne_programme_pas_de_serie_dans_le_cinema_d_un_autre(): void
    {
        $client = static::createClient();
        [, $cinema, $film] = $this->decor();
        $client->loginUser($this->creer_utilisateur('gerant', 'autre@exemple.fr'));

        $client->jsonRequest('POST', '/api/seances/serie', $this->donnees_serie($cinema, $film));

        $this->assertResponseStatusCodeSame(403);
    }

    public function test_un_spectateur_ne_programme_pas_de_serie(): void
    {
        $client = static::createClient();
        [, $cinema, $film] = $this->decor();
        $client->loginUser($this->creer_utilisateur('spectateur', 'spectateur@exemple.fr'));

        $client->jsonRequest('POST', '/api/seances/serie', $this->donnees_serie($cinema, $film));

        $this->assertResponseStatusCodeSame(403);
    }

    // ---- Le chevauchement dans une salle ----

    public function test_on_ne_peut_pas_programmer_une_seance_qui_chevauche_une_autre(): void
    {
        $client = static::createClient();
        [$gerant, $cinema, $film] = $this->decor();
        $this->creer_seance_en_base($cinema, $film, $this->lundi()->setTime(20, 0));
        $client->loginUser($gerant);

        $client->jsonRequest('POST', '/api/seances', $this->donnees_seance($cinema, $film, $this->lundi()->format('Y-m-d') . 'T21:00'));

        $this->assertResponseStatusCodeSame(422);
        $this->assertArrayHasKey('date_heure', $this->lire_reponse($client)['errors']);
    }

    public function test_une_autre_salle_ou_une_seance_enchainee_est_acceptee(): void
    {
        $client = static::createClient();
        [$gerant, $cinema, $film] = $this->decor();
        $this->creer_seance_en_base($cinema, $film, $this->lundi()->setTime(20, 0));   // occupe la salle jusqu'à 21h55
        $client->loginUser($gerant);
        $jour = $this->lundi()->format('Y-m-d');

        // Une autre salle, au même moment
        $client->jsonRequest('POST', '/api/seances', $this->donnees_seance($cinema, $film, $jour . 'T20:00', 'Salle 2'));
        $this->assertResponseStatusCodeSame(201);

        // Même salle, mais pile quand la précédente est finie (fin + marge)
        $client->jsonRequest('POST', '/api/seances', $this->donnees_seance($cinema, $film, $jour . 'T21:55'));
        $this->assertResponseStatusCodeSame(201);
    }

    public function test_une_seance_modifiee_sans_changer_son_horaire_n_est_pas_en_conflit_avec_elle_meme(): void
    {
        $client = static::createClient();
        [$gerant, $cinema, $film] = $this->decor();
        $seance = $this->creer_seance_en_base($cinema, $film, $this->lundi()->setTime(20, 0));
        $client->loginUser($gerant);

        $donnees = $this->donnees_seance($cinema, $film, $this->lundi()->format('Y-m-d') . 'T20:00');
        $donnees['nombre_places'] = 80;
        $client->jsonRequest('PUT', '/api/seances/' . $seance->id, $donnees);

        $this->assertResponseIsSuccessful();
        $this->assertSame(80, $this->lire_reponse($client)['nombre_places']);
    }

    public function test_on_ne_peut_pas_deplacer_une_seance_sur_un_creneau_pris(): void
    {
        $client = static::createClient();
        [$gerant, $cinema, $film] = $this->decor();
        $this->creer_seance_en_base($cinema, $film, $this->lundi()->setTime(20, 0));
        $autre = $this->creer_seance_en_base($cinema, $film, $this->lundi()->setTime(23, 0));
        $client->loginUser($gerant);

        $client->jsonRequest('PUT', '/api/seances/' . $autre->id, $this->donnees_seance($cinema, $film, $this->lundi()->format('Y-m-d') . 'T21:00'));

        $this->assertResponseStatusCodeSame(422);
        $this->assertArrayHasKey('date_heure', $this->lire_reponse($client)['errors']);
    }
}