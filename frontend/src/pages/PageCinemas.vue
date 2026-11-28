<script setup>
import { onMounted, ref } from "vue";
import { RouterLink } from "vue-router";
import { listerCinemas } from "@/api/cinemas";

const cinemas = ref([]);
const chargement = ref(true);

// Les slugs enregistrés par l'API, avec leur libellé affiché
const LIBELLES_SERVICES = {
  "dolby-atmos": "Dolby Atmos",
  "acces-pmr": "Accès PMR",
  "salle-4dx": "Salle 4DX",
  "bar-confiserie": "Bar & confiserie",
  parking: "Parking",
};

// Les tarifs sont stockés en centimes (1150 → 11,50 €) pour éviter les erreurs d'arrondi
function formaterPrix(centimes) {
  return (centimes / 100).toLocaleString("fr-FR", { style: "currency", currency: "EUR" });
}

onMounted(async () => {
  cinemas.value = await listerCinemas();
  chargement.value = false;
});
</script>

<template>
  <section class="mx-auto max-w-6xl px-6 py-12">
    <h1 class="text-5xl font-extrabold">Cinémas</h1>

    <p v-if="chargement" class="mt-8 text-texte-secondaire">Chargement…</p>
    <p v-else-if="cinemas.length === 0" class="mt-8 text-texte-secondaire">Aucun cinéma pour le moment.</p>

    <div v-else class="mt-8 grid gap-6 md:grid-cols-2 lg:grid-cols-3">
      <RouterLink
        v-for="cinema in cinemas"
        :key="cinema.id"
        :to="{ name: 'cinema', params: { id: cinema.id } }"
        class="block rounded-lg bg-surface p-5 transition hover:ring-2 hover:ring-orange"
      >
        <h2 class="text-2xl font-bold">{{ cinema.nom }}</h2>
        <p class="mt-1 text-texte-secondaire">{{ cinema.adresse }}, {{ cinema.ville }}</p>
        <p class="mt-3 text-sm text-texte-secondaire">
          {{ cinema.nombre_salles }} salles · à partir de {{ formaterPrix(cinema.tarif_reduit_centimes) }}
        </p>

        <ul class="mt-4 flex flex-wrap gap-2">
          <li v-for="service in cinema.services" :key="service" class="rounded-full bg-barre px-3 py-1 text-xs">
            {{ LIBELLES_SERVICES[service] ?? service }}
          </li>
        </ul>
      </RouterLink>
    </div>
  </section>
</template>