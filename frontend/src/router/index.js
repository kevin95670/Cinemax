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
    // Exemples pour la suite : meta: { exigeConnexion: true } ou { exigeGerant: true }
  ],
});

// Exécuté avant CHAQUE changement de page
routeur.beforeEach(async (destination) => {
  const utilisateurStore = useUtilisateurStore();

  // On attend de savoir si la personne est connectée avant de décider.
  if (utilisateurStore.chargementUtilisateur) {
    await utilisateurStore.chargerUtilisateurConnecte();
  }

  if (destination.meta.exigeConnexion && !utilisateurStore.utilisateur) {
    return { name: "connexion" };
  }
  if (destination.meta.exigeGerant && !utilisateurStore.estGerant) {
    return { name: "accueil" };
  }
});

export default routeur;