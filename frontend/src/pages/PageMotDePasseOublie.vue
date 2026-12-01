<script setup>
import { ref } from "vue";
import { RouterLink } from "vue-router";
import { demanderReinitialisation } from "@/api/utilisateurs";

const email = ref("");
const erreurs = ref({});
const messageConfirmation = ref("");
const envoiEnCours = ref(false);

async function envoyer() {
  erreurs.value = {};
  messageConfirmation.value = "";
  envoiEnCours.value = true;
  try {
    const reponse = await demanderReinitialisation(email.value);
    messageConfirmation.value = reponse.message;
  } catch (erreur) {
    erreurs.value = erreur.erreurs ?? { email: [erreur.message] };
  } finally {
    envoiEnCours.value = false;
  }
}
</script>

<template>
  <section class="mx-auto max-w-md px-6 py-12">
    <h1 class="text-4xl font-extrabold">Mot de passe oublié</h1>
    <p class="mt-3 text-texte-secondaire">Indiquez votre adresse e-mail : nous vous envoyons un lien pour choisir un nouveau mot de passe.</p>

    <form class="mt-8 rounded-lg bg-surface p-6" @submit.prevent="envoyer">
      <label for="email" class="block text-sm text-texte-secondaire">Adresse e-mail</label>
      <input id="email" v-model="email" type="email" autocomplete="email" class="mt-1 w-full rounded-md bg-fond p-3" />
      <p v-for="message in erreurs.email" :key="message" class="mt-1 text-sm text-orange">{{ message }}</p>

      <p v-if="messageConfirmation" class="mt-4 text-sm text-orange">{{ messageConfirmation }}</p>

      <button type="submit" :disabled="envoiEnCours" class="mt-4 rounded-full bg-orange px-6 py-3 font-bold text-texte-sur-orange disabled:opacity-50">
        Envoyer le lien
      </button>
    </form>

    <RouterLink :to="{ name: 'connexion' }" class="mt-6 inline-block text-sm text-texte-secondaire hover:text-orange">← Retour à la connexion</RouterLink>
  </section>
</template>