<script setup>
import { computed, onMounted, ref, watch } from "vue";
import { RouterLink } from "vue-router";
import { listerFilms } from "@/api/films";
import { listerCinemasProches } from "@/api/position";
import { usePositionStore } from "@/stores/position";
import ChoixPosition from "@/components/ChoixPosition.vue";

const positionStore = usePositionStore();

const films = ref([]);
const chargement = ref(true);
const genreChoisi = ref("");

// Les cinémas autour de la personne (null tant qu'on n'a pas de position)
const RAYON_ACCUEIL_KM = 25;
const NOMBRE_CINEMAS_ACCUEIL = 3;
const cinemasProches = ref(null);

// Combien de films « Prochainement » sur l'accueil (les autres sont sur la page Prochainement)
const NOMBRE_PROCHAINEMENT_ACCUEIL = 5;

// onMounted : s'exécute quand la page s'affiche (équivalent de useEffect(..., []) en React)
onMounted(async () => {
  films.value = await listerFilms();
  chargement.value = false;
});

// Les genres proposés : ceux qui existent vraiment dans les films, sans doublon, par ordre alphabétique.
// Set : une liste sans doublons.
const genres = computed(() => [...new Set(films.value.map((film) => film.genre))].sort((a, b) => a.localeCompare(b, "fr")));

// Le filtre se fait ici, sur les films déjà chargés : pas besoin de redemander à l'API
const filmsDuGenre = computed(() => (genreChoisi.value ? films.value.filter((film) => film.genre === genreChoisi.value) : films.value));

// Aujourd'hui au format AAAA-MM-JJ (date locale), pour comparer avec la date de sortie des films
function dateDuJour() {
  return new Date().toLocaleDateString("sv-SE");
}

// À l'affiche : les films déjà sortis (ou qui sortent aujourd'hui)
const filmsAffiches = computed(() => filmsDuGenre.value.filter((film) => film.date_sortie.slice(0, 10) <= dateDuJour()));

// Prochainement : les films pas encore sortis, du plus proche au plus lointain
const filmsProchainement = computed(() =>
  filmsDuGenre.value
    .filter((film) => film.date_sortie.slice(0, 10) > dateDuJour())
    .sort((a, b) => a.date_sortie.localeCompare(b.date_sortie) || a.titre.localeCompare(b.titre, "fr"))
    .slice(0, NOMBRE_PROCHAINEMENT_ACCUEIL),
);

function formaterDateSortie(date) {
  return new Date(date).toLocaleDateString("fr-FR", { day: "numeric", month: "long", year: "numeric" });
}

function formaterDistance(km) {
  return km.toLocaleString("fr-FR", { maximumFractionDigits: 1 }) + " km";
}

// Dès qu'on a une position (ou qu'elle change), on cherche les cinémas autour
async function chargerCinemasProches() {
  const position = positionStore.position;
  if (!position) {
    cinemasProches.value = null;
    return;
  }
  try {
    const cinemas = await listerCinemasProches(position.latitude, position.longitude, RAYON_ACCUEIL_KM);
    cinemasProches.value = cinemas.slice(0, NOMBRE_CINEMAS_ACCUEIL);
  } catch {
    cinemasProches.value = null;
  }
}
watch(() => positionStore.position, chargerCinemasProches, { immediate: true });
</script>

<template>
  <section class="mx-auto max-w-6xl px-6 py-12">
    <h1 class="text-5xl font-extrabold">À l'affiche</h1>

    <!-- Filtre par genre -->
    <div v-if="genres.length > 1" class="mt-6 flex flex-wrap gap-2" role="group" aria-label="Filtrer par genre">
      <button
        type="button"
        class="rounded-full px-4 py-1.5 text-sm"
        :class="genreChoisi === '' ? 'bg-orange font-bold text-texte-sur-orange' : 'bg-surface hover:bg-barre'"
        @click="genreChoisi = ''"
      >
        Tous
      </button>
      <button
        v-for="genre in genres"
        :key="genre"
        type="button"
        class="rounded-full px-4 py-1.5 text-sm capitalize"
        :class="genreChoisi === genre ? 'bg-orange font-bold text-texte-sur-orange' : 'bg-surface hover:bg-barre'"
        @click="genreChoisi = genre"
      >
        {{ genre }}
      </button>
    </div>

    <p v-if="chargement" class="mt-8 text-texte-secondaire">Chargement…</p>

    <template v-else>
      <p v-if="filmsAffiches.length === 0" class="mt-8 text-texte-secondaire">Aucun film à l'affiche dans ce genre pour le moment.</p>

      <div v-else class="mt-8 grid grid-cols-2 gap-6 md:grid-cols-4 lg:grid-cols-5">
        <RouterLink v-for="film in filmsAffiches" :key="film.id" :to="{ name: 'film', params: { id: film.id } }">
          <article>
            <img :src="film.affiche_chemin" :alt="'Affiche de ' + film.titre" class="aspect-[2/3] w-full rounded-lg object-cover" />
            <h2 class="mt-3 text-lg font-bold">{{ film.titre }}</h2>
            <p class="text-sm capitalize text-texte-secondaire">{{ film.genre }} · {{ film.duree_minutes }} min</p>
          </article>
        </RouterLink>
      </div>

      <!-- Prochainement -->
      <div v-if="filmsProchainement.length" class="mt-14">
        <div class="flex items-end justify-between gap-4">
          <h2 class="text-3xl font-extrabold">Prochainement</h2>
          <RouterLink :to="{ name: 'prochainement' }" class="text-orange hover:underline">Voir tout</RouterLink>
        </div>

        <div class="mt-6 grid grid-cols-2 gap-6 md:grid-cols-4 lg:grid-cols-5">
          <RouterLink v-for="film in filmsProchainement" :key="film.id" :to="{ name: 'film', params: { id: film.id } }">
            <article>
              <img :src="film.affiche_chemin" :alt="'Affiche de ' + film.titre" class="aspect-[2/3] w-full rounded-lg object-cover" />
              <h3 class="mt-3 text-lg font-bold">{{ film.titre }}</h3>
              <p class="text-sm capitalize text-texte-secondaire">{{ film.genre }} · {{ film.duree_minutes }} min</p>
              <p class="mt-1 text-sm font-bold text-orange">Sortie le {{ formaterDateSortie(film.date_sortie) }}</p>
            </article>
          </RouterLink>
        </div>
      </div>
    </template>

    <!-- Cinémas près de chez vous -->
    <div class="mt-14">
      <div class="flex items-end justify-between gap-4">
        <h2 class="text-3xl font-extrabold">Cinémas près de chez vous</h2>
        <RouterLink :to="{ name: 'cinemas' }" class="text-orange hover:underline">Tous les cinémas</RouterLink>
      </div>

      <div v-if="!positionStore.position" class="mt-4 rounded-lg bg-surface p-4">
        <p class="mb-3 text-sm text-texte-secondaire">
          Donnez votre position ou votre ville pour voir les cinémas autour de vous. Elle ne sert qu'à calculer les distances.
        </p>
        <ChoixPosition />
      </div>

      <template v-else-if="cinemasProches !== null">
        <p v-if="cinemasProches.length === 0" class="mt-4 text-texte-secondaire">
          Aucun cinéma à moins de {{ RAYON_ACCUEIL_KM }} km de {{ positionStore.nomDuLieu ?? "vous" }}.
          <RouterLink :to="{ name: 'cinemas' }" class="text-orange underline">Voir tous les cinémas</RouterLink>
        </p>

        <div v-else class="mt-4 grid gap-6 md:grid-cols-3">
          <RouterLink
            v-for="cinema in cinemasProches"
            :key="cinema.id"
            :to="{ name: 'cinema', params: { id: cinema.id } }"
            class="block rounded-lg bg-surface p-5 transition hover:ring-2 hover:ring-orange"
          >
            <div class="flex items-start justify-between gap-3">
              <h3 class="text-xl font-bold">{{ cinema.nom }}</h3>
              <span class="shrink-0 rounded-full bg-orange px-3 py-1 text-sm font-extrabold text-texte-sur-orange">
                {{ formaterDistance(cinema.distance_km) }}
              </span>
            </div>
            <p class="mt-1 text-texte-secondaire">{{ cinema.adresse }}, {{ cinema.ville }}</p>
          </RouterLink>
        </div>
      </template>
    </div>
  </section>
</template>