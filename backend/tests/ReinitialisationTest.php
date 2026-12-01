<?php

namespace App\Tests;

use App\Entity\Utilisateur;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

class ReinitialisationTest extends WebTestCase
{
    private function gestionnaire()
    {
        return static::getContainer()->get('doctrine')->getManager();
    }

    private function creer_utilisateur(string $email = 'personne@exemple.fr'): Utilisateur
    {
        $utilisateur = new Utilisateur();
        $utilisateur->nom = 'Personne';
        $utilisateur->email = $email;
        $utilisateur->role = Utilisateur::ROLE_SPECTATEUR;
        $utilisateur->mot_de_passe = static::getContainer()->get(UserPasswordHasherInterface::class)
            ->hashPassword($utilisateur, 'ancienmotdepasse');
        $this->gestionnaire()->persist($utilisateur);
        $this->gestionnaire()->flush();

        return $utilisateur;
    }

    private function envoyer(KernelBrowser $client, string $chemin, array $donnees): void
    {
        $client->request('POST', $chemin, [], [], ['CONTENT_TYPE' => 'application/json'], json_encode($donnees));
    }

    // Demande un lien, puis lit le jeton dans l'e-mail envoyé
    private function demander_et_lire_le_jeton(KernelBrowser $client, string $email): string
    {
        $this->envoyer($client, '/api/mot-de-passe-oublie', ['email' => $email]);
        $this->assertEmailCount(1);

        $corps = $this->getMailerMessage(0)->getTextBody();
        $this->assertSame(1, preg_match('/jeton=([a-f0-9]{64})/', $corps, $resultat));

        return $resultat[1];
    }

    private function reinitialiser(KernelBrowser $client, string $jeton, string $mot_de_passe = 'nouveaumotdepasse'): void
    {
        $this->envoyer($client, '/api/mot-de-passe-reinitialise', [
            'jeton' => $jeton,
            'nouveau_mot_de_passe' => $mot_de_passe,
            'nouveau_mot_de_passe_confirmation' => $mot_de_passe,
        ]);
    }

    private function mot_de_passe_valide(int $id, string $mot_de_passe): bool
    {
        $this->gestionnaire()->clear();
        $utilisateur = $this->gestionnaire()->find(Utilisateur::class, $id);

        return static::getContainer()->get(UserPasswordHasherInterface::class)->isPasswordValid($utilisateur, $mot_de_passe);
    }

    public function test_la_demande_envoie_un_e_mail_au_compte(): void
    {
        $client = static::createClient();
        $this->creer_utilisateur('camille@exemple.fr');

        $this->envoyer($client, '/api/mot-de-passe-oublie', ['email' => 'camille@exemple.fr']);

        $this->assertResponseIsSuccessful();
        $this->assertEmailCount(1);
        $this->assertEmailAddressContains($this->getMailerMessage(0), 'To', 'camille@exemple.fr');
    }

    public function test_une_adresse_inconnue_recoit_la_meme_reponse_sans_e_mail(): void
    {
        $client = static::createClient();
        $this->creer_utilisateur('camille@exemple.fr');

        $this->envoyer($client, '/api/mot-de-passe-oublie', ['email' => 'inconnu@exemple.fr']);

        $this->assertResponseIsSuccessful();
        $this->assertEmailCount(0);
    }

    public function test_une_adresse_mal_ecrite_est_refusee(): void
    {
        $client = static::createClient();

        $this->envoyer($client, '/api/mot-de-passe-oublie', ['email' => 'pas-une-adresse']);

        $this->assertResponseStatusCodeSame(422);
    }

    public function test_le_lien_permet_de_changer_le_mot_de_passe(): void
    {
        $client = static::createClient();
        $id = $this->creer_utilisateur('camille@exemple.fr')->id;
        $jeton = $this->demander_et_lire_le_jeton($client, 'camille@exemple.fr');

        $this->reinitialiser($client, $jeton);

        $this->assertResponseIsSuccessful();
        $this->assertTrue($this->mot_de_passe_valide($id, 'nouveaumotdepasse'));
        $this->assertFalse($this->mot_de_passe_valide($id, 'ancienmotdepasse'));
    }

    public function test_le_lien_ne_sert_qu_une_fois(): void
    {
        $client = static::createClient();
        $id = $this->creer_utilisateur('camille@exemple.fr')->id;
        $jeton = $this->demander_et_lire_le_jeton($client, 'camille@exemple.fr');

        $this->reinitialiser($client, $jeton, 'premiermotdepasse');
        $this->assertResponseIsSuccessful();

        $this->reinitialiser($client, $jeton, 'deuxiememotdepasse');
        $this->assertResponseStatusCodeSame(422);
        $this->assertTrue($this->mot_de_passe_valide($id, 'premiermotdepasse'));
    }

    public function test_un_jeton_inconnu_est_refuse(): void
    {
        $client = static::createClient();
        $this->creer_utilisateur();

        $this->reinitialiser($client, str_repeat('a', 64));

        $this->assertResponseStatusCodeSame(422);
        $reponse = json_decode($client->getResponse()->getContent(), true);
        $this->assertArrayHasKey('jeton', $reponse['errors']);
    }

    public function test_un_lien_expire_est_refuse(): void
    {
        $client = static::createClient();
        $id = $this->creer_utilisateur('camille@exemple.fr')->id;
        $jeton = $this->demander_et_lire_le_jeton($client, 'camille@exemple.fr');

        $this->gestionnaire()->getConnection()->executeStatement(
            'UPDATE reinitialisation_mot_de_passe SET expire_le = :date',
            ['date' => '2000-01-01 00:00:00'],
        );

        $this->reinitialiser($client, $jeton);

        $this->assertResponseStatusCodeSame(422);
        $this->assertTrue($this->mot_de_passe_valide($id, 'ancienmotdepasse'));
    }

    public function test_un_mot_de_passe_trop_court_est_refuse_et_le_lien_reste_valable(): void
    {
        $client = static::createClient();
        $id = $this->creer_utilisateur('camille@exemple.fr')->id;
        $jeton = $this->demander_et_lire_le_jeton($client, 'camille@exemple.fr');

        $this->reinitialiser($client, $jeton, 'court');
        $this->assertResponseStatusCodeSame(422);

        $this->reinitialiser($client, $jeton);
        $this->assertResponseIsSuccessful();
        $this->assertTrue($this->mot_de_passe_valide($id, 'nouveaumotdepasse'));
    }

    public function test_une_nouvelle_demande_invalide_l_ancien_lien(): void
    {
        $client = static::createClient();
        $id = $this->creer_utilisateur('camille@exemple.fr')->id;

        $ancien_jeton = $this->demander_et_lire_le_jeton($client, 'camille@exemple.fr');
        $nouveau_jeton = $this->demander_et_lire_le_jeton($client, 'camille@exemple.fr');
        $this->assertNotSame($ancien_jeton, $nouveau_jeton);

        $this->reinitialiser($client, $ancien_jeton);
        $this->assertResponseStatusCodeSame(422);

        $this->reinitialiser($client, $nouveau_jeton);
        $this->assertResponseIsSuccessful();
        $this->assertTrue($this->mot_de_passe_valide($id, 'nouveaumotdepasse'));
    }
}