<script setup>
import { computed } from "vue";
import { LIBELLES_SERVICES, MOMENTS, VERSIONS, creerFiltresVides, filtresActifs } from "@/outils/filtresSeances";

const props = defineProps({
  modelValue: { type: Object, required: true },
  avecServices: { type: Boolean, default: false },
});
const emit = defineEmits(["update:modelValue"]);

const actifs = computed(() => filtresActifs(props.modelValue));

function modifier(changement) {
  emit("update:modelValue", { ...props.modelValue, ...changement });
}

function basculerService(service) {
  const services = props.modelValue.services.includes(service)
    ? props.modelValue.services.filter((choisi) => choisi !== service)
    : [...props.modelValue.services, service];
  modifier({ services });
}

function reinitialiser() {
  emit("update:modelValue", creerFiltresVides());
}
</script>

<template>
  <div class="mb-6 rounded-lg bg-surface p-4">
    <div class="flex flex-wrap items-center gap-x-8 gap-y-3">
      <!-- Version -->
      <div role="group" aria-label="Version" class="flex flex-wrap items-center gap-2">
        <span class="text-sm text-texte-secondaire">Version</span>
        <button
          type="button"
          class="rounded-full px-4 py-1.5 text-sm"
          :class="modelValue.version === '' ? 'bg-orange font-bold text-texte-sur-orange' : 'bg-barre hover:text-orange'"
          @click="modifier({ version: '' })"
        >
          Toutes
        </button>
        <button
          v-for="version in VERSIONS"
          :key="version"
          type="button"
          class="rounded-full px-4 py-1.5 text-sm"
          :class="modelValue.version === version ? 'bg-orange font-bold text-texte-sur-orange' : 'bg-barre hover:text-orange'"
          @click="modifier({ version })"
        >
          {{ version }}
        </button>
      </div>

      <!-- Moment de la journée -->
      <div role="group" aria-label="Moment de la journée" class="flex flex-wrap items-center gap-2">
        <span class="text-sm text-texte-secondaire">Moment</span>
        <button
          type="button"
          class="rounded-full px-4 py-1.5 text-sm"
          :class="modelValue.moment === '' ? 'bg-orange font-bold text-texte-sur-orange' : 'bg-barre hover:text-orange'"
          @click="modifier({ moment: '' })"
        >
          Tous
        </button>
        <button
          v-for="moment in MOMENTS"
          :key="moment.valeur"
          type="button"
          class="rounded-full px-4 py-1.5 text-sm"
          :class="modelValue.moment === moment.valeur ? 'bg-orange font-bold text-texte-sur-orange' : 'bg-barre hover:text-orange'"
          :title="moment.precision"
          @click="modifier({ moment: moment.valeur })"
        >
          {{ moment.nom }}
        </button>
      </div>
    </div>

    <!-- Services du cinéma -->
    <div v-if="avecServices" role="group" aria-label="Services du cinéma" class="mt-3 flex flex-wrap items-center gap-2">
      <span class="text-sm text-texte-secondaire">Services</span>
      <button
        v-for="(libelle, service) in LIBELLES_SERVICES"
        :key="service"
        type="button"
        class="rounded-full px-4 py-1.5 text-sm"
        :class="modelValue.services.includes(service) ? 'bg-orange font-bold text-texte-sur-orange' : 'bg-barre hover:text-orange'"
        :aria-pressed="modelValue.services.includes(service)"
        @click="basculerService(service)"
      >
        {{ libelle }}
      </button>
    </div>

    <button v-if="actifs" type="button" class="mt-3 text-sm text-texte-secondaire underline hover:text-orange" @click="reinitialiser">
      Réinitialiser les filtres
    </button>
  </div>
</template>