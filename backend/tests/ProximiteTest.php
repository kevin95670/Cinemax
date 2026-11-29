<?php

namespace App\Tests;

use App\Entity\Cinema;
use App\Entity\Utilisateur;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

class ProximiteTest extends WebTestCase
{
    // Quatre cinémas aux distances connues depuis le centre de Paris (48.8566, 2.3522) :
    // Paris centre ≈ 0 km, Versailles ≈ 17,9 km, Meaux ≈ 40,2 km, Lyon ≈ 391 km.
    private function installer_les_cinemas(): void
    {
        $gestionnaire = static::getContainer()->get('doctrine')->getManager();

        $gerant = new Utilisateur();
        $gerant->nom = 'Gérant';
        $gerant->email = 'gerant@exemple.fr';
        $gerant->role = 'gerant';
        $gerant->mot_de_passe = 'inutile-dans-ces-tests';
        $gestionnaire->persist($gerant);

        $cinemas = [
            ['Lyon', 45.7640, 4.8357],
            ['Meaux', 48.9600, 2.8788],
            ['Versailles', 48.8049, 2.1204],
            ['Paris centre', 48.8566, 2.3522],
        ];

        foreach ($cinemas as [$nom, $latitude, $longitude]) {
            $cinema = new Cinema();
            $cinema->nom = $nom;
            $cinema->adresse = '1 rue du Test';
            $cinema->ville = $nom;
            $cinema->latitude = $latitude;
            $cinema->longitude = $longitude;
            $cinema->gerant = $gerant;
            $gestionnaire->persist($cinema);
        }

        $gestionnaire->flush();
    }

    private function chercher($client, array $parametres): array
    {
        $client->request('GET', '/api/cinemas-proches', $parametres);

        return json_decode($client->getResponse()->getContent(), true);
    }

    public function test_les_cinemas_sont_tries_du_plus_proche_au_plus_loin_avec_leur_distance(): void
    {
        $client = static::createClient();
        $this->installer_les_cinemas();

        $cinemas = $this->chercher($client, ['latitude' => 48.8566, 'longitude' => 2.3522, 'rayon' => 25]);

        $this->assertResponseIsSuccessful();
        $this->assertSame(['Paris centre', 'Versailles'], array_column($cinemas, 'nom'));
        $this->assertEqualsWithDelta(0.0, $cinemas[0]['distance_km'], 0.1);
        $this->assertEqualsWithDelta(17.9, $cinemas[1]['distance_km'], 0.1);
    }

    public function test_un_petit_rayon_ne_garde_que_les_cinemas_tout_proches(): void
    {
        $client = static::createClient();
        $this->installer_les_cinemas();

        $cinemas = $this->chercher($client, ['latitude' => 48.8566, 'longitude' => 2.3522, 'rayon' => 10]);

        $this->assertSame(['Paris centre'], array_column($cinemas, 'nom'));
    }

    public function test_un_grand_rayon_inclut_les_cinemas_plus_loin_mais_pas_ceux_hors_rayon(): void
    {
        $client = static::createClient();
        $this->installer_les_cinemas();

        $cinemas = $this->chercher($client, ['latitude' => 48.8566, 'longitude' => 2.3522, 'rayon' => 100]);

        // Lyon est à 391 km : jamais dans un rayon de 100 km
        $this->assertSame(['Paris centre', 'Versailles', 'Meaux'], array_column($cinemas, 'nom'));
    }

    public function test_sans_rayon_on_prend_25_km(): void
    {
        $client = static::createClient();
        $this->installer_les_cinemas();

        $cinemas = $this->chercher($client, ['latitude' => 48.8566, 'longitude' => 2.3522]);

        // Meaux (40 km) est exclu
        $this->assertSame(['Paris centre', 'Versailles'], array_column($cinemas, 'nom'));
    }

    public function test_un_cinema_sans_coordonnees_est_ignore(): void
    {
        $client = static::createClient();
        $this->installer_les_cinemas();
        $gestionnaire = static::getContainer()->get('doctrine')->getManager();

        $sans_position = new Cinema();
        $sans_position->nom = 'Sans position';
        $sans_position->adresse = 'Quelque part';
        $sans_position->ville = 'Paris';
        $sans_position->gerant = $gestionnaire->getRepository(Utilisateur::class)->findOneBy([]);
        $gestionnaire->persist($sans_position);
        $gestionnaire->flush();

        $cinemas = $this->chercher($client, ['latitude' => 48.8566, 'longitude' => 2.3522, 'rayon' => 100]);

        $this->assertNotContains('Sans position', array_column($cinemas, 'nom'));
    }

    public function test_la_position_est_obligatoire(): void
    {
        $client = static::createClient();

        $reponse = $this->chercher($client, []);

        $this->assertResponseStatusCodeSame(422);
        $this->assertArrayHasKey('latitude', $reponse['errors']);
        $this->assertArrayHasKey('longitude', $reponse['errors']);
    }

    public function test_un_rayon_non_prevu_est_refuse(): void
    {
        $client = static::createClient();

        $reponse = $this->chercher($client, ['latitude' => 48.8566, 'longitude' => 2.3522, 'rayon' => 30]);

        $this->assertResponseStatusCodeSame(422);
        $this->assertArrayHasKey('rayon', $reponse['errors']);
    }
}