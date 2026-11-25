<?php

namespace App\Tests\Controller;

use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

class AuthentificationTest extends WebTestCase
{
    // Les données d'une inscription valide ; on peut en remplacer certaines.
    private function inscrire(KernelBrowser $client, array $changements = []): void
    {
        $client->jsonRequest('POST', '/api/inscription', array_merge([
            'nom' => 'Léa Martin',
            'email' => 'lea@exemple.fr',
            'mot_de_passe' => 'motdepasse1',
            'mot_de_passe_confirmation' => 'motdepasse1',
            'role' => 'spectateur',
        ], $changements));
    }

    public function test_on_peut_creer_un_compte_et_on_est_connecte(): void
    {
        $client = static::createClient();
        $this->inscrire($client);

        $this->assertResponseStatusCodeSame(201);
        $reponse = json_decode($client->getResponse()->getContent(), true);
        $this->assertSame('lea@exemple.fr', $reponse['email']);
        // Le mot de passe (même haché) ne doit jamais sortir dans la réponse
        $this->assertArrayNotHasKey('mot_de_passe', $reponse);
        $this->assertArrayNotHasKey('password', $reponse);

        // Le cookie de session reçu permet d'accéder à la route réservée
        $client->request('GET', '/api/utilisateur');
        $this->assertResponseIsSuccessful();
    }

    public function test_un_gerant_peut_creer_un_compte(): void
    {
        $client = static::createClient();
        $this->inscrire($client, ['role' => 'gerant']);

        $this->assertResponseStatusCodeSame(201);
        $reponse = json_decode($client->getResponse()->getContent(), true);
        $this->assertSame('gerant', $reponse['role']);
    }

    public function test_un_role_inconnu_est_refuse(): void
    {
        $client = static::createClient();
        $this->inscrire($client, ['role' => 'administrateur']);

        $this->assertResponseStatusCodeSame(422);
    }

    public function test_un_mot_de_passe_trop_court_est_refuse(): void
    {
        $client = static::createClient();
        $this->inscrire($client, ['mot_de_passe' => 'court', 'mot_de_passe_confirmation' => 'court']);

        $this->assertResponseStatusCodeSame(422);
        $reponse = json_decode($client->getResponse()->getContent(), true);
        $this->assertArrayHasKey('mot_de_passe', $reponse['errors']);
    }

    public function test_deux_comptes_ne_peuvent_pas_avoir_le_meme_email(): void
    {
        $client = static::createClient();
        $this->inscrire($client);
        $this->inscrire($client);

        $this->assertResponseStatusCodeSame(422);
        $reponse = json_decode($client->getResponse()->getContent(), true);
        $this->assertArrayHasKey('email', $reponse['errors']);
    }

    public function test_on_peut_se_connecter_avec_le_bon_mot_de_passe(): void
    {
        $client = static::createClient();
        $this->inscrire($client);
        $client->request('POST', '/api/deconnexion');

        $client->jsonRequest('POST', '/api/connexion', ['email' => 'lea@exemple.fr', 'mot_de_passe' => 'motdepasse1']);

        $this->assertResponseIsSuccessful();
    }

    public function test_un_mauvais_mot_de_passe_est_refuse(): void
    {
        $client = static::createClient();
        $this->inscrire($client);
        $client->request('POST', '/api/deconnexion');

        $client->jsonRequest('POST', '/api/connexion', ['email' => 'lea@exemple.fr', 'mot_de_passe' => 'mauvais']);

        $this->assertResponseStatusCodeSame(401);
    }

    public function test_la_route_utilisateur_est_refusee_sans_connexion(): void
    {
        $client = static::createClient();

        $client->request('GET', '/api/utilisateur');

        $this->assertResponseStatusCodeSame(401);
    }

    public function test_apres_deconnexion_on_n_est_plus_connecte(): void
    {
        $client = static::createClient();
        $this->inscrire($client);

        $client->request('POST', '/api/deconnexion');
        $client->request('GET', '/api/utilisateur');

        $this->assertResponseStatusCodeSame(401);
    }
}