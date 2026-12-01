<script setup>
import { ref, watch } from "vue";
import { RouterLink } from "vue-router";
import { lireStatistiques, listerMesCinemas } from "@/api/gerant";

const PERIODES = [
  { jours: 7, nom: "7 jours" },
  { jours: 30, nom: "30 jours" },
  { jours: 90, nom: "90 jours" },
];

const periode = ref(30);
const cinemaId = ref("");
const cinemas = ref([]);
const statistiques = ref(null);
const chargement = ref(true);
const messageErreur = ref("");

listerMesCinemas().then((liste) => (cinemas.value = liste));

async function charger() {
  chargement.value = true;
  messageErreur.value = "";
  try {
    statistiques.value = await lireStatistiques(periode.value, cinemaId.value);
  } catch (erreur) {
    messageErreur.value = erreur.message;
  } finally {
    chargement.value = false;
  }
}

// On recharge dès qu'on change la période ou le cinéma
watch([periode, cinemaId], charger, { immediate: true });

// 46.7 → "46,7 %" ; null (rien à comparer) → "—"
function formaterTaux(taux) {
  return taux === null ? "—" : taux.toLocaleString("fr-FR", { maximumFractionDigits: 1 }) + " %";
}
</script>

<template>
  <section class="mx-auto max-w-5xl px-6 py-12">
    <RouterLink :to="{ name: 'espace-gerant' }" class="text-sm text-texte-secondaire hover:text-orange">← Mes cinémas</RouterLink>

    <h1 class="mt-3 text-4xl font-extrabold">Statistiques</h1>

    <div class="mt-6 flex flex-wrap items-center gap-4">
      <div>
        <label for="cinema" class="block text-sm text-texte-secondaire">Cinéma</label>
        <select id="cinema" v-model="cinemaId" class="mt-1 rounded-md bg-surface p-2">
          <option value="">Tous mes cinémas</option>
          <option v-for="cinema in cinemas" :key="cinema.id" :value="cinema.id">{{ cinema.nom }}</option>
        </select>
      </div>

      <div>
        <p class="text-sm text-texte-secondaire">Période passée</p>
        <div class="mt-1 flex gap-2">
          <button
            v-for="choix in PERIODES"
            :key="choix.jours"
            type="button"
            class="rounded-full px-4 py-2 text-sm"
            :class="periode === choix.jours ? 'bg-orange font-bold text-texte-sur-orange' : 'bg-surface'"
            @click="periode = choix.jours"
          >
            {{ choix.nom }}
          </button>
        </div>
      </div>
    </div>

    <p v-if="messageErreur" class="mt-6 text-orange">{{ messageErreur }}</p>
    <p v-else-if="chargement && !statistiques" class="mt-6 text-texte-secondaire">Chargement…</p>

    <template v-else-if="statistiques">
      <!-- Le passé -->
      <h2 class="mt-10 mb-4 text-2xl font-extrabold">Les {{ statistiques.periode_jours }} derniers jours</h2>

      <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
        <div class="rounded-lg bg-surface p-5">
          <p class="text-sm text-texte-secondaire">Taux de remplissage</p>
          <p class="mt-1 text-3xl font-extrabold text-orange">{{ formaterTaux(statistiques.passe.taux_remplissage) }}</p>
        </div>
        <div class="rounded-lg bg-surface p-5">
          <p class="text-sm text-texte-secondaire">Places réservées</p>
          <p class="mt-1 text-3xl font-extrabold">{{ statistiques.passe.reservees }}</p>
          <p class="text-sm text-texte-secondaire">sur {{ statistiques.passe.places }} places · {{ statistiques.passe.seances }} séances</p>
        </div>
        <div class="rounded-lg bg-surface p-5">
          <p class="text-sm text-texte-secondaire">Taux de présence</p>
          <p class="mt-1 text-3xl font-extrabold">{{ formaterTaux(statistiques.passe.taux_presence) }}</p>
          <p class="text-sm text-texte-secondaire">{{ statistiques.passe.venues }} place(s) pointée(s) à l'accueil</p>
        </div>
        <div class="rounded-lg bg-surface p-5">
          <p class="text-sm text-texte-secondaire">Annulations</p>
          <p class="mt-1 text-3xl font-extrabold">{{ statistiques.passe.annulations }}</p>
        </div>
      </div>

      <p v-if="statistiques.passe.par_film.length === 0" class="mt-6 text-texte-secondaire">Aucune séance sur cette période.</p>
      <ul v-else class="mt-6 grid gap-3">
        <li v-for="film in statistiques.passe.par_film" :key="film.film_id" class="rounded-lg bg-surface p-4">
          <div class="flex items-baseline justify-between gap-4">
            <p class="font-bold">{{ film.titre }}</p>
            <p class="text-sm text-texte-secondaire">{{ film.reservees }} / {{ film.places }} places · {{ film.seances }} séance(s)</p>
          </div>
          <div class="mt-2 flex items-center gap-3">
            <div class="h-3 flex-1 overflow-hidden rounded-full bg-barre">
              <div class="h-full rounded-full bg-orange" :style="{ width: (film.taux_remplissage ?? 0) + '%' }"></div>
            </div>
            <span class="w-16 text-right text-sm font-bold">{{ formaterTaux(film.taux_remplissage) }}</span>
          </div>
        </li>
      </ul>

      <!-- Les 7 prochains jours -->
      <h2 class="mt-12 mb-4 text-2xl font-extrabold">Les 7 prochains jours</h2>

      <div class="grid gap-4 sm:grid-cols-3">
        <div class="rounded-lg bg-surface p-5">
          <p class="text-sm text-texte-secondaire">Remplissage actuel</p>
          <p class="mt-1 text-3xl font-extrabold text-orange">{{ formaterTaux(statistiques.a_venir.taux_remplissage) }}</p>
        </div>
        <div class="rounded-lg bg-surface p-5">
          <p class="text-sm text-texte-secondaire">Places réservées</p>
          <p class="mt-1 text-3xl font-extrabold">{{ statistiques.a_venir.reservees }}</p>
          <p class="text-sm text-texte-secondaire">sur {{ statistiques.a_venir.places }} places</p>
        </div>
        <div class="rounded-lg bg-surface p-5">
          <p class="text-sm text-texte-secondaire">Séances programmées</p>
          <p class="mt-1 text-3xl font-extrabold">{{ statistiques.a_venir.seances }}</p>
        </div>
      </div>

      <ul v-if="statistiques.a_venir.par_film.length" class="mt-6 grid gap-3">
        <li v-for="film in statistiques.a_venir.par_film" :key="film.film_id" class="rounded-lg bg-surface p-4">
          <div class="flex items-baseline justify-between gap-4">
            <p class="font-bold">{{ film.titre }}</p>
            <p class="text-sm text-texte-secondaire">{{ film.reservees }} / {{ film.places }} places · {{ film.seances }} séance(s)</p>
          </div>
          <div class="mt-2 flex items-center gap-3">
            <div class="h-3 flex-1 overflow-hidden rounded-full bg-barre">
              <div class="h-full rounded-full bg-orange" :style="{ width: (film.taux_remplissage ?? 0) + '%' }"></div>
            </div>
            <span class="w-16 text-right text-sm font-bold">{{ formaterTaux(film.taux_remplissage) }}</span>
          </div>
        </li>
      </ul>
    </template>
  </section>
</template>