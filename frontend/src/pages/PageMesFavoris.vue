<script setup>
import { ref } from "vue";
import { RouterLink } from "vue-router";
import { listerMesFavoris, retirerFavori } from "@/api/favoris";

const films = ref([]);
const chargement = ref(true);
const messageErreur = ref("");

async function charger() {
  try {
    films.value = await listerMesFavoris();
  } catch (erreur) {
    messageErreur.value = erreur.message;
  } finally {
    chargement.value = false;
  }
}
charger();

async function retirer(film) {
  messageErreur.value = "";
  try {
    await retirerFavori(film.id);
    films.value = films.value.filter((f) => f.id !== film.id);
  } catch (erreur) {
    messageErreur.value = erreur.message;
  }
}
</script>

<template>
  <section class="mx-auto max-w-6xl px-6 py-12">
    <h1 class="text-5xl font-extrabold">Mes favoris</h1>

    <p v-if="messageErreur" class="mt-4 text-orange">{{ messageErreur }}</p>
    <p v-if="chargement" class="mt-6 text-texte-secondaire">Chargement…</p>

    <p v-else-if="films.length === 0" class="mt-6 text-texte-secondaire">
      Vous n'avez pas encore de film favori. Ouvrez la fiche d'un film et cliquez sur « Ajouter aux favoris ».
      <RouterLink :to="{ name: 'accueil' }" class="text-orange underline">Voir les films à l'affiche</RouterLink>
    </p>

    <div v-else class="mt-8 grid grid-cols-2 gap-6 md:grid-cols-4 lg:grid-cols-5">
      <div v-for="film in films" :key="film.id">
        <RouterLink :to="{ name: 'film', params: { id: film.id } }">
          <img :src="film.affiche_chemin" :alt="'Affiche de ' + film.titre" class="aspect-[2/3] w-full rounded-lg object-cover" />
          <p class="mt-2 font-bold">{{ film.titre }}</p>
          <p class="text-sm capitalize text-texte-secondaire">{{ film.genre }} · {{ film.duree_minutes }} min</p>
        </RouterLink>
        <button type="button" class="mt-2 text-sm text-texte-secondaire hover:text-orange" @click="retirer(film)">Retirer des favoris</button>
      </div>
    </div>
  </section>
</template>