<?php

namespace App\Tests;

use App\Entity\Film;
use App\Entity\Utilisateur;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\HttpFoundation\File\UploadedFile;

class FilmGerantTest extends WebTestCase
{
    private const PNG_1_PIXEL = 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNkYPhfDwAChwGA60e6kgAAAABJRU5ErkJggg==';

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

    // Un film déjà en base, ajouté par $createur (ou sans créateur, comme les films de démo)
    private function creer_film(?Utilisateur $createur): Film
    {
        $gestionnaire = static::getContainer()->get('doctrine')->getManager();

        $film = new Film();
        $film->titre = 'Un film';
        $film->genre = 'drame';
        $film->duree_minutes = 100;
        $film->date_sortie = new \DateTimeImmutable('2026-01-01');
        $film->cree_par = $createur;
        $gestionnaire->persist($film);
        $gestionnaire->flush();

        return $film;
    }

    private function donnees_valides(array $changements = []): array
    {
        return array_merge([
            'titre' => 'Le Dernier Phare',
            'genre' => 'drame',
            'duree_minutes' => 112,
            'date_sortie' => '2026-12-15',
            'synopsis' => 'Un gardien de phare.',
            'realisateur' => 'Jeanne Dupont',
            'acteurs' => 'Léa Marchand, Idris Okoye',
            'bande_annonce_url' => 'https://exemple.fr/bande-annonce',
        ], $changements);
    }

    private function lire_reponse($client): array
    {
        return json_decode($client->getResponse()->getContent(), true);
    }

    // Un vrai petit fichier PNG dans le dossier temporaire
    private function fichier_png(): UploadedFile
    {
        $chemin = tempnam(sys_get_temp_dir(), 'affiche') . '.png';
        file_put_contents($chemin, base64_decode(self::PNG_1_PIXEL));

        return new UploadedFile($chemin, 'affiche.png', 'image/png', null, true);
    }

    private function fichier_texte(): UploadedFile
    {
        $chemin = tempnam(sys_get_temp_dir(), 'texte') . '.png';
        file_put_contents($chemin, 'ceci n\'est pas une image');

        return new UploadedFile($chemin, 'affiche.png', 'image/png', null, true);
    }

    public function test_un_gerant_ajoute_un_film(): void
    {
        $client = static::createClient();
        $gerant = $this->creer_utilisateur('gerant', 'gerant@exemple.fr');
        $client->loginUser($gerant);

        $client->jsonRequest('POST', '/api/films', $this->donnees_valides());

        $this->assertResponseStatusCodeSame(201);
        $reponse = $this->lire_reponse($client);
        $this->assertSame('Le Dernier Phare', $reponse['titre']);
        $this->assertSame($gerant->id, $reponse['cree_par_id']);
    }

    public function test_il_faut_etre_gerant_pour_ajouter_un_film(): void
    {
        $client = static::createClient();

        $client->jsonRequest('POST', '/api/films', $this->donnees_valides());
        $this->assertResponseStatusCodeSame(401);

        $client->loginUser($this->creer_utilisateur('spectateur', 'spectateur@exemple.fr'));
        $client->jsonRequest('POST', '/api/films', $this->donnees_valides());
        $this->assertResponseStatusCodeSame(403);
    }

    public function test_des_donnees_invalides_sont_refusees(): void
    {
        $client = static::createClient();
        $client->loginUser($this->creer_utilisateur('gerant', 'gerant@exemple.fr'));

        $client->jsonRequest('POST', '/api/films', $this->donnees_valides(['titre' => '', 'genre' => 'inconnu', 'duree_minutes' => 0, 'date_sortie' => null]));

        $this->assertResponseStatusCodeSame(422);
        $erreurs = $this->lire_reponse($client)['errors'];
        foreach (['titre', 'genre', 'duree_minutes', 'date_sortie'] as $champ) {
            $this->assertArrayHasKey($champ, $erreurs);
        }
    }

    public function test_un_lien_de_bande_annonce_invalide_est_refuse(): void
    {
        $client = static::createClient();
        $client->loginUser($this->creer_utilisateur('gerant', 'gerant@exemple.fr'));

        $client->jsonRequest('POST', '/api/films', $this->donnees_valides(['bande_annonce_url' => 'pas un lien']));

        $this->assertResponseStatusCodeSame(422);
        $this->assertArrayHasKey('bande_annonce_url', $this->lire_reponse($client)['errors']);
    }

    public function test_le_createur_peut_modifier_son_film(): void
    {
        $client = static::createClient();
        $gerant = $this->creer_utilisateur('gerant', 'gerant@exemple.fr');
        $film = $this->creer_film($gerant);
        $client->loginUser($gerant);

        $client->jsonRequest('PUT', '/api/films/' . $film->id, $this->donnees_valides(['titre' => 'Nouveau titre']));

        $this->assertResponseIsSuccessful();
        $this->assertSame('Nouveau titre', $this->lire_reponse($client)['titre']);
    }

    public function test_un_autre_gerant_ne_peut_pas_modifier_le_film(): void
    {
        $client = static::createClient();
        $film = $this->creer_film($this->creer_utilisateur('gerant', 'createur@exemple.fr'));
        $client->loginUser($this->creer_utilisateur('gerant', 'autre@exemple.fr'));

        $client->jsonRequest('PUT', '/api/films/' . $film->id, $this->donnees_valides());

        $this->assertResponseStatusCodeSame(403);
    }

    public function test_un_film_de_demo_sans_createur_n_est_modifiable_par_personne(): void
    {
        $client = static::createClient();
        $film = $this->creer_film(null);
        $client->loginUser($this->creer_utilisateur('gerant', 'gerant@exemple.fr'));

        $client->jsonRequest('PUT', '/api/films/' . $film->id, $this->donnees_valides());

        $this->assertResponseStatusCodeSame(403);
    }

    public function test_le_createur_depose_une_affiche(): void
    {
        $client = static::createClient();
        $gerant = $this->creer_utilisateur('gerant', 'gerant@exemple.fr');
        $film = $this->creer_film($gerant);
        $client->loginUser($gerant);

        $client->request('POST', '/api/films/' . $film->id . '/affiche', [], ['affiche' => $this->fichier_png()]);

        $this->assertResponseIsSuccessful();
        $chemin = $this->lire_reponse($client)['affiche_chemin'];
        $this->assertStringStartsWith('/uploads/affiches/', $chemin);

        $fichier_depose = static::getContainer()->getParameter('kernel.project_dir') . '/public' . $chemin;
        $this->assertFileExists($fichier_depose);
        unlink($fichier_depose);   // on ne laisse pas de fichier de test derrière nous
    }

    public function test_un_fichier_qui_n_est_pas_une_image_est_refuse(): void
    {
        $client = static::createClient();
        $gerant = $this->creer_utilisateur('gerant', 'gerant@exemple.fr');
        $film = $this->creer_film($gerant);
        $client->loginUser($gerant);

        $client->request('POST', '/api/films/' . $film->id . '/affiche', [], ['affiche' => $this->fichier_texte()]);

        $this->assertResponseStatusCodeSame(422);
        $this->assertArrayHasKey('affiche', $this->lire_reponse($client)['errors']);
    }

    public function test_deposer_une_affiche_sans_fichier_est_refuse(): void
    {
        $client = static::createClient();
        $gerant = $this->creer_utilisateur('gerant', 'gerant@exemple.fr');
        $film = $this->creer_film($gerant);
        $client->loginUser($gerant);

        $client->request('POST', '/api/films/' . $film->id . '/affiche');

        $this->assertResponseStatusCodeSame(422);
    }

    public function test_un_autre_gerant_ne_peut_pas_deposer_l_affiche(): void
    {
        $client = static::createClient();
        $film = $this->creer_film($this->creer_utilisateur('gerant', 'createur@exemple.fr'));
        $client->loginUser($this->creer_utilisateur('gerant', 'autre@exemple.fr'));

        $client->request('POST', '/api/films/' . $film->id . '/affiche', [], ['affiche' => $this->fichier_png()]);

        $this->assertResponseStatusCodeSame(403);
    }
}