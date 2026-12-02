<script setup>
import { RouterLink } from "vue-router";
</script>

<template>
  <main class="mx-auto flex max-w-3xl flex-col items-center px-6 py-24 text-center">
    <p class="text-8xl font-extrabold text-orange">404</p>
    <h1 class="mt-4 text-3xl font-bold">Cette page est introuvable</h1>
    <p class="mt-3 text-texte-secondaire">L'adresse est peut-être erronée, ou la page n'existe plus.</p>
    <div class="mt-8 flex gap-4">
      <RouterLink :to="{ name: 'accueil' }" class="rounded-full bg-orange px-6 py-3 font-semibold text-texte-sur-orange">
        Retour à l'accueil
      </RouterLink>
      <RouterLink :to="{ name: 'films' }" class="rounded-full border border-orange px-6 py-3 font-semibold text-orange">
        Voir les films
      </RouterLink>
    </div>
  </main>
</template>