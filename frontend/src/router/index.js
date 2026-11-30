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
    { path: "/cinemas", name: "cinemas", component: () => import("@/pages/PageCinemas.vue") },
    { path: "/cinemas/:id", name: "cinema", component: () => import("@/pages/PageCinema.vue") },
    {
      path: "/mes-reservations",
      name: "mes-reservations",
      component: () => import("@/pages/PageMesReservations.vue"),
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