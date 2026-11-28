<?php

namespace App\Tests;

use App\Entity\Cinema;
use App\Entity\Utilisateur;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

class CinemaTest extends WebTestCase
{
    private const DONNEES_CINEMA = [
        'nom' => 'Ciné Test',
        'adresse' => '12 rue de la Roquette',
        'ville' => 'Paris',
        'nombre_salles' => 6,
        'tarif_plein_centimes' => 1150,
        'tarif_reduit_centimes' => 850,
        'services' => ['acces-pmr', 'parking'],
    ];

    private function creer_utilisateur(string $role, string $email): Utilisateur
    {
        $gestionnaire = static::getContainer()->get('doctrine')->getManager();

        $utilisateur = new Utilisateur();
        $utilisateur->nom = 'Personne ' . $role;
        $utilisateur->email = $email;
        $utilisateur->role = $role;
        $utilisateur->mot_de_passe = 'inutile-dans-ces-tests';

        $gestionnaire->persist($utilisateur);
        $gestionnaire->flush();

        return $utilisateur;
    }

    private function creer_cinema(Utilisateur $gerant, string $nom = 'Ciné Existant'): Cinema
    {
        $gestionnaire = static::getContainer()->get('doctrine')->getManager();

        $cinema = new Cinema();
        $cinema->nom = $nom;
        $cinema->adresse = '1 rue du Test';
        $cinema->ville = 'Paris';
        $cinema->gerant = $gerant;

        $gestionnaire->persist($cinema);
        $gestionnaire->flush();

        return $cinema;
    }

    public function test_un_gerant_peut_creer_son_cinema(): void
    {
        $client = static::createClient();
        $gerant = $this->creer_utilisateur('gerant', 'gerant@exemple.fr');

        // loginUser : se connecte directement, sans passer par le formulaire de connexion
        $client->loginUser($gerant);
        $client->jsonRequest('POST', '/api/cinemas', self::DONNEES_CINEMA);

        $this->assertResponseStatusCodeSame(201);
        $reponse = json_decode($client->getResponse()->getContent(), true);
        $this->assertSame('Ciné Test', $reponse['nom']);
        $this->assertSame(1150, $reponse['tarif_plein_centimes']);
        // Les coordonnées viennent de la vraie API adresse (null si pas d'Internet : ce n'est pas une erreur)
        $this->assertArrayHasKey('latitude', $reponse);
    }

    public function test_un_spectateur_ne_peut_pas_creer_de_cinema(): void
    {
        $client = static::createClient();
        $client->loginUser($this->creer_utilisateur('spectateur', 'spectateur@exemple.fr'));

        $client->jsonRequest('POST', '/api/cinemas', self::DONNEES_CINEMA);

        $this->assertResponseStatusCodeSame(403);
    }

    public function test_on_ne_peut_pas_creer_de_cinema_sans_etre_connecte(): void
    {
        $client = static::createClient();

        $client->jsonRequest('POST', '/api/cinemas', self::DONNEES_CINEMA);

        $this->assertResponseStatusCodeSame(401);
    }

    public function test_un_cinema_sans_nom_est_refuse(): void
    {
        $client = static::createClient();
        $client->loginUser($this->creer_utilisateur('gerant', 'gerant@exemple.fr'));

        $client->jsonRequest('POST', '/api/cinemas', array_merge(self::DONNEES_CINEMA, ['nom' => '']));

        $this->assertResponseStatusCodeSame(422);
        $reponse = json_decode($client->getResponse()->getContent(), true);
        $this->assertArrayHasKey('nom', $reponse['errors']);
    }

    public function test_un_service_inconnu_est_refuse(): void
    {
        $client = static::createClient();
        $client->loginUser($this->creer_utilisateur('gerant', 'gerant@exemple.fr'));

        $client->jsonRequest('POST', '/api/cinemas', array_merge(self::DONNEES_CINEMA, ['services' => ['piscine']]));

        $this->assertResponseStatusCodeSame(422);
    }

    public function test_un_gerant_peut_modifier_son_cinema(): void
    {
        $client = static::createClient();
        $gerant = $this->creer_utilisateur('gerant', 'gerant@exemple.fr');
        $cinema = $this->creer_cinema($gerant);

        $client->loginUser($gerant);
        $client->jsonRequest('PUT', '/api/cinemas/' . $cinema->id, array_merge(self::DONNEES_CINEMA, ['nom' => 'Nouveau nom']));

        $this->assertResponseIsSuccessful();
        $reponse = json_decode($client->getResponse()->getContent(), true);
        $this->assertSame('Nouveau nom', $reponse['nom']);
    }

    public function test_un_gerant_ne_peut_pas_modifier_le_cinema_d_un_autre(): void
    {
        $client = static::createClient();
        $proprietaire = $this->creer_utilisateur('gerant', 'proprietaire@exemple.fr');
        $intrus = $this->creer_utilisateur('gerant', 'intrus@exemple.fr');
        $cinema = $this->creer_cinema($proprietaire);

        $client->loginUser($intrus);
        $client->jsonRequest('PUT', '/api/cinemas/' . $cinema->id, self::DONNEES_CINEMA);

        $this->assertResponseStatusCodeSame(403);
    }

    public function test_on_peut_lister_et_afficher_les_cinemas_sans_connexion(): void
    {
        $client = static::createClient();
        $cinema = $this->creer_cinema($this->creer_utilisateur('gerant', 'gerant@exemple.fr'));

        $client->request('GET', '/api/cinemas');
        $this->assertResponseIsSuccessful();
        $this->assertCount(1, json_decode($client->getResponse()->getContent(), true));

        $client->request('GET', '/api/cinemas/' . $cinema->id);
        $this->assertResponseIsSuccessful();
    }

    public function test_un_cinema_inexistant_donne_404(): void
    {
        $client = static::createClient();

        $client->request('GET', '/api/cinemas/999999');

        $this->assertResponseStatusCodeSame(404);
    }

    public function test_un_gerant_retrouve_son_cinema(): void
    {
        $client = static::createClient();
        $gerant = $this->creer_utilisateur('gerant', 'gerant@exemple.fr');
        $this->creer_cinema($gerant, 'Mon cinéma à moi');

        $client->loginUser($gerant);
        $client->request('GET', '/api/mon-cinema');

        $this->assertResponseIsSuccessful();
        $reponse = json_decode($client->getResponse()->getContent(), true);
        $this->assertSame('Mon cinéma à moi', $reponse['nom']);
    }

    public function test_un_gerant_sans_cinema_recoit_404(): void
    {
        $client = static::createClient();
        $client->loginUser($this->creer_utilisateur('gerant', 'gerant@exemple.fr'));

        $client->request('GET', '/api/mon-cinema');

        $this->assertResponseStatusCodeSame(404);
    }
}