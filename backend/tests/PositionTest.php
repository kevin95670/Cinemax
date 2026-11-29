<?php

namespace App\Tests;

use App\Entity\Utilisateur;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

class PositionTest extends WebTestCase
{
    private function creer_utilisateur(string $role): Utilisateur
    {
        $gestionnaire = static::getContainer()->get('doctrine')->getManager();

        $utilisateur = new Utilisateur();
        $utilisateur->nom = 'Léa Fontaine';
        $utilisateur->email = $role . '@exemple.fr';
        $utilisateur->role = $role;
        $utilisateur->mot_de_passe = 'inutile-dans-ces-tests';
        $gestionnaire->persist($utilisateur);
        $gestionnaire->flush();

        return $utilisateur;
    }

    public function test_une_personne_connectee_enregistre_sa_position(): void
    {
        $client = static::createClient();
        $client->loginUser($this->creer_utilisateur('spectateur'));

        $client->jsonRequest('PUT', '/api/utilisateur/position', ['latitude' => 48.8566, 'longitude' => 2.3522, 'ville' => 'Paris']);

        $this->assertResponseIsSuccessful();

        // La position est bien enregistrée : on la relit par la route qui donne l'utilisateur connecté
        $client->request('GET', '/api/utilisateur');
        $utilisateur = json_decode($client->getResponse()->getContent(), true);
        $this->assertEqualsWithDelta(48.8566, $utilisateur['latitude'], 0.0001);
        $this->assertEqualsWithDelta(2.3522, $utilisateur['longitude'], 0.0001);
        $this->assertSame('Paris', $utilisateur['ville']);
    }

    public function test_il_faut_etre_connecte_pour_enregistrer_sa_position(): void
    {
        $client = static::createClient();

        $client->jsonRequest('PUT', '/api/utilisateur/position', ['latitude' => 48.8566, 'longitude' => 2.3522]);

        $this->assertResponseStatusCodeSame(401);
    }

    public function test_une_latitude_impossible_est_refusee(): void
    {
        $client = static::createClient();
        $client->loginUser($this->creer_utilisateur('spectateur'));

        $client->jsonRequest('PUT', '/api/utilisateur/position', ['latitude' => 120, 'longitude' => 2.3522]);

        $this->assertResponseStatusCodeSame(422);
        $this->assertArrayHasKey('latitude', json_decode($client->getResponse()->getContent(), true)['errors']);
    }

    public function test_la_position_est_obligatoire(): void
    {
        $client = static::createClient();
        $client->loginUser($this->creer_utilisateur('spectateur'));

        $client->jsonRequest('PUT', '/api/utilisateur/position', []);

        $this->assertResponseStatusCodeSame(422);
    }
}