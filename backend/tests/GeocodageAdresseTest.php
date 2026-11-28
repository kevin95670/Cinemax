<?php

namespace App\Tests;

use App\Service\GeocodageAdresse;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Response\MockResponse;

class GeocodageAdresseTest extends TestCase
{
    // On donne au service un FAUX client HTTP qui répond ce qu'on veut (comme Http::fake dans Collectif)
    private function service_avec_reponse(MockResponse $reponse): GeocodageAdresse
    {
        return new GeocodageAdresse(new MockHttpClient($reponse));
    }

    private function reponse_api(float $score): MockResponse
    {
        return new MockResponse(json_encode(['features' => [[
            'geometry' => ['coordinates' => [2.3522, 48.8566]],   // GeoJSON : [longitude, latitude]
            'properties' => ['score' => $score],
        ]]]));
    }

    public function test_une_adresse_trouvee_donne_ses_coordonnees(): void
    {
        $service = $this->service_avec_reponse($this->reponse_api(0.9));

        $this->assertSame(
            ['latitude' => 48.8566, 'longitude' => 2.3522],
            $service->trouver_coordonnees('10 rue de Rivoli', 'Paris'),
        );
    }

    public function test_un_resultat_peu_fiable_est_ignore(): void
    {
        $service = $this->service_avec_reponse($this->reponse_api(0.2));

        $this->assertNull($service->trouver_coordonnees('zzzz', 'qqqq'));
    }

    public function test_aucun_resultat_donne_null(): void
    {
        $service = $this->service_avec_reponse(new MockResponse(json_encode(['features' => []])));

        $this->assertNull($service->trouver_coordonnees('zzzz', 'qqqq'));
    }

    public function test_une_panne_reseau_ne_provoque_pas_d_erreur(): void
    {
        $service = $this->service_avec_reponse(new MockResponse('', ['error' => 'Réseau coupé']));

        $this->assertNull($service->trouver_coordonnees('10 rue de Rivoli', 'Paris'));
    }

    public function test_une_erreur_du_serveur_ne_provoque_pas_d_erreur(): void
    {
        $service = $this->service_avec_reponse(new MockResponse('', ['http_code' => 500]));

        $this->assertNull($service->trouver_coordonnees('10 rue de Rivoli', 'Paris'));
    }
}