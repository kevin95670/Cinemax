<?php

namespace App\Tests;

use App\Entity\AlertePlace;
use App\Entity\Cinema;
use App\Entity\Film;
use App\Entity\Notification;
use App\Entity\Reservation;
use App\Entity\Seance;
use App\Entity\Utilisateur;
use App\Service\AlertesPlace;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

class AlerteAnnulationRetraitTest extends WebTestCase
{
    private function gestionnaire()
    {
        return static::getContainer()->get('doctrine')->getManager();
    }

    private function creer_utilisateur(string $role, string $email): Utilisateur
    {
        $utilisateur = new Utilisateur();
        $utilisateur->nom = 'Personne';
        $utilisateur->email = $email;
        $utilisateur->role = $role;
        $utilisateur->mot_de_passe = 'inutile-dans-ces-tests';
        $this->gestionnaire()->persist($utilisateur);
        $this->gestionnaire()->flush();

        return $utilisateur;
    }

    // Une séance de 10 places dans 2 jours, sans réservation
    private function creer_seance(): Seance
    {
        $gerant = $this->creer_utilisateur('gerant', 'gerant' . uniqid() . '@exemple.fr');

        $film = new Film();
        $film->titre = 'Le Dernier Phare';
        $film->genre = 'drame';
        $film->duree_minutes = 100;
        $film->date_sortie = new \DateTimeImmutable('2026-01-01');
        $this->gestionnaire()->persist($film);

        $cinema = new Cinema();
        $cinema->nom = 'Ciné du Test';
        $cinema->adresse = '1 rue du Test';
        $cinema->ville = 'Paris';
        $cinema->gerant = $gerant;
        $this->gestionnaire()->persist($cinema);

        $seance = new Seance();
        $seance->film = $film;
        $seance->cinema = $cinema;
        $seance->salle = 'Salle 1';
        $seance->date_heure = new \DateTimeImmutable('+2 days');
        $seance->version = 'VF';
        $seance->nombre_places = 10;
        $this->gestionnaire()->persist($seance);
        $this->gestionnaire()->flush();

        return $seance;
    }

    private function reserver(Utilisateur $spectateur, Seance $seance, int $places = 1, bool $annulee = false): Reservation
    {
        $reservation = new Reservation();
        $reservation->utilisateur = $spectateur;
        $reservation->seance = $seance;
        $reservation->nombre_places = $places;
        $reservation->code = Reservation::generer_code();
        $reservation->est_annulee = $annulee;

        if (! $annulee) {
            $seance->places_reservees += $places;
        }

        $this->gestionnaire()->persist($reservation);
        $this->gestionnaire()->flush();

        return $reservation;
    }

    private function notifications_de(Utilisateur $utilisateur): array
    {
        return $this->gestionnaire()->getRepository(Notification::class)->findBy(['utilisateur' => $utilisateur]);
    }

    private function retirer_le_film($client, Seance $seance): void
    {
        $client->loginUser($seance->cinema->gerant);
        $client->request('POST', '/api/cinemas/' . $seance->cinema->id . '/films/' . $seance->film->id . '/retrait');
        $this->assertResponseIsSuccessful();
    }

    public function test_annuler_une_reservation_previent_la_personne_en_attente(): void
    {
        $client = static::createClient();
        $seance = $this->creer_seance();
        $acheteur = $this->creer_utilisateur('spectateur', 'acheteur@exemple.fr');
        $en_attente = $this->creer_utilisateur('spectateur', 'attente@exemple.fr');

        // La séance est complète, et quelqu'un attend une place
        $reservation = $this->reserver($acheteur, $seance, 10);
        static::getContainer()->get(AlertesPlace::class)->enregistrer($en_attente, $seance);

        $client->loginUser($acheteur);
        $client->request('DELETE', '/api/reservations/' . $reservation->id);
        $this->assertResponseIsSuccessful();

        $notifications = $this->notifications_de($en_attente);
        $this->assertCount(1, $notifications);
        $this->assertSame(Notification::TYPE_PLACE_LIBEREE, $notifications[0]->type);
        $this->assertSame(0, $this->gestionnaire()->getRepository(AlertePlace::class)->count([]));
    }

    public function test_annuler_sans_personne_en_attente_fonctionne(): void
    {
        $client = static::createClient();
        $seance = $this->creer_seance();
        $acheteur = $this->creer_utilisateur('spectateur', 'acheteur@exemple.fr');
        $reservation = $this->reserver($acheteur, $seance, 2);

        $client->loginUser($acheteur);
        $client->request('DELETE', '/api/reservations/' . $reservation->id);

        $this->assertResponseIsSuccessful();
    }

    public function test_une_seance_retiree_ne_declenche_pas_d_alerte(): void
    {
        static::createClient();
        $seance = $this->creer_seance();
        $en_attente = $this->creer_utilisateur('spectateur', 'attente@exemple.fr');
        $alertes = static::getContainer()->get(AlertesPlace::class);
        $alertes->enregistrer($en_attente, $seance);

        $seance->est_retiree = true;
        $this->gestionnaire()->flush();

        $this->assertSame(0, $alertes->prevenir($seance));
        $this->assertSame([], $this->notifications_de($en_attente));
    }

    public function test_retirer_un_film_previent_les_spectateurs_qui_avaient_reserve(): void
    {
        $client = static::createClient();
        $seance = $this->creer_seance();
        $spectateur = $this->creer_utilisateur('spectateur', 'spectateur@exemple.fr');
        $reservation = $this->reserver($spectateur, $seance, 2);

        $this->retirer_le_film($client, $seance);

        $notifications = $this->notifications_de($spectateur);
        $this->assertCount(1, $notifications);
        $this->assertSame(Notification::TYPE_FILM_RETIRE, $notifications[0]->type);
        $this->assertSame('/mes-reservations', $notifications[0]->lien);
        $this->assertStringContainsString($reservation->code, $notifications[0]->message);
        $this->assertStringContainsString('Le Dernier Phare', $notifications[0]->message);
    }

    public function test_une_personne_avec_deux_reservations_recoit_une_seule_notification(): void
    {
        $client = static::createClient();
        $seance = $this->creer_seance();
        $spectateur = $this->creer_utilisateur('spectateur', 'spectateur@exemple.fr');
        $this->reserver($spectateur, $seance, 1);
        $this->reserver($spectateur, $seance, 1);

        $this->retirer_le_film($client, $seance);

        $this->assertCount(1, $this->notifications_de($spectateur));
    }

    public function test_retirer_un_film_ignore_les_reservations_annulees(): void
    {
        $client = static::createClient();
        $seance = $this->creer_seance();
        $spectateur = $this->creer_utilisateur('spectateur', 'spectateur@exemple.fr');
        $this->reserver($spectateur, $seance, 2, true);

        $this->retirer_le_film($client, $seance);

        $this->assertSame([], $this->notifications_de($spectateur));
    }

    public function test_retirer_un_film_sans_reservation_ne_notifie_personne(): void
    {
        $client = static::createClient();
        $seance = $this->creer_seance();
        $spectateur = $this->creer_utilisateur('spectateur', 'spectateur@exemple.fr');

        $this->retirer_le_film($client, $seance);

        $this->assertSame([], $this->notifications_de($spectateur));
    }
}