import { createRouter, createWebHistory } from "vue-router";
import { useUtilisateurStore } from "@/stores/utilisateur";

const routeur = createRouter({
  // createWebHistory : de vraies adresses (/connexion), comme BrowserRouter dans React
  history: createWebHistory(import.meta.env.BASE_URL),
  routes: [
    // () => import(...) : la page n'est chargée que quand on la visite
    { path: "/", name: "accueil", component: () => import("@/pages/PageAccueil.vue") },
    { path: "/connexion", name: "connexion", component: () => import("@/pages/PageConnexion.vue") },
    { path: "/inscription", name: "inscription", component: () => import("@/pages/PageInscription.vue") },
    { path: "/recherche", name: "recherche", component: () => import("@/pages/PageRecherche.vue") },
    { path: "/films/:id", name: "film", component: () => import("@/pages/PageFilm.vue") },
    { path: "/films", name: "films", component: () => import("@/pages/PageFilms.vue") },
    { path: "/cinemas", name: "cinemas", component: () => import("@/pages/PageCinemas.vue") },
    { path: "/cinemas/:id", name: "cinema", component: () => import("@/pages/PageCinema.vue") },
    // La même page que « Tous les films », réglée sur les films pas encore sortis
    { path: "/prochainement", name: "prochainement", component: () => import("@/pages/PageFilms.vue"), props: { prochainement: true } },
    {
      path: "/mes-reservations",
      name: "mes-reservations",
      component: () => import("@/pages/PageMesReservations.vue"),
      meta: { exigeConnexion: true },
    },
    {
      path: "/mes-favoris",
      name: "mes-favoris",
      component: () => import("@/pages/PageMesFavoris.vue"),
      meta: { exigeConnexion: true },
    },
    {
      path: "/profil",
      name: "profil",
      component: () => import("@/pages/PageProfil.vue"),
      meta: { exigeConnexion: true },
    },
    {
      path: "/espace-gerant",
      name: "espace-gerant",
      component: () => import("@/pages/PageMesCinemas.vue"),
      meta: { exigeConnexion: true, exigeGerant: true },
    },
    {
      path: "/espace-gerant/films/nouveau",
      name: "ajouter-film",
      component: () => import("@/pages/PageFilmGerant.vue"),
      meta: { exigeConnexion: true, exigeGerant: true },
    },
    {
      path: "/espace-gerant/films/:id/modifier",
      name: "modifier-film",
      component: () => import("@/pages/PageFilmGerant.vue"),
      meta: { exigeConnexion: true, exigeGerant: true },
    },
    {
      path: "/espace-gerant/cinemas/:id",
      name: "gerer-cinema",
      component: () => import("@/pages/PageEspaceGerant.vue"),
      meta: { exigeConnexion: true, exigeGerant: true },
    },
    {
      path: "/espace-gerant/films",
      name: "mes-films",
      component: () => import("@/pages/PageMesFilms.vue"),
      meta: { exigeConnexion: true, exigeGerant: true },
    },
    {
      path: "/espace-gerant/pointage",
      name: "pointage",
      component: () => import("@/pages/PagePointage.vue"),
      meta: { exigeConnexion: true, exigeGerant: true },
    },
    {
      path: "/espace-gerant/statistiques",
      name: "statistiques",
      component: () => import("@/pages/PageStatistiques.vue"),
      meta: { exigeConnexion: true, exigeGerant: true },
    },
    {
      path: "/mot-de-passe-oublie",
      name: "mot-de-passe-oublie",
      component: () => import("@/pages/PageMotDePasseOublie.vue"),
    },
    {
      path: "/reinitialiser-mot-de-passe",
      name: "reinitialisation",
      component: () => import("@/pages/PageReinitialisation.vue"),
    },
    { path: "/mentions-legales", name: "mentions-legales", component: () => import("@/pages/PageMentionsLegales.vue") },
    { path: "/confidentialite", name: "confidentialite", component: () => import("@/pages/PageConfidentialite.vue") },
    // Toujours en dernier : attrape toute adresse inconnue
    { path: "/:chemin(.*)*", name: "introuvable", component: () => import("@/pages/PageIntrouvable.vue") },
  ],
});

// Exécuté avant CHAQUE changement de page
routeur.beforeEach(async (destination) => {
  const utilisateurStore = useUtilisateurStore();

  // On attend de savoir si la personne est connectée avant de décider.
  if (utilisateurStore.chargementUtilisateur) {
    await utilisateurStore.chargerUtilisateurConnecte();
  }

  // Page réservée aux personnes connectées : on envoie vers la connexion, en retenant la page voulue
  if (destination.meta.exigeConnexion && !utilisateurStore.utilisateur) {
    return { name: "connexion", query: { retour: destination.fullPath } };
  }
  if (destination.meta.exigeGerant && !utilisateurStore.estGerant) {
    return { name: "accueil" };
  }
});

export default routeur;