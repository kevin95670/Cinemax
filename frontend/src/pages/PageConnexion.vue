<script setup>
import { reactive, ref } from "vue";
import { RouterLink, useRoute, useRouter } from "vue-router";
import ChampFormulaire from "@/components/ChampFormulaire.vue";
import { adresseDeRetour } from "@/outils/adresseRetour";
import { useUtilisateurStore } from "@/stores/utilisateur";

const utilisateurStore = useUtilisateurStore();
const routeur = useRouter();
const route = useRoute();

// reactive : comme ref, mais pour un objet entier ; on écrit formulaire.email (sans .value)
const formulaire = reactive({ email: "", mot_de_passe: "" });
const erreurs = ref({});
const envoiEnCours = ref(false);

async function soumettre() {
  erreurs.value = {};
  envoiEnCours.value = true;

  try {
    await utilisateurStore.seConnecter({ email: formulaire.email, mot_de_passe: formulaire.mot_de_passe });
    // Retour à la page d'où l'on vient (ex. le film qu'on voulait réserver), sinon l'accueil
    routeur.push(adresseDeRetour(route, { name: "accueil" }));
  } catch (erreurCapturee) {
    // L'API répond 401 si l'e-mail ou le mot de passe est faux
    const message = erreurCapturee.statut === 401 ? "E-mail ou mot de passe incorrect." : erreurCapturee.message;
    erreurs.value = { general: [message] };
  } finally {
    envoiEnCours.value = false;
  }
}
</script>

<template>
  <div class="mx-auto max-w-md px-6 py-16">
    <h1 class="text-center text-5xl font-extrabold">Se connecter</h1>

    <!-- .prevent : équivaut à preventDefault() (empêche le rechargement de la page) -->
    <form class="mt-8 rounded-xl border border-white/10 bg-surface p-8" @submit.prevent="soumettre">
      <p v-if="erreurs.general" class="mb-4 font-bold text-orange">{{ erreurs.general[0] }}</p>

      <ChampFormulaire id="connexion-email" v-model="formulaire.email" libelle="E-mail" type="email" :erreurs="erreurs.email" />
      <ChampFormulaire id="connexion-mot-de-passe" v-model="formulaire.mot_de_passe" libelle="Mot de passe" type="password" :erreurs="erreurs.mot_de_passe" />
      <RouterLink :to="{ name: 'mot-de-passe-oublie' }" class="mt-2 inline-block text-sm text-texte-secondaire hover:text-orange">Mot de passe oublié ?</RouterLink>

      <button type="submit" :disabled="envoiEnCours"
        class="mt-8 min-h-12 w-full rounded-lg bg-orange font-extrabold text-texte-sur-orange disabled:opacity-50">
        {{ envoiEnCours ? "Connexion..." : "Se connecter" }}
      </button>
    </form>

    <p class="mt-6 text-center text-texte-secondaire">
      Pas encore de compte ?
      <!-- On transmet le "retour" à l'inscription : s'il n'y en a pas (undefined), il n'apparaît pas dans l'adresse -->
      <RouterLink :to="{ name: 'inscription', query: { retour: route.query.retour } }" class="font-bold text-orange hover:underline">Créer un compte</RouterLink>
    </p>
  </div>
</template>