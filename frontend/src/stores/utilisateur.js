import { computed, ref } from "vue";
import { defineStore } from "pinia";
import * as apiUtilisateurs from "@/api/utilisateurs";

export const useUtilisateurStore = defineStore("utilisateur", () => {
  // ref : valeur réactive, l'écran se met à jour quand elle change (comme useState)
  const utilisateur = ref(null);                  // null = personne n'est connecté
  const chargementUtilisateur = ref(true);

  // computed : valeur calculée à partir d'autres, mise à jour automatiquement
  const estGerant = computed(() => utilisateur.value?.role === "gerant");

  // Au démarrage : on demande à l'API qui est connecté (grâce au cookie de session).
  async function chargerUtilisateurConnecte() {
    try {
      utilisateur.value = await apiUtilisateurs.recupererUtilisateurConnecte();
    } catch {
      utilisateur.value = null;                   // 401 = personne n'est connecté : normal
    } finally {
      chargementUtilisateur.value = false;
    }
  }

  async function sInscrire(donnees) {
    utilisateur.value = await apiUtilisateurs.inscrire(donnees);   // l'API connecte après l'inscription
  }

  async function seConnecter(identifiants) {
    utilisateur.value = await apiUtilisateurs.connecter(identifiants);
  }

  async function seDeconnecter() {
    await apiUtilisateurs.deconnecter();
    utilisateur.value = null;
  }

  return { utilisateur, chargementUtilisateur, estGerant, chargerUtilisateurConnecte, sInscrire, seConnecter, seDeconnecter };
});