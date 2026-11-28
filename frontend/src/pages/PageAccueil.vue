<script setup>
import { onMounted, ref } from "vue";
import { RouterLink } from "vue-router";
import { listerFilms } from "@/api/films";

const films = ref([]);

// onMounted : s'exécute quand la page s'affiche (équivalent de useEffect(..., []) en React)
onMounted(async () => {
  films.value = await listerFilms();
});
</script>

<template>
  <section class="mx-auto max-w-6xl px-6 py-12">
    <h1 class="text-5xl font-extrabold">À l'affiche</h1>

    <div class="mt-8 grid grid-cols-2 gap-6 md:grid-cols-4 lg:grid-cols-5">
      <RouterLink v-for="film in films" :key="film.id" :to="{ name: 'film', params: { id: film.id } }">
        <article>
          <img :src="film.affiche_chemin" :alt="'Affiche de ' + film.titre" class="aspect-[2/3] w-full rounded-lg object-cover" />
          <h2 class="mt-3 text-lg font-bold">{{ film.titre }}</h2>
          <p class="text-sm text-texte-secondaire">{{ film.genre }} · {{ film.duree_minutes }} min</p>
        </article>
      </RouterLink>
    </div>
  </section>
</template>