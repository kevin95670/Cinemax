<script setup>
import { RouterLink } from "vue-router";

// Chaque lien pointe vers une vraie route (noms définis dans router/index.js).
const colonnes = [
  {
    titre: "Informations",
    liens: [
      { texte: "Mentions légales", route: "mentions-legales" },
      { texte: "Confidentialité", route: "confidentialite" },
      { texte: "Mon profil", route: "profil" },
    ],
  },
  {
    titre: "Découvrir",
    liens: [
      { texte: "Tous les films", route: "films" },
      { texte: "Tous les cinémas", route: "cinemas" },
      { texte: "Prochainement", route: "prochainement" },
    ],
  },
];
</script>

<template>
  <footer class="border-t border-orange/35 bg-gradient-to-b from-fond to-barre">
    <div class="mx-auto flex max-w-6xl flex-wrap justify-center gap-x-24 gap-y-12 px-6 pb-10 pt-16">
      <div v-for="colonne in colonnes" :key="colonne.titre" class="flex min-w-40 flex-col gap-4">
        <h2 class="mb-2 text-2xl font-semibold">{{ colonne.titre }}</h2>
        <RouterLink v-for="lien in colonne.liens" :key="lien.route" :to="{ name: lien.route }" class="text-orange hover:underline">
          {{ lien.texte }}
        </RouterLink>
      </div>
    </div>

    <div class="border-t border-orange/25 px-6 pb-10 pt-7 text-center text-sm text-texte-secondaire">
      © 2026 Cinemax · Projet de démonstration : n'y saisissez pas de vraies données.
    </div>
  </footer>
</template>