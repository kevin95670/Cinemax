<?php

namespace App\Tests;

use App\Entity\Film;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

class CatalogueTest extends WebTestCase
{
    private function gestionnaire()
    {
        return static::getContainer()->get('doctrine')->getManager();
    }

    private function creer_film(string $titre, string $genre = 'drame'): void
    {
        $film = new Film();
        $film->titre = $titre;
        $film->genre = $genre;
        $film->duree_minutes = 100;
        $film->date_sortie = new \DateTimeImmutable('2026-01-01');
        $this->gestionnaire()->persist($film);
        $this->gestionnaire()->flush();
    }

    private function creer_quinze_films(): void
    {
        for ($i = 1; $i <= 15; $i++) {
            $this->creer_film(sprintf('Film %02d', $i));
        }
    }

    private function lire($client): array
    {
        return json_decode($client->getResponse()->getContent(), true);
    }

    public function test_la_premiere_page_donne_12_films_et_les_totaux(): void
    {
        $client = static::createClient();
        $this->creer_quinze_films();

        $client->request('GET', '/api/films/catalogue');

        $this->assertResponseIsSuccessful();
        $reponse = $this->lire($client);
        $this->assertCount(12, $reponse['films']);
        $this->assertSame(1, $reponse['page']);
        $this->assertSame(12, $reponse['par_page']);
        $this->assertSame(15, $reponse['total']);
        $this->assertSame(2, $reponse['nombre_pages']);
    }

    public function test_la_deuxieme_page_donne_le_reste(): void
    {
        $client = static::createClient();
        $this->creer_quinze_films();

        $client->request('GET', '/api/films/catalogue?page=2');

        $reponse = $this->lire($client);
        $this->assertCount(3, $reponse['films']);
        $this->assertSame(2, $reponse['page']);
        $this->assertSame('Film 13', $reponse['films'][0]['titre']);
    }

    public function test_une_page_trop_grande_donne_une_liste_vide(): void
    {
        $client = static::createClient();
        $this->creer_quinze_films();

        $client->request('GET', '/api/films/catalogue?page=9');

        $this->assertResponseIsSuccessful();
        $reponse = $this->lire($client);
        $this->assertSame([], $reponse['films']);
        $this->assertSame(15, $reponse['total']);
        $this->assertSame(2, $reponse['nombre_pages']);
    }

    public function test_les_films_sont_tries_par_titre(): void
    {
        $client = static::createClient();
        $this->creer_film('Charlie');
        $this->creer_film('Alpha');
        $this->creer_film('Bravo');

        $client->request('GET', '/api/films/catalogue');

        $titres = array_column($this->lire($client)['films'], 'titre');
        $this->assertSame(['Alpha', 'Bravo', 'Charlie'], $titres);
    }

    public function test_on_filtre_par_genre(): void
    {
        $client = static::createClient();
        $this->creer_film('Un drame', 'drame');
        $this->creer_film('Un autre drame', 'drame');
        $this->creer_film('Une comédie', 'comedie');

        $client->request('GET', '/api/films/catalogue?genre=drame');

        $reponse = $this->lire($client);
        $this->assertSame(2, $reponse['total']);
        $this->assertCount(2, $reponse['films']);
    }

    public function test_on_recherche_par_titre(): void
    {
        $client = static::createClient();
        $this->creer_film("Nuit d'Ambre");
        $this->creer_film('Le Dernier Phare');

        $client->request('GET', '/api/films/catalogue?recherche=amb');

        $reponse = $this->lire($client);
        $this->assertSame(1, $reponse['total']);
        $this->assertSame("Nuit d'Ambre", $reponse['films'][0]['titre']);
    }

    public function test_une_page_invalide_devient_la_page_1(): void
    {
        $client = static::createClient();
        $this->creer_film('Film A');

        foreach (['0', '-3', 'abc'] as $page) {
            $client->request('GET', '/api/films/catalogue?page=' . $page);

            $this->assertResponseIsSuccessful();
            $this->assertSame(1, $this->lire($client)['page']);
        }
    }

    public function test_un_catalogue_vide_a_une_seule_page(): void
    {
        $client = static::createClient();

        $client->request('GET', '/api/films/catalogue');

        $reponse = $this->lire($client);
        $this->assertSame([], $reponse['films']);
        $this->assertSame(0, $reponse['total']);
        $this->assertSame(1, $reponse['nombre_pages']);
    }
}