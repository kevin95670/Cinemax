<script setup>
import { RouterLink } from "vue-router";

// Les colonnes du pied de page. Chaque lien a le nom de sa route.
// « Mentions légales », « Nous contacter » et « Prochainement » pointent encore vers l'accueil :
// leurs pages arrivent aux points 7 et 8 de la liste, il suffira alors de changer le nom de la route.
const colonnes = [
  {
    titre: "Informations",
    liens: [
      { texte: "Mentions légales", route: "accueil" },
      { texte: "Nous contacter", route: "accueil" },
      { texte: "Pour les cinémas", route: "espace-gerant" },
    ],
  },
  {
    titre: "Découvrir",
    liens: [
      { texte: "Tous les films", route: "accueil" },
      { texte: "Tous les cinémas", route: "cinemas" },
      { texte: "Prochainement", route: "accueil" },
    ],
  },
];
</script>

<template>
  <footer class="border-t border-orange/35 bg-gradient-to-b from-fond to-barre">
    <div class="mx-auto flex max-w-6xl flex-wrap justify-center gap-x-24 gap-y-12 px-6 pb-10 pt-16">
      <div v-for="colonne in colonnes" :key="colonne.titre" class="flex min-w-40 flex-col gap-4">
        <h2 class="mb-2 text-2xl font-semibold">{{ colonne.titre }}</h2>
        <RouterLink v-for="lien in colonne.liens" :key="lien.texte" :to="{ name: lien.route }" class="text-orange hover:underline">
          {{ lien.texte }}
        </RouterLink>
      </div>
    </div>

    <div class="border-t border-orange/25 px-6 pb-10 pt-7 text-center text-sm text-texte-secondaire">
      © 2026 Cinemax · Projet de démonstration : n'y saisissez pas de vraies données.
    </div>
  </footer>
</template>