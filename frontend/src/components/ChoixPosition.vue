<script setup>
import { ref } from "vue";
import { usePositionStore } from "@/stores/position";

// dejaLocalise : la personne a déjà une position, les textes parlent alors de la changer
defineProps({ dejaLocalise: { type: Boolean, default: false } });

const positionStore = usePositionStore();
const ville = ref("");

async function chercherVille() {
  const texte = ville.value.trim();
  if (!texte) return;

  await positionStore.localiserParVille(texte);
  if (!positionStore.erreur) ville.value = "";
}
</script>

<template>
  <div>
    <div class="flex flex-wrap items-center gap-3">
      <button
        type="button"
        class="rounded-md px-5 py-2 font-extrabold disabled:opacity-50"
        :class="dejaLocalise ? 'bg-barre font-normal' : 'bg-orange text-texte-sur-orange'"
        :disabled="positionStore.enCours"
        @click="positionStore.localiser()"
      >
        {{ positionStore.enCours ? "Localisation…" : dejaLocalise ? "Actualiser ma position" : "Utiliser ma position" }}
      </button>

      <span class="text-sm text-texte-secondaire">ou</span>

      <form class="flex gap-2" @submit.prevent="chercherVille">
        <label for="ville-position" class="sr-only">Votre ville</label>
        <input
          id="ville-position"
          v-model="ville"
          type="text"
          :placeholder="dejaLocalise ? 'Changer de ville' : 'Votre ville'"
          class="w-44 rounded-md bg-fond p-2"
        />
        <button type="submit" class="rounded-md bg-barre px-4 py-2 text-sm disabled:opacity-50" :disabled="positionStore.enCours">Valider</button>
      </form>
    </div>

    <p v-if="positionStore.erreur" class="mt-3 text-sm text-orange">{{ positionStore.erreur }}</p>
  </div>
</template>