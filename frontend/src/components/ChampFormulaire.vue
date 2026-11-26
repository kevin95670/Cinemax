<script setup>
// defineModel : permet d'écrire <ChampFormulaire v-model="email" /> à la place de
// "valeur" + "auChangement" dans React.
const valeur = defineModel();

defineProps({
  id: { type: String, required: true },
  libelle: { type: String, required: true },
  type: { type: String, default: "text" },
  erreurs: { type: Array, default: undefined },
});
</script>

<template>
  <div class="mt-5 first:mt-0">
    <label :for="id" class="block text-sm font-bold text-texte-secondaire">{{ libelle }}</label>
    <input
      :id="id"
      v-model="valeur"
      :type="type"
      class="mt-2 min-h-12 w-full rounded-lg border border-white/15 bg-fond px-4 text-white focus:border-orange focus:outline-none"
    />
    <p v-if="erreurs" class="mt-1 text-sm font-bold text-orange">{{ erreurs[0] }}</p>
  </div>
</template>