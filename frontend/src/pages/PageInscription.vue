<script setup>
import { reactive, ref } from "vue";
import { RouterLink, useRoute, useRouter } from "vue-router";
import ChampFormulaire from "@/components/ChampFormulaire.vue";
import { adresseDeRetour } from "@/outils/adresseRetour";
import { useUtilisateurStore } from "@/stores/utilisateur";

const utilisateurStore = useUtilisateurStore();
const routeur = useRouter();
const route = useRoute();

const formulaire = reactive({ nom: "", email: "", mot_de_passe: "", mot_de_passe_confirmation: "", role: "spectateur" });
const erreurs = ref({});
const envoiEnCours = ref(false);

const choixRole = [
  { valeur: "spectateur", titre: "Spectateur", description: "Je cherche des séances et je réserve des places" },
  { valeur: "gerant", titre: "Gérant", description: "Je programme les films de mon cinéma" },
];

async function soumettre() {
  erreurs.value = {};
  envoiEnCours.value = true;

  try {
    await utilisateurStore.sInscrire({ ...formulaire });

    // Où aller ensuite : la page d'origine s'il y en a une ; sinon un gérant arrive sur « Mes cinémas »
    // (où il crée son premier cinéma) et un spectateur sur l'accueil.
    const parDefaut = formulaire.role === "gerant" ? { name: "espace-gerant" } : { name: "accueil" };
    routeur.push(adresseDeRetour(route, parDefaut));
  } catch (erreurCapturee) {
    // L'API renvoie les erreurs champ par champ ({ email: ["..."] }) ; sinon un message général
    const aDesErreursParChamp = Object.keys(erreurCapturee.erreurs ?? {}).length > 0;
    erreurs.value = aDesErreursParChamp ? erreurCapturee.erreurs : { general: [erreurCapturee.message] };
  } finally {
    envoiEnCours.value = false;
  }
}
</script>

<template>
  <div class="mx-auto max-w-md px-6 py-16">
    <h1 class="text-center text-5xl font-extrabold">Créer un compte</h1>

    <form class="mt-8 rounded-xl border border-white/10 bg-surface p-8" @submit.prevent="soumettre">
      <p v-if="erreurs.general" class="mb-4 font-bold text-orange">{{ erreurs.general[0] }}</p>

      <div class="grid gap-3">
        <!-- v-for : une carte par rôle (comme .map() en React) -->
        <label v-for="choix in choixRole" :key="choix.valeur"
          class="cursor-pointer rounded-lg border-2 p-4"
          :class="formulaire.role === choix.valeur ? 'border-orange bg-barre' : 'border-white/15'">
          <input v-model="formulaire.role" type="radio" :value="choix.valeur" class="sr-only" />
          <span class="block text-lg font-bold">{{ choix.titre }}</span>
          <span class="block text-sm text-texte-secondaire">{{ choix.description }}</span>
        </label>
      </div>
      <p v-if="erreurs.role" class="mt-1 text-sm font-bold text-orange">{{ erreurs.role[0] }}</p>

      <div class="mt-6">
        <ChampFormulaire id="inscription-nom" v-model="formulaire.nom" libelle="Nom" :erreurs="erreurs.nom" />
        <ChampFormulaire id="inscription-email" v-model="formulaire.email" libelle="E-mail" type="email" :erreurs="erreurs.email" />
        <ChampFormulaire id="inscription-mot-de-passe" v-model="formulaire.mot_de_passe" libelle="Mot de passe" type="password" :erreurs="erreurs.mot_de_passe" />
        <ChampFormulaire id="inscription-confirmation" v-model="formulaire.mot_de_passe_confirmation" libelle="Confirmer le mot de passe" type="password" :erreurs="erreurs.mot_de_passe_confirmation" />
      </div>

      <button type="submit" :disabled="envoiEnCours"
        class="mt-8 min-h-12 w-full rounded-lg bg-orange font-extrabold text-texte-sur-orange disabled:opacity-50">
        {{ envoiEnCours ? "Création..." : "Créer mon compte" }}
      </button>
    </form>

    <p class="mt-6 text-center text-texte-secondaire">
      Déjà un compte ?
      <RouterLink :to="{ name: 'connexion', query: { retour: route.query.retour } }" class="font-bold text-orange hover:underline">Se connecter</RouterLink>
    </p>
  </div>
</template>