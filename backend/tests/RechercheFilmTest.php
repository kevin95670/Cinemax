<?php

namespace App\Tests;

use App\Entity\Film;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

class RechercheFilmTest extends WebTestCase
{
    private function installer_les_films(): void
    {
        $gestionnaire = static::getContainer()->get('doctrine')->getManager();

        foreach ([["Nuit d'Ambre", 'thriller'], ['Le Dernier Phare', 'drame'], ['Les Marées Noires', 'drame']] as [$titre, $genre]) {
            $film = new Film();
            $film->titre = $titre;
            $film->genre = $genre;
            $film->duree_minutes = 100;
            $film->date_sortie = new \DateTimeImmutable('2026-01-01');
            $gestionnaire->persist($film);
        }

        $gestionnaire->flush();
    }

    private function titres($client, array $parametres): array
    {
        $client->request('GET', '/api/films', $parametres);
        $this->assertResponseIsSuccessful();

        return array_column(json_decode($client->getResponse()->getContent(), true), 'titre');
    }

    public function test_on_trouve_un_film_avec_un_morceau_de_son_titre_sans_tenir_compte_des_majuscules(): void
    {
        $client = static::createClient();
        $this->installer_les_films();

        $this->assertSame(['Le Dernier Phare'], $this->titres($client, ['recherche' => 'phARE']));
    }

    public function test_la_recherche_se_combine_avec_le_genre(): void
    {
        $client = static::createClient();
        $this->installer_les_films();

        $this->assertSame(['Le Dernier Phare', 'Les Marées Noires'], $this->titres($client, ['genre' => 'drame', 'recherche' => 'le']));
        $this->assertSame([], $this->titres($client, ['genre' => 'thriller', 'recherche' => 'phare']));
    }

    public function test_une_recherche_vide_renvoie_tous_les_films(): void
    {
        $client = static::createClient();
        $this->installer_les_films();

        $this->assertCount(3, $this->titres($client, ['recherche' => '']));
    }

    public function test_le_caractere_pourcent_n_est_pas_un_joker(): void
    {
        $client = static::createClient();
        $this->installer_les_films();

        // Sans protection, "%" voudrait dire "n'importe quoi" et renverrait tous les films
        $this->assertSame([], $this->titres($client, ['recherche' => '%']));
    }
}