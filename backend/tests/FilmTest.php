<?php

namespace App\Tests\Controller;

use App\Entity\Film;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

// WebTestCase lance de vraies requêtes sur l'application, sans navigateur
// (comme les tests "Feature" de Collectif). La base est remise à zéro après chaque test.
class FilmTest extends WebTestCase
{
    private function creer_film(string $titre, string $genre): void
    {
        $gestionnaire = static::getContainer()->get('doctrine')->getManager();

        $film = new Film();
        $film->titre = $titre;
        $film->genre = $genre;
        $film->duree_minutes = 100;
        $film->date_sortie = new \DateTimeImmutable('2026-01-01');

        $gestionnaire->persist($film);
        $gestionnaire->flush();
    }

    public function test_on_peut_lister_les_films(): void
    {
        $client = static::createClient();
        $this->creer_film('Premier film', 'drame');
        $this->creer_film('Second film', 'thriller');

        $client->request('GET', '/api/films');

        $this->assertResponseIsSuccessful();
        $films = json_decode($client->getResponse()->getContent(), true);
        $this->assertCount(2, $films);
        $this->assertSame('Premier film', $films[0]['titre']);
    }

    public function test_on_peut_filtrer_les_films_par_genre(): void
    {
        $client = static::createClient();
        $this->creer_film('Un drame', 'drame');
        $this->creer_film('Un thriller', 'thriller');

        $client->request('GET', '/api/films?genre=thriller');

        $films = json_decode($client->getResponse()->getContent(), true);
        $this->assertCount(1, $films);
        $this->assertSame('Un thriller', $films[0]['titre']);
    }
}