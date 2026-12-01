<?php

namespace App\Tests;

use App\Entity\Utilisateur;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

class ProfilTest extends WebTestCase
{
    private function gestionnaire()
    {
        return static::getContainer()->get('doctrine')->getManager();
    }

    private function creer_utilisateur(string $email = 'personne@exemple.fr', string $mot_de_passe = 'ancienmotdepasse'): Utilisateur
    {
        $utilisateur = new Utilisateur();
        $utilisateur->nom = 'Personne';
        $utilisateur->email = $email;
        $utilisateur->role = Utilisateur::ROLE_SPECTATEUR;
        $utilisateur->mot_de_passe = static::getContainer()->get(UserPasswordHasherInterface::class)
            ->hashPassword($utilisateur, $mot_de_passe);
        $this->gestionnaire()->persist($utilisateur);
        $this->gestionnaire()->flush();

        return $utilisateur;
    }

    private function envoyer(KernelBrowser $client, string $chemin, array $donnees): void
    {
        $client->request('PUT', $chemin, [], [], ['CONTENT_TYPE' => 'application/json'], json_encode($donnees));
    }

    private function mot_de_passe_valide(int $id, string $mot_de_passe): bool
    {
        $this->gestionnaire()->clear();
        $utilisateur = $this->gestionnaire()->find(Utilisateur::class, $id);

        return static::getContainer()->get(UserPasswordHasherInterface::class)->isPasswordValid($utilisateur, $mot_de_passe);
    }

    public function test_on_modifie_son_nom(): void
    {
        $client = static::createClient();
        $utilisateur = $this->creer_utilisateur();
        $client->loginUser($utilisateur);

        $this->envoyer($client, '/api/utilisateur', ['nom' => '  Camille Durand  ']);

        $this->assertResponseIsSuccessful();
        $reponse = json_decode($client->getResponse()->getContent(), true);
        $this->assertSame('Camille Durand', $reponse['nom']);
        $this->assertArrayNotHasKey('mot_de_passe', $reponse);
    }

    public function test_un_nom_vide_est_refuse(): void
    {
        $client = static::createClient();
        $client->loginUser($this->creer_utilisateur());

        $this->envoyer($client, '/api/utilisateur', ['nom' => '']);

        $this->assertResponseStatusCodeSame(422);
    }

    public function test_il_faut_etre_connecte_pour_modifier_son_profil(): void
    {
        $client = static::createClient();

        $this->envoyer($client, '/api/utilisateur', ['nom' => 'Pirate']);

        $this->assertResponseStatusCodeSame(401);
    }

    public function test_on_change_son_mot_de_passe(): void
    {
        $client = static::createClient();
        $utilisateur = $this->creer_utilisateur();
        $id = $utilisateur->id;
        $client->loginUser($utilisateur);

        $this->envoyer($client, '/api/utilisateur/mot-de-passe', [
            'mot_de_passe_actuel' => 'ancienmotdepasse',
            'nouveau_mot_de_passe' => 'nouveaumotdepasse',
            'nouveau_mot_de_passe_confirmation' => 'nouveaumotdepasse',
        ]);

        $this->assertResponseIsSuccessful();
        $this->assertTrue($this->mot_de_passe_valide($id, 'nouveaumotdepasse'));
        $this->assertFalse($this->mot_de_passe_valide($id, 'ancienmotdepasse'));
    }

    public function test_un_mauvais_mot_de_passe_actuel_est_refuse(): void
    {
        $client = static::createClient();
        $utilisateur = $this->creer_utilisateur();
        $id = $utilisateur->id;
        $client->loginUser($utilisateur);

        $this->envoyer($client, '/api/utilisateur/mot-de-passe', [
            'mot_de_passe_actuel' => 'pas-le-bon',
            'nouveau_mot_de_passe' => 'nouveaumotdepasse',
            'nouveau_mot_de_passe_confirmation' => 'nouveaumotdepasse',
        ]);

        $this->assertResponseStatusCodeSame(422);
        $reponse = json_decode($client->getResponse()->getContent(), true);
        $this->assertArrayHasKey('mot_de_passe_actuel', $reponse['errors']);
        $this->assertTrue($this->mot_de_passe_valide($id, 'ancienmotdepasse'));
    }

    public function test_un_nouveau_mot_de_passe_trop_court_est_refuse(): void
    {
        $client = static::createClient();
        $client->loginUser($this->creer_utilisateur());

        $this->envoyer($client, '/api/utilisateur/mot-de-passe', [
            'mot_de_passe_actuel' => 'ancienmotdepasse',
            'nouveau_mot_de_passe' => 'court',
            'nouveau_mot_de_passe_confirmation' => 'court',
        ]);

        $this->assertResponseStatusCodeSame(422);
    }

    public function test_la_confirmation_doit_etre_identique(): void
    {
        $client = static::createClient();
        $client->loginUser($this->creer_utilisateur());

        $this->envoyer($client, '/api/utilisateur/mot-de-passe', [
            'mot_de_passe_actuel' => 'ancienmotdepasse',
            'nouveau_mot_de_passe' => 'nouveaumotdepasse',
            'nouveau_mot_de_passe_confirmation' => 'autrechose123',
        ]);

        $this->assertResponseStatusCodeSame(422);
    }

    public function test_il_faut_etre_connecte_pour_changer_son_mot_de_passe(): void
    {
        $client = static::createClient();

        $this->envoyer($client, '/api/utilisateur/mot-de-passe', [
            'mot_de_passe_actuel' => 'x',
            'nouveau_mot_de_passe' => 'nouveaumotdepasse',
            'nouveau_mot_de_passe_confirmation' => 'nouveaumotdepasse',
        ]);

        $this->assertResponseStatusCodeSame(401);
    }

    public function test_changer_le_mot_de_passe_ne_touche_pas_les_autres_comptes(): void
    {
        $client = static::createClient();
        $utilisateur = $this->creer_utilisateur('moi@exemple.fr');
        $autre_id = $this->creer_utilisateur('autre@exemple.fr')->id;
        $client->loginUser($utilisateur);

        $this->envoyer($client, '/api/utilisateur/mot-de-passe', [
            'mot_de_passe_actuel' => 'ancienmotdepasse',
            'nouveau_mot_de_passe' => 'nouveaumotdepasse',
            'nouveau_mot_de_passe_confirmation' => 'nouveaumotdepasse',
        ]);

        $this->assertTrue($this->mot_de_passe_valide($autre_id, 'ancienmotdepasse'));
    }
}