# Cinemax

Un site pour **trouver les séances de cinéma près de chez soi et réserver ses places**.

On cherche un film, on voit quels cinémas le jouent autour de soi, du plus proche au plus éloigné, et on réserve. On règle sur place, à l'accueil du cinéma : il n'y a pas de paiement en ligne.

C'est un projet personnel de démonstration, construit avec Symfony pour l'API et Vue.js pour le site.

**Site en ligne : https://cinemax.kevinleonard.fr**

Pour essayer sans créer de compte :

| Compte | E-mail | Mot de passe |
|---|---|---|
| Spectateur | `spectateur@cinemax.test` | `motdepasse` |
| Gérant de cinéma | `gerant@cinemax.test` | `motdepasse` |

Vous pouvez aussi vous inscrire. C'est un site de démonstration : n'y saisissez pas de vraies données.

## Ce que fait le site

**Pour les spectateurs**
- Chercher un film par titre ou par genre, et voir les prochaines sorties.
- Voir les séances près de soi, avec le bouton « Près de moi » ou en indiquant une ville.
- Filtrer les séances : version française ou originale sous-titrée, moment de la journée, services du cinéma.
- Réserver jusqu'à 6 places et recevoir un code à présenter à l'accueil. On peut annuler jusqu'à 1 heure avant la séance.
- Mettre des films en favoris, laisser un avis après avoir vu un film.
- Demander à être prévenu quand un film sera programmé près de chez soi, ou quand une place se libère.
- Recevoir des notifications dans le site et par e-mail.
- Gérer son compte : changer son nom ou son mot de passe, retrouver son mot de passe oublié, supprimer son compte.

**Pour les gérants de cinéma**
- Créer un ou plusieurs cinémas, ajouter des films avec leur affiche et leur bande-annonce.
- Programmer des séances, une par une ou en série.
- Voir les réservations, pointer les spectateurs à leur arrivée, annuler une réservation.
- Retirer un film de la programmation, modérer les avis.
- Suivre des statistiques : taux de remplissage, présence, annulations.

## Les outils utilisés

- **API** : Symfony (PHP), avec une base de données MySQL.
- **Site** : Vue.js et Tailwind CSS.
- **En local** : Docker.
- **Mise en ligne** : GitHub Actions envoie le site sur l'hébergement à chaque mise à jour.

## Lancer le projet sur son ordinateur

Il faut avoir installé Docker.

```bash
docker compose up -d --build
```

Puis, une seule fois, préparer l'API et la base :

```bash
docker compose exec php composer install
docker compose exec php bin/console doctrine:migrations:migrate -n
docker compose exec php bin/console doctrine:fixtures:load -n
```

Le site est alors disponible sur http://localhost:5173. Les e-mails envoyés par le site se lisent sur http://localhost:8025.

## Lancer les tests

```bash
docker compose exec php bin/phpunit
```

## Organisation du projet

```
backend/    L'API (Symfony)
frontend/   Le site (Vue.js)
.github/    La mise en ligne automatique
```