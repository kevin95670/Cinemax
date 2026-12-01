<script setup>
import { computed, ref, watch } from "vue";
import { useRoute, useRouter } from "vue-router";
import { useUtilisateurStore } from "@/stores/utilisateur";
import { ajouterFavori, listerMesFavoris, retirerFavori } from "@/api/favoris";

const props = defineProps({ filmId: { type: Number, required: true } });

const route = useRoute();
const routeur = useRouter();
const utilisateurStore = useUtilisateurStore();

const estFavori = ref(false);
const envoiEnCours = ref(false);

// Le cœur est pour les spectateurs, et pour les visiteurs (qui sont envoyés vers la connexion). Pas pour les gérants.
const afficher = computed(() => !utilisateurStore.utilisateur || utilisateurStore.utilisateur.role === "spectateur");

async function charger() {
  estFavori.value = false;
  if (utilisateurStore.utilisateur?.role !== "spectateur") return;

  try {
    const films = await listerMesFavoris();
    estFavori.value = films.some((film) => film.id === props.filmId);
  } catch {
    // Pas grave : le cœur reste vide
  }
}

// Recharge à l'ouverture, quand on change de film (clic sur un film similaire) et quand on se connecte
watch([() => props.filmId, () => utilisateurStore.utilisateur?.id], charger, { immediate: true });

async function basculer() {
  // Pas connecté : on envoie vers la connexion, en retenant la page du film pour y revenir
  if (!utilisateurStore.utilisateur) {
    routeur.push({ name: "connexion", query: { retour: route.fullPath } });
    return;
  }

  envoiEnCours.value = true;
  try {
    if (estFavori.value) {
      await retirerFavori(props.filmId);
      estFavori.value = false;
    } else {
      await ajouterFavori(props.filmId);
      estFavori.value = true;
    }
  } finally {
    envoiEnCours.value = false;
  }
}
</script>

<template>
  <button
    v-if="afficher"
    type="button"
    :disabled="envoiEnCours"
    :aria-pressed="estFavori"
    class="mr-2 inline-block rounded-md bg-surface px-4 py-1.5 text-sm hover:text-orange disabled:opacity-50"
    :class="estFavori ? 'text-orange' : ''"
    @click="basculer"
  >
    {{ estFavori ? "♥ Dans mes favoris" : "♡ Ajouter aux favoris" }}
  </button>
</template>