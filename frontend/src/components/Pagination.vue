<script setup>
import { computed } from "vue";

const props = defineProps({
  page: { type: Number, required: true },
  nombrePages: { type: Number, required: true },
});
const emit = defineEmits(["changer"]);

// Les numéros affichés : la première page, la dernière, et celle en cours avec ses voisines.
// Un « … » remplace les trous : 1 … 4 5 6 … 12
const numeros = computed(() => {
  const voulus = new Set([1, props.nombrePages, props.page - 1, props.page, props.page + 1]);
  const tries = [...voulus].filter((numero) => numero >= 1 && numero <= props.nombrePages).sort((a, b) => a - b);

  const resultat = [];
  let precedent = 0;
  for (const numero of tries) {
    if (numero - precedent > 1) resultat.push("…");
    resultat.push(numero);
    precedent = numero;
  }
  return resultat;
});
</script>

<template>
  <nav v-if="nombrePages > 1" class="mt-10 flex flex-wrap items-center justify-center gap-2" aria-label="Pagination">
    <button
      type="button"
      class="rounded-md bg-surface px-4 py-2 text-sm disabled:opacity-40"
      :disabled="page <= 1"
      @click="emit('changer', page - 1)"
    >
      ← Précédent
    </button>

    <template v-for="(numero, position) in numeros" :key="position">
      <span v-if="numero === '…'" class="px-2 text-texte-secondaire">…</span>
      <button
        v-else
        type="button"
        class="min-w-10 rounded-md px-3 py-2 text-sm"
        :class="numero === page ? 'bg-orange font-extrabold text-texte-sur-orange' : 'bg-surface hover:text-orange'"
        :aria-current="numero === page ? 'page' : undefined"
        @click="emit('changer', numero)"
      >
        {{ numero }}
      </button>
    </template>

    <button
      type="button"
      class="rounded-md bg-surface px-4 py-2 text-sm disabled:opacity-40"
      :disabled="page >= nombrePages"
      @click="emit('changer', page + 1)"
    >
      Suivant →
    </button>
  </nav>
</template>