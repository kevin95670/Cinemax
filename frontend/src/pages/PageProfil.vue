<script setup>
import { computed } from "vue";
import { useUtilisateurStore } from "@/stores/utilisateur";

const utilisateurStore = useUtilisateurStore();
const utilisateur = computed(() => utilisateurStore.utilisateur);
</script>

<template>
  <section class="mx-auto max-w-3xl px-6 py-12">
    <h1 class="text-5xl font-extrabold">Mon profil</h1>

    <dl v-if="utilisateur" class="mt-8 grid grid-cols-[auto_1fr] gap-x-8 gap-y-3 rounded-lg bg-surface p-6">
      <dt class="text-texte-secondaire">Nom</dt>
      <dd class="font-bold">{{ utilisateur.nom }}</dd>

      <dt class="text-texte-secondaire">E-mail</dt>
      <dd class="font-bold">{{ utilisateur.email }}</dd>

      <dt class="text-texte-secondaire">Type de compte</dt>
      <dd class="font-bold">{{ utilisateur.role === "gerant" ? "Gérant de cinéma" : "Spectateur" }}</dd>

      <template v-if="utilisateur.ville">
        <dt class="text-texte-secondaire">Ville</dt>
        <dd class="font-bold">{{ utilisateur.ville }}</dd>
      </template>
    </dl>

    <p class="mt-4 text-sm text-texte-secondaire">La modification du profil et le choix de votre position pour « Près de moi » viendront plus tard.</p>
  </section>
</template>