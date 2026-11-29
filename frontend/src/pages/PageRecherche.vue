<script setup>
import { computed, ref, watch } from "vue";
import { RouterLink, useRoute } from "vue-router";
import { rechercherFilms } from "@/api/recherche";

const route = useRoute();

const films = ref([]);
const chargement = ref(true);

// Le texte cherché vient de l'adresse : /recherche?q=phare
const texte = computed(() => String(route.query.q ?? ""));

// watch : relance la recherche quand le texte de l'adresse change (nouvelle recherche depuis l'en-tête)
watch(
  texte,
  async (valeur) => {
    chargement.value = true;
    films.value = valeur.trim() ? await rechercherFilms(valeur) : [];
    chargement.value = false;
  },
  { immediate: true },
);
</script>

<template>
  <section class="mx-auto max-w-6xl px-6 py-12">
    <h1 class="text-4xl font-extrabold">Résultats pour « {{ texte }} »</h1>

    <p v-if="chargement" class="mt-8 text-texte-secondaire">Recherche…</p>

    <template v-else-if="films.length === 0">
      <p class="mt-8 text-texte-secondaire">Aucun film ne correspond à cette recherche.</p>
      <RouterLink :to="{ name: 'accueil' }" class="mt-3 inline-block text-orange underline">Voir tous les films à l'affiche</RouterLink>
    </template>

    <div v-else class="mt-8 grid grid-cols-2 gap-6 md:grid-cols-4 lg:grid-cols-5">
      <RouterLink v-for="film in films" :key="film.id" :to="{ name: 'film', params: { id: film.id } }">
        <article>
          <img :src="film.affiche_chemin" :alt="'Affiche de ' + film.titre" class="aspect-[2/3] w-full rounded-lg object-cover" />
          <h2 class="mt-3 text-lg font-bold">{{ film.titre }}</h2>
          <p class="text-sm capitalize text-texte-secondaire">{{ film.genre }} · {{ film.duree_minutes }} min</p>
        </article>
      </RouterLink>
    </div>
  </section>
</template>