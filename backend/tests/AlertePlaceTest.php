<?php

namespace App\Tests;

use App\Entity\AlertePlace;
use App\Entity\Cinema;
use App\Entity\Film;
use App\Entity\Notification;
use App\Entity\Seance;
use App\Entity\Utilisateur;
use App\Service\AlertesPlace;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

class AlertePlaceTest extends WebTestCase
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

    // Une séance de 10 places, avec $reservees places déjà prises, qui commence dans $decalage
    private function creer_seance(int $reservees, string $decalage = '+2 days'): Seance
    {
        $gestionnaire = static::getContainer()->get('doctrine')->getManager();
        $gerant = $this->creer_utilisateur('gerant', 'gerant' . uniqid() . '@exemple.fr');

        $film = new Film();
        $film->titre = 'Le Dernier Phare';
        $film->genre = 'drame';
        $film->duree_minutes = 100;
        $film->date_sortie = new \DateTimeImmutable('2026-01-01');
        $gestionnaire->persist($film);

        $cinema = new Cinema();
        $cinema->nom = 'Ciné du Test';
        $cinema->adresse = '1 rue du Test';
        $cinema->ville = 'Paris';
        $cinema->gerant = $gerant;
        $gestionnaire->persist($cinema);

        $seance = new Seance();
        $seance->film = $film;
        $seance->cinema = $cinema;
        $seance->salle = 'Salle 1';
        $seance->date_heure = new \DateTimeImmutable($decalage);
        $seance->version = 'VF';
        $seance->nombre_places = 10;
        $seance->places_reservees = $reservees;
        $gestionnaire->persist($seance);
        $gestionnaire->flush();

        return $seance;
    }

    private function lire_reponse($client): array
    {
        return json_decode($client->getResponse()->getContent(), true);
    }

    public function test_un_spectateur_active_une_alerte_sur_une_seance_complete(): void
    {
        $client = static::createClient();
        $seance = $this->creer_seance(10);
        $client->loginUser($this->creer_utilisateur('spectateur', 'spectateur@exemple.fr'));

        $client->request('PUT', '/api/seances/' . $seance->id . '/alerte-place');

        $this->assertResponseIsSuccessful();
        $this->assertSame(['actif' => true], $this->lire_reponse($client));
    }

    public function test_pas_d_alerte_tant_qu_il_reste_des_places(): void
    {
        $client = static::createClient();
        $seance = $this->creer_seance(9);
        $client->loginUser($this->creer_utilisateur('spectateur', 'spectateur@exemple.fr'));

        $client->request('PUT', '/api/seances/' . $seance->id . '/alerte-place');

        $this->assertResponseStatusCodeSame(422);
        $this->assertArrayHasKey('seance', $this->lire_reponse($client)['errors']);
    }

    public function test_pas_d_alerte_sur_une_seance_commencee(): void
    {
        $client = static::createClient();
        $seance = $this->creer_seance(10, '-1 hour');
        $client->loginUser($this->creer_utilisateur('spectateur', 'spectateur@exemple.fr'));

        $client->request('PUT', '/api/seances/' . $seance->id . '/alerte-place');

        $this->assertResponseStatusCodeSame(422);
    }

    public function test_il_faut_etre_spectateur(): void
    {
        $client = static::createClient();
        $seance = $this->creer_seance(10);

        $client->request('PUT', '/api/seances/' . $seance->id . '/alerte-place');
        $this->assertResponseStatusCodeSame(401);

        $client->loginUser($this->creer_utilisateur('gerant', 'autre-gerant@exemple.fr'));
        $client->request('PUT', '/api/seances/' . $seance->id . '/alerte-place');
        $this->assertResponseStatusCodeSame(403);
    }

    public function test_sans_alerte_la_seance_est_inactive(): void
    {
        $client = static::createClient();
        $seance = $this->creer_seance(10);
        $client->loginUser($this->creer_utilisateur('spectateur', 'spectateur@exemple.fr'));

        $client->request('GET', '/api/seances/' . $seance->id . '/alerte-place');

        $this->assertSame(['actif' => false], $this->lire_reponse($client));
    }

    public function test_reactiver_ne_cree_pas_de_doublon(): void
    {
        $client = static::createClient();
        $seance = $this->creer_seance(10);
        $client->loginUser($this->creer_utilisateur('spectateur', 'spectateur@exemple.fr'));

        $client->request('PUT', '/api/seances/' . $seance->id . '/alerte-place');
        $client->request('PUT', '/api/seances/' . $seance->id . '/alerte-place');

        $this->assertResponseIsSuccessful();
        $this->assertSame(1, static::getContainer()->get('doctrine')->getRepository(AlertePlace::class)->count([]));
    }

    public function test_on_peut_annuler_son_alerte(): void
    {
        $client = static::createClient();
        $seance = $this->creer_seance(10);
        $client->loginUser($this->creer_utilisateur('spectateur', 'spectateur@exemple.fr'));
        $client->request('PUT', '/api/seances/' . $seance->id . '/alerte-place');

        $client->request('DELETE', '/api/seances/' . $seance->id . '/alerte-place');

        $this->assertResponseIsSuccessful();
        $this->assertFalse($this->lire_reponse($client)['actif']);
    }

    public function test_une_place_liberee_previent_la_personne_et_supprime_son_alerte(): void
    {
        static::createClient();
        $conteneur = static::getContainer();
        $gestionnaire = $conteneur->get('doctrine')->getManager();

        $seance = $this->creer_seance(10);
        $spectateur = $this->creer_utilisateur('spectateur', 'spectateur@exemple.fr');
        $alertes = $conteneur->get(AlertesPlace::class);
        $alertes->enregistrer($spectateur, $seance);

        // Une réservation est annulée : une place se libère
        $seance->places_reservees = 9;
        $gestionnaire->flush();

        $this->assertSame(1, $alertes->prevenir($seance));

        $notifications = $gestionnaire->getRepository(Notification::class)->findBy(['utilisateur' => $spectateur]);
        $this->assertCount(1, $notifications);
        $this->assertSame(Notification::TYPE_PLACE_LIBEREE, $notifications[0]->type);
        $this->assertSame('/films/' . $seance->film->id, $notifications[0]->lien);
        $this->assertSame(0, $gestionnaire->getRepository(AlertePlace::class)->count([]));
    }

    public function test_une_place_liberee_ne_previent_qu_une_personne_par_place(): void
    {
        static::createClient();
        $conteneur = static::getContainer();
        $gestionnaire = $conteneur->get('doctrine')->getManager();

        $seance = $this->creer_seance(10);
        $premier = $this->creer_utilisateur('spectateur', 'premier@exemple.fr');
        $second = $this->creer_utilisateur('spectateur', 'second@exemple.fr');
        $alertes = $conteneur->get(AlertesPlace::class);
        $alertes->enregistrer($premier, $seance);
        $alertes->enregistrer($second, $seance);

        $seance->places_reservees = 9;   // une seule place libre
        $gestionnaire->flush();

        $this->assertSame(1, $alertes->prevenir($seance));
        $this->assertCount(1, $gestionnaire->getRepository(Notification::class)->findBy(['utilisateur' => $premier]));
        $this->assertCount(0, $gestionnaire->getRepository(Notification::class)->findBy(['utilisateur' => $second]));

        // Le second reste en attente
        $this->assertSame(1, $gestionnaire->getRepository(AlertePlace::class)->count([]));
    }
}