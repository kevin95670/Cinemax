import { computed, ref } from "vue";
import { defineStore } from "pinia";
import { enregistrerPosition, localiserVille } from "@/api/position";
import { useUtilisateurStore } from "./utilisateur";

const CLE_SESSION = "cinemax_position";

// sessionStorage : la position survit au rechargement de la page, mais pas à la fermeture de l'onglet.
// try/catch : certains navigateurs refusent le stockage (navigation privée stricte).
function lireSession() {
  try {
    return JSON.parse(sessionStorage.getItem(CLE_SESSION));
  } catch {
    return null;
  }
}

export const usePositionStore = defineStore("position", () => {
  const utilisateurStore = useUtilisateurStore();

  const positionLocale = ref(lireSession());
  const erreur = ref("");
  const enCours = ref(false);

  // La position utilisée : celle qu'on vient de donner (GPS ou ville), sinon celle
  // enregistrée sur le compte, sinon aucune (null).
  const position = computed(() => {
    if (positionLocale.value) return positionLocale.value;

    const utilisateur = utilisateurStore.utilisateur;
    if (utilisateur?.latitude != null && utilisateur?.longitude != null) {
      return { latitude: utilisateur.latitude, longitude: utilisateur.longitude, ville: utilisateur.ville ?? null };
    }
    return null;
  });

  // Le nom du lieu s'il est connu (« Lyon »), pour l'afficher ; null avec le GPS
  const nomDuLieu = computed(() => position.value?.ville ?? null);

  // Retient une nouvelle position : en mémoire, dans l'onglet, et sur le compte si on est connecté.
  async function definirPosition(nouvelle) {
    positionLocale.value = nouvelle;
    try {
      sessionStorage.setItem(CLE_SESSION, JSON.stringify(nouvelle));
    } catch {
      // pas grave : la position reste en mémoire pour cette visite
    }

    // Si l'enregistrement sur le compte échoue, la recherche marche quand même
    if (utilisateurStore.utilisateur) {
      try {
        await enregistrerPosition(nouvelle.latitude, nouvelle.longitude, nouvelle.ville);
      } catch {
        // ignoré
      }
    }
  }

  // Demande la position au navigateur (le navigateur affiche sa propre fenêtre d'autorisation)
  function localiser() {
    erreur.value = "";

    if (!navigator.geolocation) {
      erreur.value = "Votre navigateur ne sait pas donner votre position. Entrez plutôt votre ville.";
      return Promise.resolve();
    }

    enCours.value = true;

    return new Promise((resolve) => {
      navigator.geolocation.getCurrentPosition(
        async (retour) => {
          // Arrondi à 4 décimales (≈ 10 m) : inutile d'être plus précis pour des cinémas
          await definirPosition({
            latitude: Math.round(retour.coords.latitude * 10000) / 10000,
            longitude: Math.round(retour.coords.longitude * 10000) / 10000,
            ville: null,
          });
          enCours.value = false;
          resolve();
        },
        (probleme) => {
          erreur.value =
            probleme.code === 1
              ? "Vous avez refusé la localisation. Autorisez-la dans votre navigateur, ou entrez votre ville."
              : "Votre position n'a pas pu être trouvée. Réessayez, ou entrez votre ville.";
          enCours.value = false;
          resolve();
        },
        { timeout: 10000 },
      );
    });
  }

  // Donne sa position en tapant sa ville
  async function localiserParVille(texte) {
    erreur.value = "";
    enCours.value = true;

    try {
      const lieu = await localiserVille(texte);
      await definirPosition({ latitude: lieu.latitude, longitude: lieu.longitude, ville: lieu.ville });
    } catch (probleme) {
      erreur.value = probleme.statut === 404 ? "Cette ville n'a pas été trouvée. Vérifiez l'orthographe." : probleme.message;
    } finally {
      enCours.value = false;
    }
  }

  return { position, nomDuLieu, erreur, enCours, localiser, localiserParVille };
});