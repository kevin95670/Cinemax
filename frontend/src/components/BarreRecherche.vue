<script setup>
import { onMounted, onUnmounted, ref, watch } from "vue";
import { RouterLink, useRoute, useRouter } from "vue-router";
import { rechercherFilms } from "@/api/recherche";

const routeur = useRouter();
const route = useRoute();

const texte = ref("");
const suggestions = ref([]);
const ouvert = ref(false);
const conteneur = ref(null);

let minuteur = null;
let numeroRequete = 0;

// À chaque frappe : on attend 250 ms sans nouvelle frappe avant d'interroger l'API (anti-rebond),
// sinon chaque lettre enverrait une requête.
watch(texte, (valeur) => {
  clearTimeout(minuteur);
  const recherche = valeur.trim();

  if (recherche.length < 2) {
    numeroRequete++;
    suggestions.value = [];
    ouvert.value = false;
    return;
  }

  minuteur = setTimeout(async () => {
    const numero = ++numeroRequete;
    try {
      const films = await rechercherFilms(recherche);
      // Si une recherche plus récente est partie entre-temps, cette réponse est périmée : on l'ignore
      if (numero !== numeroRequete) return;
      suggestions.value = films.slice(0, 5);
      ouvert.value = true;
    } catch {
      suggestions.value = [];
    }
  }, 250);
});

// Entrée : un seul film correspond → on va directement sur sa page ; sinon, page de résultats
async function valider() {
  const recherche = texte.value.trim();
  if (!recherche) return;

  clearTimeout(minuteur);
  numeroRequete++;
  ouvert.value = false;

  const films = await rechercherFilms(recherche);

  if (films.length === 1) {
    routeur.push({ name: "film", params: { id: films[0].id } });
  } else {
    routeur.push({ name: "recherche", query: { q: recherche } });
  }
}

function choisir() {
  texte.value = "";
  ouvert.value = false;
}

// Même principe que le menu de l'avatar : clic ailleurs, Échap ou changement de page ferment la liste
function fermerSiClicDehors(evenement) {
  if (conteneur.value && !conteneur.value.contains(evenement.target)) ouvert.value = false;
}
function fermerAvecEchap(evenement) {
  if (evenement.key === "Escape") ouvert.value = false;
}

onMounted(() => {
  document.addEventListener("click", fermerSiClicDehors);
  document.addEventListener("keydown", fermerAvecEchap);
});
onUnmounted(() => {
  document.removeEventListener("click", fermerSiClicDehors);
  document.removeEventListener("keydown", fermerAvecEchap);
  clearTimeout(minuteur);
});

watch(() => route.fullPath, () => (ouvert.value = false));
</script>

<template>
  <div ref="conteneur" class="relative">
    <form role="search" @submit.prevent="valider">
      <label for="recherche-film" class="sr-only">Rechercher un film</label>
      <svg class="pointer-events-none absolute top-1/2 left-4 size-5 -translate-y-1/2 text-texte-secondaire" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
        <circle cx="11" cy="11" r="7" />
        <path d="m20 20-3.5-3.5" stroke-linecap="round" />
      </svg>
      <input
        id="recherche-film"
        v-model="texte"
        type="search"
        autocomplete="off"
        placeholder="Rechercher un film…"
        class="w-full rounded-full border border-white/20 bg-fond py-2.5 pr-4 pl-11 text-base placeholder:text-texte-secondaire focus:border-orange focus:outline-none"
        @focus="ouvert = suggestions.length > 0"
      />
    </form>

    <!-- Les suggestions flottent sous la barre (absolute) sans changer la taille de l'en-tête -->
    <div
      v-if="ouvert"
      class="absolute top-full right-0 left-0 z-50 mt-2 overflow-hidden rounded-xl border border-orange bg-surface shadow-2xl shadow-black/60"
    >
      <RouterLink
        v-for="film in suggestions"
        :key="film.id"
        :to="{ name: 'film', params: { id: film.id } }"
        class="group flex items-center gap-3 px-3 py-2 hover:bg-orange hover:text-texte-sur-orange"
        @click="choisir"
      >
        <img :src="film.affiche_chemin" alt="" class="aspect-[2/3] w-9 rounded object-cover" />
        <span>
          <span class="block font-bold">{{ film.titre }}</span>
          <span class="block text-sm capitalize text-texte-secondaire group-hover:text-texte-sur-orange">{{ film.genre }} · {{ film.duree_minutes }} min</span>
        </span>
      </RouterLink>

      <button
        type="button"
        class="block w-full border-t border-white/10 px-4 py-2.5 text-left text-sm text-texte-secondaire hover:bg-orange hover:text-texte-sur-orange"
        @click="valider"
      >
        Voir tous les résultats
      </button>
    </div>
  </div>
</template>