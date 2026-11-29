<script setup>
import { computed, ref, watch } from "vue";
import { RouterLink } from "vue-router";
import { listerCinemas } from "@/api/cinemas";
import { listerCinemasProches } from "@/api/position";
import { usePositionStore } from "@/stores/position";
import ChoixPosition from "@/components/ChoixPosition.vue";

const positionStore = usePositionStore();

const RAYONS = [10, 25, 50, 100];

const cinemas = ref([]);
const chargement = ref(true);

// Proximité : le rayon choisi (10, 25, 50, 100 ou "tous") et les cinémas proches renvoyés par l'API.
// cinemasProches vaut null tant qu'on n'a pas de position : alors on affiche tout, sans distance.
const rayon = ref(25);
const cinemasProches = ref(null);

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

function formaterDistance(km) {
  return km.toLocaleString("fr-FR", { maximumFractionDigits: 1 }) + " km";
}

// id du cinéma → distance en km (seulement pour les cinémas renvoyés par l'API)
const distances = computed(() => new Map((cinemasProches.value ?? []).map((cinema) => [cinema.id, cinema.distance_km])));

// Les cinémas montrés : tous, ou seulement ceux du rayon choisi. Avec une position, du plus proche
// au plus loin ; les cinémas dont on ne connaît pas la distance passent à la fin, par ordre alphabétique.
const cinemasAffiches = computed(() => {
  const liste = cinemasProches.value === null || rayon.value === "tous" ? cinemas.value : cinemas.value.filter((cinema) => distances.value.has(cinema.id));

  return [...liste].sort(
    (a, b) => (distances.value.get(a.id) ?? Infinity) - (distances.value.get(b.id) ?? Infinity) || a.nom.localeCompare(b.nom, "fr"),
  );
});

// Dès qu'on a une position (ou qu'elle change) ou que le rayon change, on redemande les cinémas proches.
// "tous" : on demande quand même 100 km pour avoir les distances, mais on ne filtre pas.
async function chargerProximite() {
  const position = positionStore.position;
  if (!position) {
    cinemasProches.value = null;
    return;
  }
  try {
    cinemasProches.value = await listerCinemasProches(position.latitude, position.longitude, rayon.value === "tous" ? 100 : rayon.value);
  } catch {
    cinemasProches.value = null;
  }
}
watch([() => positionStore.position, rayon], chargerProximite, { immediate: true });

// Chargement de la liste complète, une seule fois à l'ouverture de la page
async function charger() {
  cinemas.value = await listerCinemas();
  chargement.value = false;
}
charger();
</script>

<template>
  <section class="mx-auto max-w-6xl px-6 py-12">
    <h1 class="text-5xl font-extrabold">Cinémas</h1>

    <!-- Près de chez vous -->
    <div class="mt-8 rounded-lg bg-surface p-4">
      <template v-if="!positionStore.position">
        <p class="font-bold">Quels cinémas près de chez vous ?</p>
        <p class="mt-1 mb-3 text-sm text-texte-secondaire">
          Donnez votre position ou votre ville pour classer les cinémas du plus proche au plus loin. Elle ne sert qu'à calculer les distances.
        </p>
        <ChoixPosition />
      </template>

      <template v-else>
        <div class="mb-4 flex flex-wrap items-center gap-3">
          <label for="rayon" class="text-sm text-texte-secondaire">
            Autour de {{ positionStore.nomDuLieu ?? "vous" }}, dans un rayon de
          </label>
          <select id="rayon" v-model="rayon" class="rounded-md bg-fond p-2">
            <option v-for="valeur in RAYONS" :key="valeur" :value="valeur">{{ valeur }} km</option>
            <option value="tous">Tous les cinémas</option>
          </select>
        </div>

        <ChoixPosition dejaLocalise />
      </template>
    </div>

    <p v-if="chargement" class="mt-8 text-texte-secondaire">Chargement…</p>

    <p v-else-if="cinemasAffiches.length === 0" class="mt-8 text-texte-secondaire">
      <template v-if="cinemas.length === 0">Aucun cinéma pour le moment.</template>
      <template v-else>Aucun cinéma à moins de {{ rayon }} km. Essayez un rayon plus grand.</template>
    </p>

    <div v-else class="mt-8 grid gap-6 md:grid-cols-2 lg:grid-cols-3">
      <RouterLink
        v-for="cinema in cinemasAffiches"
        :key="cinema.id"
        :to="{ name: 'cinema', params: { id: cinema.id } }"
        class="block rounded-lg bg-surface p-5 transition hover:ring-2 hover:ring-orange"
      >
        <div class="flex items-start justify-between gap-3">
          <h2 class="text-2xl font-bold">{{ cinema.nom }}</h2>
          <span
            v-if="distances.has(cinema.id)"
            class="shrink-0 rounded-full bg-orange px-3 py-1 text-sm font-extrabold text-texte-sur-orange"
          >
            {{ formaterDistance(distances.get(cinema.id)) }}
          </span>
        </div>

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