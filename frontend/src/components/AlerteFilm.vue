<script setup>
import { computed, ref, watch } from "vue";
import { useRoute, useRouter } from "vue-router";
import { creerAlerte, lireAlerte, supprimerAlerte } from "@/api/alertes";
import { usePositionStore } from "@/stores/position";
import { useUtilisateurStore } from "@/stores/utilisateur";

// filmId : le film surveillé. rayonKm : le rayon choisi sur la page (10, 25, 50 ou 100).
const props = defineProps({ filmId: { type: Number, required: true }, rayonKm: { type: Number, required: true } });

const route = useRoute();
const routeur = useRouter();
const utilisateurStore = useUtilisateurStore();
const positionStore = usePositionStore();

const alerte = ref(null); // { actif, rayon_km } ou null tant qu'on ne sait pas
const envoiEnCours = ref(false);
const messageErreur = ref("");

const estSpectateur = computed(() => utilisateurStore.utilisateur?.role === "spectateur");

// On relit l'état de l'alerte à l'ouverture, et si la personne ou le film change
watch(
  [() => props.filmId, estSpectateur],
  async () => {
    alerte.value = null;
    if (!estSpectateur.value) return;
    try {
      alerte.value = await lireAlerte(props.filmId);
    } catch {
      alerte.value = null;
    }
  },
  { immediate: true },
);

async function activer() {
  // Pas connecté : connexion d'abord, puis retour sur ce film
  if (!utilisateurStore.utilisateur) {
    routeur.push({ name: "connexion", query: { retour: route.fullPath } });
    return;
  }

  messageErreur.value = "";
  envoiEnCours.value = true;
  try {
    const position = positionStore.position;
    alerte.value = await creerAlerte(props.filmId, position.latitude, position.longitude, props.rayonKm);
  } catch (erreur) {
    messageErreur.value = erreur.message;
  } finally {
    envoiEnCours.value = false;
  }
}

async function annuler() {
  messageErreur.value = "";
  envoiEnCours.value = true;
  try {
    alerte.value = await supprimerAlerte(props.filmId);
  } catch (erreur) {
    messageErreur.value = erreur.message;
  } finally {
    envoiEnCours.value = false;
  }
}
</script>

<template>
  <!-- Un gérant ne reçoit pas d'alertes de sortie : rien à afficher -->
  <div v-if="!utilisateurStore.utilisateur || estSpectateur" class="mt-4 rounded-lg bg-barre p-4">
    <!-- Sans position, on ne sait pas « près de quoi » : on le demande d'abord -->
    <p v-if="!positionStore.position" class="text-sm text-texte-secondaire">
      Donnez votre position ou votre ville (juste au-dessus) pour être prévenu quand ce film sortira près de chez vous.
    </p>

    <template v-else-if="alerte?.actif">
      <p class="font-bold">Alerte activée</p>
      <p class="mt-1 text-sm text-texte-secondaire">
        Vous serez prévenu (cloche et e-mail) dès que ce film sera programmé à moins de {{ alerte.rayon_km }} km de {{ positionStore.nomDuLieu ?? "vous" }}.
      </p>
      <div class="mt-3 flex flex-wrap gap-3">
        <button
          v-if="alerte.rayon_km !== rayonKm"
          type="button"
          class="rounded-md bg-orange px-4 py-2 text-sm font-extrabold text-texte-sur-orange disabled:opacity-50"
          :disabled="envoiEnCours"
          @click="activer"
        >
          Passer à {{ rayonKm }} km
        </button>
        <button type="button" class="rounded-md bg-surface px-4 py-2 text-sm disabled:opacity-50" :disabled="envoiEnCours" @click="annuler">
          Annuler l'alerte
        </button>
      </div>
    </template>

    <template v-else>
      <p class="font-bold">Ce film ne passe pas encore près de chez vous ?</p>
      <p class="mt-1 text-sm text-texte-secondaire">
        On vous prévient (cloche et e-mail) dès qu'un cinéma à moins de {{ rayonKm }} km de {{ positionStore.nomDuLieu ?? "vous" }} le programme.
      </p>
      <button
        type="button"
        class="mt-3 rounded-md bg-orange px-5 py-2 font-extrabold text-texte-sur-orange disabled:opacity-50"
        :disabled="envoiEnCours"
        @click="activer"
      >
        M'avertir quand il sortira près de chez moi
      </button>
    </template>

    <p v-if="messageErreur" class="mt-3 text-sm text-orange">{{ messageErreur }}</p>
  </div>
</template>