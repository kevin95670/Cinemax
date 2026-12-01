<?php

namespace App\Tests;

use App\Entity\Favori;
use App\Entity\Film;
use App\Entity\Utilisateur;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

class FavoriTest extends WebTestCase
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

    private function nombre_de_favoris(): int
    {
        $this->gestionnaire()->clear();

        return count($this->gestionnaire()->getRepository(Favori::class)->findAll());
    }

    public function test_on_ajoute_un_film_aux_favoris(): void
    {
        $client = static::createClient();
        $film = $this->creer_film('Film A');
        $client->loginUser($this->creer_utilisateur('spectateur', 'spectateur@exemple.fr'));

        $client->request('PUT', "/api/films/{$film->id}/favori");

        $this->assertResponseIsSuccessful();
        $this->assertTrue(json_decode($client->getResponse()->getContent(), true)['est_favori']);
        $this->assertSame(1, $this->nombre_de_favoris());
    }

    public function test_ajouter_deux_fois_ne_cree_qu_un_favori(): void
    {
        $client = static::createClient();
        $film = $this->creer_film('Film A');
        $client->loginUser($this->creer_utilisateur('spectateur', 'spectateur@exemple.fr'));

        $client->request('PUT', "/api/films/{$film->id}/favori");
        $client->request('PUT', "/api/films/{$film->id}/favori");

        $this->assertResponseIsSuccessful();
        $this->assertSame(1, $this->nombre_de_favoris());
    }

    public function test_on_retire_un_favori(): void
    {
        $client = static::createClient();
        $film = $this->creer_film('Film A');
        $client->loginUser($this->creer_utilisateur('spectateur', 'spectateur@exemple.fr'));
        $client->request('PUT', "/api/films/{$film->id}/favori");

        $client->request('DELETE', "/api/films/{$film->id}/favori");

        $this->assertResponseIsSuccessful();
        $this->assertFalse(json_decode($client->getResponse()->getContent(), true)['est_favori']);
        $this->assertSame(0, $this->nombre_de_favoris());
    }

    public function test_retirer_un_film_qui_n_est_pas_favori_est_sans_effet(): void
    {
        $client = static::createClient();
        $film = $this->creer_film('Film A');
        $client->loginUser($this->creer_utilisateur('spectateur', 'spectateur@exemple.fr'));

        $client->request('DELETE', "/api/films/{$film->id}/favori");

        $this->assertResponseIsSuccessful();
    }

    public function test_la_liste_met_le_dernier_ajoute_en_premier(): void
    {
        $client = static::createClient();
        $premier = $this->creer_film('Premier');
        $second = $this->creer_film('Second');
        $client->loginUser($this->creer_utilisateur('spectateur', 'spectateur@exemple.fr'));
        $client->request('PUT', "/api/films/{$premier->id}/favori");
        $client->request('PUT', "/api/films/{$second->id}/favori");

        $client->request('GET', '/api/mes-favoris');

        $this->assertResponseIsSuccessful();
        $titres = array_column(json_decode($client->getResponse()->getContent(), true), 'titre');
        $this->assertSame(['Second', 'Premier'], $titres);
    }

    public function test_la_liste_ne_montre_que_ses_propres_favoris(): void
    {
        $client = static::createClient();
        $film_a = $this->creer_film('Film A');
        $film_b = $this->creer_film('Film B');
        $moi = $this->creer_utilisateur('spectateur', 'moi@exemple.fr');
        $autre = $this->creer_utilisateur('spectateur', 'autre@exemple.fr');

        $client->loginUser($autre);
        $client->request('PUT', "/api/films/{$film_b->id}/favori");

        $client->loginUser($moi);
        $client->request('PUT', "/api/films/{$film_a->id}/favori");
        $client->request('GET', '/api/mes-favoris');

        $titres = array_column(json_decode($client->getResponse()->getContent(), true), 'titre');
        $this->assertSame(['Film A'], $titres);
    }

    public function test_un_gerant_n_a_pas_de_favoris(): void
    {
        $client = static::createClient();
        $film = $this->creer_film('Film A');
        $client->loginUser($this->creer_utilisateur('gerant', 'gerant@exemple.fr'));

        $client->request('PUT', "/api/films/{$film->id}/favori");
        $this->assertResponseStatusCodeSame(403);

        $client->request('GET', '/api/mes-favoris');
        $this->assertResponseStatusCodeSame(403);
    }

    public function test_il_faut_etre_connecte(): void
    {
        $client = static::createClient();
        $film = $this->creer_film('Film A');

        $client->request('PUT', "/api/films/{$film->id}/favori");
        $this->assertResponseStatusCodeSame(401);

        $client->request('GET', '/api/mes-favoris');
        $this->assertResponseStatusCodeSame(401);
    }

    public function test_un_film_inconnu_donne_404(): void
    {
        $client = static::createClient();
        $client->loginUser($this->creer_utilisateur('spectateur', 'spectateur@exemple.fr'));

        $client->request('PUT', '/api/films/999999/favori');

        $this->assertResponseStatusCodeSame(404);
    }

    public function test_les_favoris_disparaissent_avec_le_compte(): void
    {
        $client = static::createClient();
        $film = $this->creer_film('Film A');
        $film_id = $film->id;
        $spectateur = $this->creer_utilisateur('spectateur', 'spectateur@exemple.fr');
        $spectateur_id = $spectateur->id;
        $client->loginUser($spectateur);
        $client->request('PUT', "/api/films/{$film_id}/favori");
        $this->assertSame(1, $this->nombre_de_favoris());

        $this->gestionnaire()->createQueryBuilder()
            ->delete(Utilisateur::class, 'compte')
            ->where('compte.id = :id')
            ->setParameter('id', $spectateur_id)
            ->getQuery()
            ->execute();

        $this->assertSame(0, $this->nombre_de_favoris());
        $this->assertNotNull($this->gestionnaire()->find(Film::class, $film_id));
    }
}