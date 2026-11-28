<script setup>
import { onMounted, ref } from "vue";
import { RouterLink, useRouter } from "vue-router";
import { listerMesCinemas } from "@/api/gerant";
import FormulaireCinema from "@/components/FormulaireCinema.vue";

const routeur = useRouter();

const cinemas = ref([]);
const chargement = ref(true);
const creationOuverte = ref(false);

onMounted(async () => {
  cinemas.value = await listerMesCinemas();
  chargement.value = false;
});

// Après la création, on va directement sur la page de gestion du nouveau cinéma
function apresCreation(cinema) {
  routeur.push({ name: "gerer-cinema", params: { id: cinema.id } });
}
</script>

<template>
  <section class="mx-auto max-w-6xl px-6 py-12">
    <div class="flex items-center justify-between gap-4">
      <h1 class="text-5xl font-extrabold">Mes cinémas</h1>
      <button
        v-if="cinemas.length > 0"
        type="button"
        class="rounded-md bg-orange px-5 py-2 font-extrabold text-texte-sur-orange"
        @click="creationOuverte = !creationOuverte"
      >
        {{ creationOuverte ? "Fermer" : "Ajouter un cinéma" }}
      </button>
    </div>

    <p v-if="chargement" class="mt-8 text-texte-secondaire">Chargement…</p>

    <template v-else>
      <p v-if="cinemas.length === 0" class="mt-4 mb-6 text-texte-secondaire">
        Vous n'avez pas encore de cinéma. Renseignez le premier : il apparaîtra ensuite dans la liste publique des cinémas.
      </p>

      <div v-if="creationOuverte || cinemas.length === 0" class="mt-6">
        <FormulaireCinema @enregistre="apresCreation" />
      </div>

      <ul class="mt-8 grid gap-4">
        <li v-for="cinema in cinemas" :key="cinema.id" class="flex items-center justify-between gap-4 rounded-lg bg-surface p-5">
          <div>
            <h2 class="text-2xl font-bold">{{ cinema.nom }}</h2>
            <p class="text-texte-secondaire">{{ cinema.adresse }}, {{ cinema.ville }} · {{ cinema.nombre_salles }} salles</p>
          </div>
          <div class="flex shrink-0 gap-2">
            <RouterLink :to="{ name: 'cinema', params: { id: cinema.id } }" class="rounded-md bg-barre px-4 py-2 text-sm">Page publique</RouterLink>
            <RouterLink
              :to="{ name: 'gerer-cinema', params: { id: cinema.id } }"
              class="rounded-md bg-orange px-5 py-2 text-sm font-extrabold text-texte-sur-orange"
            >
              Gérer
            </RouterLink>
          </div>
        </li>
      </ul>
    </template>
  </section>
</template>