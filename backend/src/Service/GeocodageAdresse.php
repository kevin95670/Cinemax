<?php

namespace App\Service;

use Symfony\Contracts\HttpClient\HttpClientInterface;

// Transforme une adresse écrite en coordonnées GPS grâce à l'API officielle française.
class GeocodageAdresse
{
    // Symfony fournit tout seul le client HTTP (injection de dépendances).
    // C'est ce qui permet de le remplacer par un faux client dans les tests.
    public function __construct(private HttpClientInterface $client_http)
    {
    }

    // Renvoie ['latitude' => ..., 'longitude' => ...], ou null si l'adresse n'a pas été trouvée
    public function trouver_coordonnees(string $adresse, string $ville): ?array
    {
        try {
            $reponse = $this->client_http->request('GET', 'https://api-adresse.data.gouv.fr/search/', [
                'query' => ['q' => $adresse . ' ' . $ville, 'limit' => 1],   // on ne garde que le meilleur résultat
                'max_duration' => 4,   // on n'attend pas plus de 4 secondes
            ]);
            // toArray() lit le JSON, et lève une exception si la réponse est une erreur HTTP
            $donnees = $reponse->toArray();
        } catch (\Throwable) {
            // Pas d'internet, API en panne, délai dépassé... : le cinéma se crée quand même
            return null;
        }

        // GeoJSON : { features: [ { geometry: { coordinates: [longitude, latitude] }, properties: { score } } ] }
        $resultat = $donnees['features'][0] ?? null;

        // "score" : confiance de l'API entre 0 et 1. En dessous de 0.4, on préfère ne rien afficher
        // plutôt qu'un marqueur au mauvais endroit.
        if ($resultat === null || ($resultat['properties']['score'] ?? 0) < 0.4) {
            return null;
        }

        // Attention : GeoJSON donne la LONGITUDE en premier, puis la latitude
        [$longitude, $latitude] = $resultat['geometry']['coordinates'];

        return ['latitude' => $latitude, 'longitude' => $longitude];
    }

    // Même API, mais pour un NOM DE VILLE seul (« Lyon »). Renvoie
    // ['latitude' => ..., 'longitude' => ..., 'ville' => nom officiel], ou null si introuvable.
    // type=municipality : on ne cherche que des communes, pas des rues qui s'appelleraient « Lyon ».
    public function trouver_ville(string $ville): ?array
    {
        try {
            $reponse = $this->client_http->request('GET', 'https://api-adresse.data.gouv.fr/search/', [
                'query' => ['q' => $ville, 'type' => 'municipality', 'limit' => 1],
                'max_duration' => 4,
            ]);
            $donnees = $reponse->toArray();
        } catch (\Throwable) {
            return null;
        }

        $resultat = $donnees['features'][0] ?? null;

        if ($resultat === null || ($resultat['properties']['score'] ?? 0) < 0.4) {
            return null;
        }

        [$longitude, $latitude] = $resultat['geometry']['coordinates'];

        return [
            'latitude' => $latitude,
            'longitude' => $longitude,
            // Le nom officiel, bien écrit (« lyon » devient « Lyon »)
            'ville' => $resultat['properties']['city'] ?? $resultat['properties']['name'] ?? $ville,
        ];
    }
}