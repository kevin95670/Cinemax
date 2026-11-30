<script setup>
import { computed, ref, watch } from "vue";
import { useRoute, useRouter } from "vue-router";
import { creerAlertePlace, lireAlertePlace, supprimerAlertePlace } from "@/api/alertes";
import { useUtilisateurStore } from "@/stores/utilisateur";

// seanceId : une séance complète
const props = defineProps({ seanceId: { type: Number, required: true } });

const route = useRoute();
const routeur = useRouter();
const utilisateurStore = useUtilisateurStore();

const actif = ref(false);
const envoiEnCours = ref(false);
const messageErreur = ref("");

const estSpectateur = computed(() => utilisateurStore.utilisateur?.role === "spectateur");

watch(
  [() => props.seanceId, estSpectateur],
  async () => {
    actif.value = false;
    if (!estSpectateur.value) return;
    try {
      actif.value = (await lireAlertePlace(props.seanceId)).actif;
    } catch {
      actif.value = false;
    }
  },
  { immediate: true },
);

async function basculer() {
  // Pas connecté : connexion d'abord, puis retour sur le film
  if (!utilisateurStore.utilisateur) {
    routeur.push({ name: "connexion", query: { retour: route.fullPath } });
    return;
  }

  messageErreur.value = "";
  envoiEnCours.value = true;
  try {
    const reponse = actif.value ? await supprimerAlertePlace(props.seanceId) : await creerAlertePlace(props.seanceId);
    actif.value = reponse.actif;
  } catch (erreur) {
    messageErreur.value = erreur.erreurs?.seance?.[0] ?? erreur.message;
  } finally {
    envoiEnCours.value = false;
  }
}
</script>

<template>
  <!-- Un gérant ne reçoit pas d'alertes : rien à afficher -->
  <div v-if="!utilisateurStore.utilisateur || estSpectateur" class="mt-1">
    <button
      type="button"
      class="rounded-md px-3 py-1.5 text-sm disabled:opacity-50"
      :class="actif ? 'bg-barre text-orange' : 'bg-barre hover:text-orange'"
      :disabled="envoiEnCours"
      @click="basculer"
    >
      {{ actif ? "Alerte activée · annuler" : "Me prévenir si une place se libère" }}
    </button>
    <p v-if="messageErreur" class="mt-1 text-xs text-orange">{{ messageErreur }}</p>
  </div>
</template>