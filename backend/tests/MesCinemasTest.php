<?php

namespace App\Tests;

use App\Entity\Cinema;
use App\Entity\Utilisateur;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

class MesCinemasTest extends WebTestCase
{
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

    private function creer_cinema(Utilisateur $gerant, string $nom): void
    {
        $gestionnaire = static::getContainer()->get('doctrine')->getManager();

        $cinema = new Cinema();
        $cinema->nom = $nom;
        $cinema->adresse = '1 rue du Test';
        $cinema->ville = 'Paris';
        $cinema->gerant = $gerant;
        $gestionnaire->persist($cinema);
        $gestionnaire->flush();
    }

    public function test_un_gerant_voit_tous_ses_cinemas_et_seulement_les_siens(): void
    {
        $client = static::createClient();
        $gerant = $this->creer_utilisateur('gerant', 'gerant@exemple.fr');
        $autre = $this->creer_utilisateur('gerant', 'autre@exemple.fr');
        $this->creer_cinema($gerant, 'Zèbre');
        $this->creer_cinema($gerant, 'Alpha');
        $this->creer_cinema($autre, 'Pas à moi');

        $client->loginUser($gerant);
        $client->request('GET', '/api/mes-cinemas');

        $this->assertResponseIsSuccessful();
        $cinemas = json_decode($client->getResponse()->getContent(), true);
        // Triés par nom, sans le cinéma de l'autre gérant
        $this->assertSame(['Alpha', 'Zèbre'], array_column($cinemas, 'nom'));
    }

    public function test_un_gerant_sans_cinema_recoit_une_liste_vide(): void
    {
        $client = static::createClient();
        $client->loginUser($this->creer_utilisateur('gerant', 'gerant@exemple.fr'));

        $client->request('GET', '/api/mes-cinemas');

        $this->assertResponseIsSuccessful();
        $this->assertSame([], json_decode($client->getResponse()->getContent(), true));
    }

    public function test_un_spectateur_ne_peut_pas_lister_des_cinemas_de_gerant(): void
    {
        $client = static::createClient();
        $client->loginUser($this->creer_utilisateur('spectateur', 'spectateur@exemple.fr'));

        $client->request('GET', '/api/mes-cinemas');

        $this->assertResponseStatusCodeSame(403);
    }

    public function test_il_faut_etre_connecte(): void
    {
        $client = static::createClient();

        $client->request('GET', '/api/mes-cinemas');

        $this->assertResponseStatusCodeSame(401);
    }
}