import { computed, ref } from "vue";
import { defineStore } from "pinia";
import * as apiUtilisateurs from "@/api/utilisateurs";

// Petite marque gardée dans le navigateur : "cette personne s'est déjà connectée".
// Sans elle, un visiteur sans compte déclencherait un appel qui répond 401 (normal,
// mais Chrome le signale comme une erreur dans la console et PageSpeed le note).
const MARQUE_SESSION = "cinemax_session";

function lireMarque() {
  try {
    return localStorage.getItem(MARQUE_SESSION) === "1";
  } catch {
    return true; // stockage indisponible : on interroge l'API, comme avant
  }
}

function ecrireMarque(valeur) {
  try {
    if (valeur) localStorage.setItem(MARQUE_SESSION, "1");
    else localStorage.removeItem(MARQUE_SESSION);
  } catch {
    // rien à faire
  }
}

export const useUtilisateurStore = defineStore("utilisateur", () => {
  // ref : valeur réactive, l'écran se met à jour quand elle change (comme useState)
  const utilisateur = ref(null);                  // null = personne n'est connecté
  const chargementUtilisateur = ref(true);

  // computed : valeur calculée à partir d'autres, mise à jour automatiquement
  const estGerant = computed(() => utilisateur.value?.role === "gerant");

  // Au démarrage : on demande à l'API qui est connecté (grâce au cookie de session),
  // mais seulement si cette personne s'est déjà connectée sur cet appareil.
  async function chargerUtilisateurConnecte() {
    if (!lireMarque()) {
      utilisateur.value = null;
      chargementUtilisateur.value = false;
      return;
    }
    try {
      utilisateur.value = await apiUtilisateurs.recupererUtilisateurConnecte();
    } catch {
      utilisateur.value = null;                   // 401 = session expirée : on oublie la marque
      ecrireMarque(false);
    } finally {
      chargementUtilisateur.value = false;
    }
  }

  async function sInscrire(donnees) {
    utilisateur.value = await apiUtilisateurs.inscrire(donnees);   // l'API connecte après l'inscription
    ecrireMarque(true);
  }

  async function seConnecter(identifiants) {
    utilisateur.value = await apiUtilisateurs.connecter(identifiants);
    ecrireMarque(true);
  }

  async function seDeconnecter() {
    await apiUtilisateurs.deconnecter();
    utilisateur.value = null;
    ecrireMarque(false);
  }

  return { utilisateur, chargementUtilisateur, estGerant, chargerUtilisateurConnecte, sInscrire, seConnecter, seDeconnecter };
});