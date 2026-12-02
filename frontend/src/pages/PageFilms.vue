<script setup>
import { computed, ref, watch } from "vue";
import { RouterLink, useRoute, useRouter } from "vue-router";
import { listerCatalogue } from "@/api/catalogue";
import Pagination from "@/components/Pagination.vue";

// true pour la page « Prochainement » (voir le routeur) : seulement les films pas encore sortis
const props = defineProps({ prochainement: { type: Boolean, default: false } });

const GENRES = ["thriller", "drame", "comedie", "science-fiction", "aventure", "animation", "documentaire", "autre"];

const route = useRoute();
const routeur = useRouter();

const nomDeLaRoute = computed(() => (props.prochainement ? "prochainement" : "films"));

// La page, le genre et la recherche vivent dans l'adresse : /films?page=2&genre=drame&recherche=phare
const page = computed(() => Math.max(1, Number(route.query.page) || 1));
const genre = computed(() => String(route.query.genre ?? ""));
const recherche = computed(() => String(route.query.recherche ?? ""));

// Le champ de recherche : la recherche s'applique quand on valide le formulaire
const texteRecherche = ref(recherche.value);
watch(recherche, (valeur) => (texteRecherche.value = valeur));

const catalogue = ref(null);
const chargement = ref(true);
const messageErreur = ref("");

async function charger() {
  chargement.value = true;
  messageErreur.value = "";
  try {
    const reponse = await listerCatalogue({
      page: page.value,
      genre: genre.value,
      recherche: recherche.value,
      prochainement: props.prochainement,
    });

    // Une page qui n'existe plus (adresse modifiée à la main, genre changé) : on revient à la dernière page
    if (page.value > reponse.nombre_pages) {
      allerALaPage(reponse.nombre_pages, true);
      return;
    }
    catalogue.value = reponse;
  } catch (erreur) {
    messageErreur.value = erreur.message;
  } finally {
    chargement.value = false;
  }
}

// On recharge aussi quand on passe de « Tous les films » à « Prochainement » (même page, autre route)
watch([page, genre, recherche, () => props.prochainement], charger, { immediate: true });

// On ne garde dans l'adresse que ce qui est renseigné
function construireRequete({ page: numero, genre: choix, recherche: texte }) {
  const requete = {};
  if (numero > 1) requete.page = numero;
  if (choix) requete.genre = choix;
  if (texte) requete.recherche = texte;
  return requete;
}

function allerALaPage(numero, remplacer = false) {
  const destination = { name: nomDeLaRoute.value, query: construireRequete({ page: numero, genre: genre.value, recherche: recherche.value }) };
  remplacer ? routeur.replace(destination) : routeur.push(destination);
  window.scrollTo({ top: 0, behavior: "smooth" });
}

// Changer de genre ou de recherche ramène à la page 1
function choisirGenre(choix) {
  routeur.push({ name: nomDeLaRoute.value, query: construireRequete({ page: 1, genre: choix, recherche: recherche.value }) });
}

function lancerRecherche() {
  routeur.push({ name: nomDeLaRoute.value, query: construireRequete({ page: 1, genre: genre.value, recherche: texteRecherche.value.trim() }) });
}

function formaterDateSortie(date) {
  return new Date(date).toLocaleDateString("fr-FR", { day: "numeric", month: "long", year: "numeric" });
}
</script>

<template>
  <section class="mx-auto max-w-6xl px-6 py-12">
    <h1 class="text-4xl font-extrabold md:text-5xl">{{ prochainement ? "Prochainement" : "Tous les films" }}</h1>

    <!-- Les deux listes -->
    <div class="mt-5 flex gap-2">
      <RouterLink
        :to="{ name: 'films' }"
        class="rounded-full px-5 py-2 text-sm"
        :class="!prochainement ? 'bg-orange font-bold text-texte-sur-orange' : 'bg-surface hover:text-orange'"
      >
        Tous les films
      </RouterLink>
      <RouterLink
        :to="{ name: 'prochainement' }"
        class="rounded-full px-5 py-2 text-sm"
        :class="prochainement ? 'bg-orange font-bold text-texte-sur-orange' : 'bg-surface hover:text-orange'"
      >
        Prochainement
      </RouterLink>
    </div>

    <!-- Recherche -->
    <form class="mt-6 flex flex-wrap gap-3" @submit.prevent="lancerRecherche">
      <label for="recherche-film" class="sr-only">Rechercher un film</label>
      <input
        id="recherche-film"
        v-model="texteRecherche"
        type="search"
        placeholder="Rechercher un film par son titre"
        class="min-w-64 flex-1 rounded-md bg-surface p-3"
      />
      <button type="submit" class="rounded-full bg-orange px-6 py-3 font-bold text-texte-sur-orange">Rechercher</button>
    </form>

    <!-- Genres -->
    <div class="mt-4 flex flex-wrap gap-2">
      <button
        type="button"
        class="rounded-full px-4 py-1.5 text-sm"
        :class="genre === '' ? 'bg-orange font-bold text-texte-sur-orange' : 'bg-surface hover:text-orange'"
        @click="choisirGenre('')"
      >
        Tous
      </button>
      <button
        v-for="choix in GENRES"
        :key="choix"
        type="button"
        class="rounded-full px-4 py-1.5 text-sm capitalize"
        :class="genre === choix ? 'bg-orange font-bold text-texte-sur-orange' : 'bg-surface hover:text-orange'"
        @click="choisirGenre(choix)"
      >
        {{ choix }}
      </button>
    </div>

    <p v-if="messageErreur" class="mt-6 text-orange">{{ messageErreur }}</p>
    <p v-else-if="chargement && !catalogue" class="mt-6 text-texte-secondaire">Chargement…</p>

    <template v-else-if="catalogue">
      <p class="mt-6 text-texte-secondaire">{{ catalogue.total }} film{{ catalogue.total > 1 ? "s" : "" }}</p>

      <p v-if="catalogue.films.length === 0" class="mt-6 text-texte-secondaire">
        {{ prochainement ? "Aucun film à venir ne correspond à votre recherche." : "Aucun film ne correspond à votre recherche." }}
      </p>

      <div v-else class="mt-4 grid grid-cols-2 gap-6 md:grid-cols-4 lg:grid-cols-6" :class="chargement ? 'opacity-60' : ''">
        <RouterLink v-for="film in catalogue.films" :key="film.id" :to="{ name: 'film', params: { id: film.id } }">
          <img :src="film.affiche_chemin" :alt="'Affiche de ' + film.titre" class="aspect-[2/3] w-full rounded-lg object-cover" />
          <p class="mt-2 font-bold">{{ film.titre }}</p>
          <p class="text-sm capitalize text-texte-secondaire">{{ film.genre }} · {{ film.duree_minutes }} min</p>
          <p v-if="prochainement" class="mt-1 text-sm font-bold text-orange">Sortie le {{ formaterDateSortie(film.date_sortie) }}</p>
        </RouterLink>
      </div>

      <Pagination :page="catalogue.page" :nombre-pages="catalogue.nombre_pages" @changer="allerALaPage" />
    </template>
  </section>
</template>