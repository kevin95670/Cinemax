<?php

namespace App\Tests;

use App\Entity\Avis;
use App\Entity\Cinema;
use App\Entity\Film;
use App\Entity\Reservation;
use App\Entity\Seance;
use App\Entity\Utilisateur;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

class AvisTest extends WebTestCase
{
    private function gestionnaire()
    {
        return static::getContainer()->get('doctrine')->getManager();
    }

    private function creer_utilisateur(string $role, string $email, string $nom = 'Léa Fontaine'): Utilisateur
    {
        $utilisateur = new Utilisateur();
        $utilisateur->nom = $nom;
        $utilisateur->email = $email;
        $utilisateur->role = $role;
        $utilisateur->mot_de_passe = 'inutile-dans-ces-tests';
        $this->gestionnaire()->persist($utilisateur);
        $this->gestionnaire()->flush();

        return $utilisateur;
    }

    private function creer_film(): Film
    {
        $film = new Film();
        $film->titre = 'Film de test';
        $film->genre = 'drame';
        $film->duree_minutes = 100;
        $film->date_sortie = new \DateTimeImmutable('2026-01-01');
        $this->gestionnaire()->persist($film);
        $this->gestionnaire()->flush();

        return $film;
    }

    private function creer_cinema(Utilisateur $gerant): Cinema
    {
        $cinema = new Cinema();
        $cinema->nom = 'Ciné du Test';
        $cinema->adresse = '1 rue du Test';
        $cinema->ville = 'Paris';
        $cinema->gerant = $gerant;
        $this->gestionnaire()->persist($cinema);
        $this->gestionnaire()->flush();

        return $cinema;
    }

    private function creer_seance(Cinema $cinema, Film $film, string $decalage): Seance
    {
        $seance = new Seance();
        $seance->film = $film;
        $seance->cinema = $cinema;
        $seance->salle = 'Salle 1';
        $seance->date_heure = new \DateTimeImmutable($decalage);
        $seance->version = 'VF';
        $seance->nombre_places = 50;
        $this->gestionnaire()->persist($seance);
        $this->gestionnaire()->flush();

        return $seance;
    }

    private function creer_reservation(Seance $seance, Utilisateur $spectateur, bool $annulee = false): void
    {
        $reservation = new Reservation();
        $reservation->utilisateur = $spectateur;
        $reservation->seance = $seance;
        $reservation->nombre_places = 1;
        $reservation->code = Reservation::generer_code();
        $reservation->est_annulee = $annulee;
        $this->gestionnaire()->persist($reservation);
        $this->gestionnaire()->flush();
    }

    // Un film joué par un cinéma, et un spectateur qui l'a vu (réservation sur une séance passée)
    private function scenario(): array
    {
        $gerant = $this->creer_utilisateur('gerant', 'gerant@exemple.fr', 'Marc Gérant');
        $spectateur = $this->creer_utilisateur('spectateur', 'spectateur@exemple.fr');
        $film = $this->creer_film();
        $seance = $this->creer_seance($this->creer_cinema($gerant), $film, '-2 days');
        $this->creer_reservation($seance, $spectateur);

        return [$film, $gerant, $spectateur, $seance];
    }

    private function envoyer(KernelBrowser $client, string $methode, string $chemin, ?array $donnees = null): void
    {
        $client->request($methode, $chemin, [], [], ['CONTENT_TYPE' => 'application/json'], $donnees === null ? null : json_encode($donnees));
    }

    private function donner_son_avis(KernelBrowser $client, Film $film, int $note = 4, ?string $commentaire = 'Très bon film.'): void
    {
        $this->envoyer($client, 'PUT', "/api/films/{$film->id}/avis", ['note' => $note, 'commentaire' => $commentaire]);
    }

    private function lire(KernelBrowser $client): array
    {
        return json_decode($client->getResponse()->getContent(), true);
    }

    private function deconnecter(KernelBrowser $client): void
    {
        $client->getCookieJar()->clear();
    }

    public function test_un_spectateur_qui_a_vu_le_film_donne_son_avis(): void
    {
        $client = static::createClient();
        [$film, , $spectateur] = $this->scenario();
        $client->loginUser($spectateur);

        $this->donner_son_avis($client, $film, 4, 'Très bon film.');

        $this->assertResponseStatusCodeSame(201);
        $avis = $this->lire($client);
        $this->assertSame(4, $avis['note']);
        $this->assertSame('Très bon film.', $avis['commentaire']);
        $this->assertSame('Léa F.', $avis['auteur']);
        $this->assertTrue($avis['est_le_mien']);
        $this->assertArrayNotHasKey('email', $avis);
    }

    public function test_sans_reservation_pas_d_avis(): void
    {
        $client = static::createClient();
        [$film] = $this->scenario();
        $client->loginUser($this->creer_utilisateur('spectateur', 'autre@exemple.fr'));

        $this->donner_son_avis($client, $film);

        $this->assertResponseStatusCodeSame(403);
    }

    public function test_une_reservation_annulee_ne_donne_pas_le_droit(): void
    {
        $client = static::createClient();
        $gerant = $this->creer_utilisateur('gerant', 'gerant@exemple.fr');
        $spectateur = $this->creer_utilisateur('spectateur', 'spectateur@exemple.fr');
        $film = $this->creer_film();
        $seance = $this->creer_seance($this->creer_cinema($gerant), $film, '-2 days');
        $this->creer_reservation($seance, $spectateur, annulee: true);
        $client->loginUser($spectateur);

        $this->donner_son_avis($client, $film);

        $this->assertResponseStatusCodeSame(403);
    }

    public function test_une_seance_a_venir_ne_donne_pas_le_droit(): void
    {
        $client = static::createClient();
        $gerant = $this->creer_utilisateur('gerant', 'gerant@exemple.fr');
        $spectateur = $this->creer_utilisateur('spectateur', 'spectateur@exemple.fr');
        $film = $this->creer_film();
        $seance = $this->creer_seance($this->creer_cinema($gerant), $film, '+2 days');
        $this->creer_reservation($seance, $spectateur);
        $client->loginUser($spectateur);

        $this->donner_son_avis($client, $film);

        $this->assertResponseStatusCodeSame(403);
    }

    public function test_un_gerant_ne_peut_pas_donner_d_avis(): void
    {
        $client = static::createClient();
        [$film, $gerant] = $this->scenario();
        $client->loginUser($gerant);

        $this->donner_son_avis($client, $film);

        $this->assertResponseStatusCodeSame(403);
    }

    public function test_il_faut_etre_connecte_pour_donner_un_avis(): void
    {
        $client = static::createClient();
        [$film] = $this->scenario();

        $this->donner_son_avis($client, $film);

        $this->assertResponseStatusCodeSame(401);
    }

    public function test_la_note_doit_etre_entre_1_et_5(): void
    {
        $client = static::createClient();
        [$film, , $spectateur] = $this->scenario();
        $client->loginUser($spectateur);

        foreach ([0, 6] as $note) {
            $this->donner_son_avis($client, $film, $note);
            $this->assertResponseStatusCodeSame(422);
        }
    }

    public function test_le_commentaire_est_limite_a_1000_caracteres(): void
    {
        $client = static::createClient();
        [$film, , $spectateur] = $this->scenario();
        $client->loginUser($spectateur);

        $this->donner_son_avis($client, $film, 4, str_repeat('a', 1001));

        $this->assertResponseStatusCodeSame(422);
    }

    public function test_un_commentaire_vide_est_enregistre_comme_absent(): void
    {
        $client = static::createClient();
        [$film, , $spectateur] = $this->scenario();
        $client->loginUser($spectateur);

        $this->donner_son_avis($client, $film, 5, '   ');

        $this->assertResponseStatusCodeSame(201);
        $this->assertNull($this->lire($client)['commentaire']);
    }

    public function test_on_modifie_son_avis(): void
    {
        $client = static::createClient();
        [$film, , $spectateur] = $this->scenario();
        $client->loginUser($spectateur);
        $this->donner_son_avis($client, $film, 2, 'Bof.');

        $this->donner_son_avis($client, $film, 5, 'Finalement, excellent.');

        $this->assertResponseStatusCodeSame(200);
        $this->assertNotNull($this->lire($client)['modifie_le']);

        $client->request('GET', "/api/films/{$film->id}/avis");
        $reponse = $this->lire($client);
        $this->assertSame(1, $reponse['nombre']);
        $this->assertSame(5, $reponse['mon_avis']['note']);
    }

    public function test_on_supprime_son_avis(): void
    {
        $client = static::createClient();
        [$film, , $spectateur] = $this->scenario();
        $client->loginUser($spectateur);
        $this->donner_son_avis($client, $film);

        $this->envoyer($client, 'DELETE', "/api/films/{$film->id}/avis");
        $this->assertResponseIsSuccessful();

        $client->request('GET', "/api/films/{$film->id}/avis");
        $reponse = $this->lire($client);
        $this->assertSame(0, $reponse['nombre']);
        $this->assertNull($reponse['mon_avis']);
        $this->assertTrue($reponse['peut_donner_son_avis']);
    }

    public function test_la_liste_est_publique_et_anonymisee(): void
    {
        $client = static::createClient();
        [$film, , $spectateur] = $this->scenario();
        $client->loginUser($spectateur);
        $this->donner_son_avis($client, $film, 4, 'Très bon film.');
        $this->deconnecter($client);

        $client->request('GET', "/api/films/{$film->id}/avis");

        $this->assertResponseIsSuccessful();
        $reponse = $this->lire($client);
        $this->assertSame('Léa F.', $reponse['avis'][0]['auteur']);
        $this->assertFalse($reponse['avis'][0]['est_le_mien']);
        $this->assertFalse($reponse['peut_donner_son_avis']);
        $this->assertStringNotContainsString('spectateur@exemple.fr', $client->getResponse()->getContent());
    }

    public function test_la_moyenne_et_le_nombre_d_avis(): void
    {
        $client = static::createClient();
        [$film, , $premier, $seance] = $this->scenario();
        $second = $this->creer_utilisateur('spectateur', 'second@exemple.fr', 'Paul Martin');
        $this->creer_reservation($seance, $second);

        $client->loginUser($premier);
        $this->donner_son_avis($client, $film, 5);
        $client->loginUser($second);
        $this->donner_son_avis($client, $film, 2);

        $client->request('GET', "/api/films/{$film->id}/avis");

        $reponse = $this->lire($client);
        $this->assertSame(2, $reponse['nombre']);
        $this->assertEqualsWithDelta(3.5, $reponse['moyenne'], 0.01);
    }

    public function test_le_gerant_du_film_masque_un_avis(): void
    {
        $client = static::createClient();
        [$film, $gerant, $spectateur] = $this->scenario();
        $client->loginUser($spectateur);
        $this->donner_son_avis($client, $film, 1, 'Nul.');
        $avis_id = $this->lire($client)['id'];

        $client->loginUser($gerant);
        $this->envoyer($client, 'PUT', "/api/avis/{$avis_id}/masque");
        $this->assertResponseIsSuccessful();
        $this->assertTrue($this->lire($client)['est_masque']);

        // Le public ne le voit plus, et la moyenne l'ignore
        $this->deconnecter($client);
        $client->request('GET', "/api/films/{$film->id}/avis");
        $reponse = $this->lire($client);
        $this->assertSame([], $reponse['avis']);
        $this->assertSame(0, $reponse['nombre']);
        $this->assertNull($reponse['moyenne']);

        // L'auteur sait qu'il est masqué
        $client->loginUser($spectateur);
        $client->request('GET', "/api/films/{$film->id}/avis");
        $this->assertTrue($this->lire($client)['mon_avis']['est_masque']);
    }

    public function test_un_gerant_d_un_autre_cinema_ne_peut_pas_masquer(): void
    {
        $client = static::createClient();
        [$film, , $spectateur] = $this->scenario();
        $client->loginUser($spectateur);
        $this->donner_son_avis($client, $film);
        $avis_id = $this->lire($client)['id'];

        $client->loginUser($this->creer_utilisateur('gerant', 'autre@exemple.fr'));
        $this->envoyer($client, 'PUT', "/api/avis/{$avis_id}/masque");

        $this->assertResponseStatusCodeSame(403);
    }

    public function test_un_spectateur_ne_peut_pas_masquer_un_avis(): void
    {
        $client = static::createClient();
        [$film, , $spectateur] = $this->scenario();
        $client->loginUser($spectateur);
        $this->donner_son_avis($client, $film);
        $avis_id = $this->lire($client)['id'];

        $this->envoyer($client, 'PUT', "/api/avis/{$avis_id}/masque");

        $this->assertResponseStatusCodeSame(403);
    }

    public function test_le_gerant_peut_reafficher_un_avis_masque(): void
    {
        $client = static::createClient();
        [$film, $gerant, $spectateur] = $this->scenario();
        $client->loginUser($spectateur);
        $this->donner_son_avis($client, $film);
        $avis_id = $this->lire($client)['id'];

        $client->loginUser($gerant);
        $this->envoyer($client, 'PUT', "/api/avis/{$avis_id}/masque");
        $this->envoyer($client, 'DELETE', "/api/avis/{$avis_id}/masque");
        $this->assertResponseIsSuccessful();
        $this->assertFalse($this->lire($client)['est_masque']);

        $this->deconnecter($client);
        $client->request('GET', "/api/films/{$film->id}/avis");
        $this->assertSame(1, $this->lire($client)['nombre']);
    }

    public function test_seul_le_gerant_du_film_voit_les_avis_masques(): void
    {
        $client = static::createClient();
        [$film, $gerant, $spectateur] = $this->scenario();
        $client->loginUser($spectateur);
        $this->donner_son_avis($client, $film);
        $avis_id = $this->lire($client)['id'];

        $client->loginUser($gerant);
        $this->envoyer($client, 'PUT', "/api/avis/{$avis_id}/masque");

        $client->request('GET', "/api/films/{$film->id}/avis");
        $reponse = $this->lire($client);
        $this->assertTrue($reponse['peut_moderer']);
        $this->assertCount(1, $reponse['avis']);
        $this->assertTrue($reponse['avis'][0]['est_masque']);

        $this->deconnecter($client);
        $client->request('GET', "/api/films/{$film->id}/avis");
        $reponse = $this->lire($client);
        $this->assertFalse($reponse['peut_moderer']);
        $this->assertSame([], $reponse['avis']);
    }

    public function test_les_avis_disparaissent_avec_le_compte(): void
    {
        $client = static::createClient();
        [$film, , $spectateur] = $this->scenario();
        $spectateur_id = $spectateur->id;
        $client->loginUser($spectateur);
        $this->donner_son_avis($client, $film);

        $this->gestionnaire()->createQueryBuilder()
            ->delete(Utilisateur::class, 'compte')
            ->where('compte.id = :id')
            ->setParameter('id', $spectateur_id)
            ->getQuery()
            ->execute();

        $this->gestionnaire()->clear();
        $this->assertCount(0, $this->gestionnaire()->getRepository(Avis::class)->findAll());
    }

    public function test_un_film_inconnu_donne_404(): void
    {
        $client = static::createClient();

        $client->request('GET', '/api/films/999999/avis');

        $this->assertResponseStatusCodeSame(404);
    }
}