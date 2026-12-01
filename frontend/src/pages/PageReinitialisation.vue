<script setup>
import { ref } from "vue";
import { RouterLink, useRoute } from "vue-router";
import { reinitialiserMotDePasse } from "@/api/utilisateurs";

const route = useRoute();
// Le jeton est dans l'adresse du lien : /reinitialiser-mot-de-passe?jeton=...
const jeton = String(route.query.jeton ?? "");

const nouveauMotDePasse = ref("");
const confirmation = ref("");
const erreurs = ref({});
const termine = ref(false);
const envoiEnCours = ref(false);

async function enregistrer() {
  erreurs.value = {};
  envoiEnCours.value = true;
  try {
    await reinitialiserMotDePasse({
      jeton,
      nouveau_mot_de_passe: nouveauMotDePasse.value,
      nouveau_mot_de_passe_confirmation: confirmation.value,
    });
    termine.value = true;
  } catch (erreur) {
    erreurs.value = erreur.erreurs ?? { jeton: [erreur.message] };
  } finally {
    envoiEnCours.value = false;
  }
}
</script>

<template>
  <section class="mx-auto max-w-md px-6 py-12">
    <h1 class="text-4xl font-extrabold">Nouveau mot de passe</h1>

    <div v-if="termine" class="mt-8 rounded-lg bg-surface p-6">
      <p class="font-bold">Votre mot de passe a été modifié.</p>
      <RouterLink :to="{ name: 'connexion' }" class="mt-4 inline-block rounded-full bg-orange px-6 py-3 font-bold text-texte-sur-orange">Se connecter</RouterLink>
    </div>

    <p v-else-if="!jeton" class="mt-8 text-orange">
      Ce lien est incomplet.
      <RouterLink :to="{ name: 'mot-de-passe-oublie' }" class="underline">Refaire une demande</RouterLink>
    </p>

    <form v-else class="mt-8 rounded-lg bg-surface p-6" @submit.prevent="enregistrer">
      <p v-for="message in erreurs.jeton" :key="message" class="mb-4 text-sm text-orange">
        {{ message }}
        <RouterLink :to="{ name: 'mot-de-passe-oublie' }" class="underline">Refaire une demande</RouterLink>
      </p>

      <label for="nouveau" class="block text-sm text-texte-secondaire">Nouveau mot de passe (8 caractères minimum)</label>
      <input id="nouveau" v-model="nouveauMotDePasse" type="password" autocomplete="new-password" class="mt-1 w-full rounded-md bg-fond p-3" />
      <p v-for="message in erreurs.nouveau_mot_de_passe" :key="message" class="mt-1 text-sm text-orange">{{ message }}</p>

      <label for="confirmation" class="mt-4 block text-sm text-texte-secondaire">Confirmer le mot de passe</label>
      <input id="confirmation" v-model="confirmation" type="password" autocomplete="new-password" class="mt-1 w-full rounded-md bg-fond p-3" />
      <p v-for="message in erreurs.nouveau_mot_de_passe_confirmation" :key="message" class="mt-1 text-sm text-orange">{{ message }}</p>

      <button type="submit" :disabled="envoiEnCours" class="mt-4 rounded-full bg-orange px-6 py-3 font-bold text-texte-sur-orange disabled:opacity-50">
        Enregistrer
      </button>
    </form>
  </section>
</template>