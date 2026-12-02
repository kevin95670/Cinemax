<?php

namespace App\Tests;

use App\Entity\Film;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

class ProchainementTest extends WebTestCase
{
    private function creer_film(string $titre, string $sortie, string $genre = 'drame'): void
    {
        $film = new Film();
        $film->titre = $titre;
        $film->genre = $genre;
        $film->duree_minutes = 100;
        $film->date_sortie = new \DateTimeImmutable($sortie);
        $gestionnaire = static::getContainer()->get('doctrine')->getManager();
        $gestionnaire->persist($film);
        $gestionnaire->flush();
    }

    private function lire($client): array
    {
        return json_decode($client->getResponse()->getContent(), true);
    }

    public function test_prochainement_ne_garde_que_les_films_pas_encore_sortis(): void
    {
        $client = static::createClient();
        $this->creer_film('Sorti hier', '-1 day');
        $this->creer_film("Sort aujourd'hui", 'today');
        $this->creer_film('Sort demain', '+1 day');
        $this->creer_film('Sort dans un mois', '+30 days');

        $client->request('GET', '/api/films/catalogue?prochainement=1');

        $this->assertResponseIsSuccessful();
        $reponse = $this->lire($client);
        $this->assertSame(2, $reponse['total']);
        $this->assertEqualsCanonicalizing(['Sort demain', 'Sort dans un mois'], array_column($reponse['films'], 'titre'));
    }

    public function test_prochainement_est_trie_par_date_de_sortie(): void
    {
        $client = static::createClient();
        $this->creer_film('Troisième', '+30 days');
        $this->creer_film('Premier', '+5 days');
        $this->creer_film('Deuxième', '+10 days');

        $client->request('GET', '/api/films/catalogue?prochainement=1');

        $this->assertSame(['Premier', 'Deuxième', 'Troisième'], array_column($this->lire($client)['films'], 'titre'));
    }

    public function test_sans_le_parametre_le_catalogue_contient_tous_les_films(): void
    {
        $client = static::createClient();
        $this->creer_film('Sorti', '-10 days');
        $this->creer_film('À venir', '+10 days');

        $client->request('GET', '/api/films/catalogue');

        $this->assertSame(2, $this->lire($client)['total']);
    }

    public function test_prochainement_se_combine_avec_le_genre(): void
    {
        $client = static::createClient();
        $this->creer_film('Drame à venir', '+10 days', 'drame');
        $this->creer_film('Comédie à venir', '+10 days', 'comedie');
        $this->creer_film('Drame déjà sorti', '-10 days', 'drame');

        $client->request('GET', '/api/films/catalogue?prochainement=1&genre=drame');

        $reponse = $this->lire($client);
        $this->assertSame(1, $reponse['total']);
        $this->assertSame('Drame à venir', $reponse['films'][0]['titre']);
    }
}