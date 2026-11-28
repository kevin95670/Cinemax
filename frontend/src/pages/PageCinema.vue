<script setup>
import { computed, ref, watch } from "vue";
import { RouterLink, useRoute } from "vue-router";
import { lireCinema, listerSeancesDuCinema } from "@/api/cinemas";

const route = useRoute();

const cinema = ref(null);
const seances = ref([]);
const chargement = ref(true);
const jourChoisi = ref(null);

const LIBELLES_SERVICES = {
  "dolby-atmos": "Dolby Atmos",
  "acces-pmr": "Accès PMR",
  "salle-4dx": "Salle 4DX",
  "bar-confiserie": "Bar & confiserie",
  parking: "Parking",
};

function formaterPrix(centimes) {
  return (centimes / 100).toLocaleString("fr-FR", { style: "currency", currency: "EUR" });
}

function formaterJour(jour) {
  return new Date(jour + "T12:00:00").toLocaleDateString("fr-FR", { weekday: "short", day: "numeric", month: "short" });
}

function formaterHeure(dateHeure) {
  return new Date(dateHeure).toLocaleTimeString("fr-FR", { hour: "2-digit", minute: "2-digit" });
}

// Séances groupées par jour : { "2026-11-29": [séance, …], … }
const seancesParJour = computed(() => {
  const groupes = {};
  for (const seance of seances.value) {
    const jour = seance.date_heure.slice(0, 10);
    (groupes[jour] ??= []).push(seance);
  }
  return groupes;
});

const jours = computed(() => Object.keys(seancesParJour.value).sort());

// La programmation du jour choisi, rangée par film :
// [{ film, seances: [...] }, …]
const programmationDuJour = computed(() => {
  const parFilm = new Map();
  for (const seance of seancesParJour.value[jourChoisi.value] ?? []) {
    if (!parFilm.has(seance.film.id)) parFilm.set(seance.film.id, { film: seance.film, seances: [] });
    parFilm.get(seance.film.id).seances.push(seance);
  }
  return [...parFilm.values()];
});

async function charger() {
  chargement.value = true;
  const id = Number(route.params.id);
  try {
    cinema.value = await lireCinema(id);
    seances.value = await listerSeancesDuCinema(id);
    jourChoisi.value = jours.value[0] ?? null;
  } catch {
    // Cinéma inconnu (404) : la page affiche « Cinéma introuvable »
    cinema.value = null;
  }
  chargement.value = false;
}

watch(() => route.params.id, charger, { immediate: true });
</script>

<template>
  <section class="mx-auto max-w-6xl px-6 py-12">
    <p v-if="chargement" class="text-texte-secondaire">Chargement…</p>
    <p v-else-if="!cinema" class="text-texte-secondaire">Cinéma introuvable.</p>

    <template v-else>
      <RouterLink :to="{ name: 'cinemas' }" class="text-sm text-texte-secondaire hover:text-orange">← Tous les cinémas</RouterLink>

      <h1 class="mt-3 text-5xl font-extrabold">{{ cinema.nom }}</h1>
      <p class="mt-2 text-lg text-texte-secondaire">{{ cinema.adresse }}, {{ cinema.ville }}</p>

      <!-- Informations pratiques -->
      <div class="mt-8 grid gap-4 md:grid-cols-3">
        <div class="rounded-lg bg-surface p-5">
          <h2 class="text-sm text-texte-secondaire">Salles</h2>
          <p class="mt-1 text-2xl font-bold">{{ cinema.nombre_salles }}</p>
        </div>
        <div class="rounded-lg bg-surface p-5">
          <h2 class="text-sm text-texte-secondaire">Tarifs</h2>
          <p class="mt-1 font-bold">Plein : {{ formaterPrix(cinema.tarif_plein_centimes) }}</p>
          <p class="font-bold">Réduit : {{ formaterPrix(cinema.tarif_reduit_centimes) }}</p>
          <p class="mt-1 text-xs text-texte-secondaire">À régler à l'accueil du cinéma</p>
        </div>
        <div class="rounded-lg bg-surface p-5">
          <h2 class="text-sm text-texte-secondaire">Services</h2>
          <ul v-if="cinema.services.length" class="mt-2 flex flex-wrap gap-2">
            <li v-for="service in cinema.services" :key="service" class="rounded-full bg-barre px-3 py-1 text-xs">
              {{ LIBELLES_SERVICES[service] ?? service }}
            </li>
          </ul>
          <p v-else class="mt-1 text-texte-secondaire">Aucun service indiqué.</p>
        </div>
      </div>

      <!-- Programmation -->
      <h2 class="mt-12 mb-4 text-3xl font-extrabold">Programmation</h2>

      <p v-if="jours.length === 0" class="text-texte-secondaire">Aucune séance à venir dans ce cinéma.</p>

      <template v-else>
        <div class="mb-6 flex flex-wrap gap-2">
          <button
            v-for="jour in jours"
            :key="jour"
            type="button"
            class="rounded-full px-4 py-1.5 text-sm"
            :class="jour === jourChoisi ? 'bg-orange font-bold text-texte-sur-orange' : 'bg-surface'"
            @click="jourChoisi = jour"
          >
            {{ formaterJour(jour) }}
          </button>
        </div>

        <ul class="grid gap-4">
          <li v-for="ligne in programmationDuJour" :key="ligne.film.id" class="flex gap-4 rounded-lg bg-surface p-4">
            <RouterLink :to="{ name: 'film', params: { id: ligne.film.id } }" class="w-24 shrink-0">
              <img :src="ligne.film.affiche_chemin" :alt="'Affiche de ' + ligne.film.titre" class="aspect-[2/3] w-full rounded-md object-cover" />
            </RouterLink>

            <div>
              <RouterLink :to="{ name: 'film', params: { id: ligne.film.id } }" class="text-xl font-bold hover:text-orange">
                {{ ligne.film.titre }}
              </RouterLink>
              <p class="text-sm capitalize text-texte-secondaire">{{ ligne.film.genre }} · {{ ligne.film.duree_minutes }} min</p>

              <!-- Chaque horaire mène à la page du film, où l'on réserve -->
              <div class="mt-3 flex flex-wrap gap-2">
                <RouterLink
                  v-for="seance in ligne.seances"
                  :key="seance.id"
                  :to="{ name: 'film', params: { id: ligne.film.id } }"
                  class="rounded-md px-3 py-1.5 text-sm font-bold"
                  :class="seance.places_restantes === 0 ? 'bg-barre text-texte-secondaire line-through' : 'bg-orange text-texte-sur-orange'"
                >
                  {{ formaterHeure(seance.date_heure) }} {{ seance.version }}
                </RouterLink>
              </div>
            </div>
          </li>
        </ul>
      </template>
    </template>
  </section>
</template>