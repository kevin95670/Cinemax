<script setup>
import { computed, ref } from "vue";
import { RouterLink } from "vue-router";
import { listerFilms } from "@/api/films";
import { useUtilisateurStore } from "@/stores/utilisateur";

const utilisateurStore = useUtilisateurStore();

const tousLesFilms = ref([]);
const chargement = ref(true);

// Seulement les films ajoutés par ce gérant
const mesFilms = computed(() => tousLesFilms.value.filter((film) => film.cree_par_id === utilisateurStore.utilisateur?.id));

async function charger() {
  tousLesFilms.value = await listerFilms();
  chargement.value = false;
}
charger();

function formaterDateSortie(date) {
  return new Date(date).toLocaleDateString("fr-FR", { day: "numeric", month: "long", year: "numeric" });
}

// Un film dont la sortie est dans le futur
function estAVenir(film) {
  return new Date(film.date_sortie) > new Date();
}
</script>

<template>
  <section class="mx-auto max-w-4xl px-6 py-12">
    <RouterLink :to="{ name: 'espace-gerant' }" class="text-sm text-texte-secondaire hover:text-orange">← Mes cinémas</RouterLink>

    <div class="mt-3 flex flex-wrap items-center justify-between gap-4">
      <h1 class="text-4xl font-extrabold">Mes films</h1>
      <RouterLink :to="{ name: 'ajouter-film' }" class="rounded-md bg-orange px-4 py-2 font-extrabold text-texte-sur-orange">Ajouter un film</RouterLink>
    </div>

    <p v-if="chargement" class="mt-6 text-texte-secondaire">Chargement…</p>
    <p v-else-if="mesFilms.length === 0" class="mt-6 text-texte-secondaire">Vous n'avez pas encore ajouté de film.</p>

    <ul v-else class="mt-6 grid gap-3">
      <li v-for="film in mesFilms" :key="film.id" class="flex items-center gap-4 rounded-lg bg-surface p-4">
        <img v-if="film.affiche_chemin" :src="film.affiche_chemin" :alt="'Affiche de ' + film.titre" class="aspect-[2/3] w-16 rounded-md object-cover" />
        <div v-else class="flex aspect-[2/3] w-16 items-center justify-center rounded-md border-2 border-dashed border-barre px-1 text-center text-xs text-texte-secondaire">
          Sans affiche
        </div>

        <div class="min-w-0 flex-1">
          <RouterLink :to="{ name: 'film', params: { id: film.id } }" class="text-xl font-bold hover:text-orange">{{ film.titre }}</RouterLink>
          <p class="text-sm capitalize text-texte-secondaire">{{ film.genre }} · {{ film.duree_minutes }} min</p>
          <p class="text-sm text-texte-secondaire">
            Sortie le {{ formaterDateSortie(film.date_sortie) }}
            <span v-if="estAVenir(film)" class="ml-2 rounded-full bg-orange/15 px-2 py-0.5 text-xs text-orange">à venir</span>
          </p>
        </div>

        <RouterLink :to="{ name: 'modifier-film', params: { id: film.id } }" class="shrink-0 rounded-md bg-barre px-4 py-1.5 text-sm hover:text-orange">
          Modifier
        </RouterLink>
      </li>
    </ul>
  </section>
</template>