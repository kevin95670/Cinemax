<script setup>
import { RouterView } from "vue-router";
import EnTete from "@/components/EnTete.vue";
import PiedDePage from "@/components/PiedDePage.vue";
</script>

<template>
  <!-- Colonne sur toute la hauteur : l'en-tête en haut, le pied de page en bas,
       et "flex-1" fait grandir le contenu pour pousser le pied de page vers le bas. -->
  <div class="flex min-h-screen flex-col bg-fond font-sans text-white">
    <EnTete />

    <main class="flex-1">
      <!-- RouterView : la page correspondant à l'adresse s'affiche ici -->
      <RouterView />
    </main>

    <PiedDePage />
  </div>
</template>