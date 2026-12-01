<script setup>
import { computed, ref, watchEffect } from "vue";
import { useRouter } from "vue-router";
import { useUtilisateurStore } from "@/stores/utilisateur";
import { changerMotDePasse, modifierProfil, supprimerCompte } from "@/api/utilisateurs";

const router = useRouter();
const utilisateurStore = useUtilisateurStore();
const utilisateur = computed(() => utilisateurStore.utilisateur);

// --- Le nom ---
const nom = ref("");
const erreursNom = ref({});
const messageNom = ref("");
const envoiNom = ref(false);

// On remplit le champ dès que la personne est connue
watchEffect(() => {
  if (utilisateur.value && nom.value === "") nom.value = utilisateur.value.nom;
});

async function enregistrerNom() {
  erreursNom.value = {};
  messageNom.value = "";
  envoiNom.value = true;
  try {
    utilisateurStore.utilisateur = await modifierProfil({ nom: nom.value });
    messageNom.value = "Votre nom a été modifié.";
  } catch (erreur) {
    erreursNom.value = erreur.erreurs ?? { nom: [erreur.message] };
  } finally {
    envoiNom.value = false;
  }
}

// --- Le mot de passe ---
const motDePasseActuel = ref("");
const nouveauMotDePasse = ref("");
const confirmation = ref("");
const erreursMotDePasse = ref({});
const messageMotDePasse = ref("");
const envoiMotDePasse = ref(false);

async function enregistrerMotDePasse() {
  erreursMotDePasse.value = {};
  messageMotDePasse.value = "";
  envoiMotDePasse.value = true;
  try {
    await changerMotDePasse({
      mot_de_passe_actuel: motDePasseActuel.value,
      nouveau_mot_de_passe: nouveauMotDePasse.value,
      nouveau_mot_de_passe_confirmation: confirmation.value,
    });
    messageMotDePasse.value = "Votre mot de passe a été modifié.";
    motDePasseActuel.value = "";
    nouveauMotDePasse.value = "";
    confirmation.value = "";
  } catch (erreur) {
    erreursMotDePasse.value = erreur.erreurs ?? { mot_de_passe_actuel: [erreur.message] };
  } finally {
    envoiMotDePasse.value = false;
  }
}

// --- La suppression du compte ---
const suppressionOuverte = ref(false);
const motDePasseSuppression = ref("");
const erreursSuppression = ref({});
const messageSuppression = ref("");
const envoiSuppression = ref(false);

function annulerSuppression() {
  suppressionOuverte.value = false;
  motDePasseSuppression.value = "";
  erreursSuppression.value = {};
  messageSuppression.value = "";
}

async function confirmerSuppression() {
  erreursSuppression.value = {};
  messageSuppression.value = "";
  envoiSuppression.value = true;
  try {
    await supprimerCompte(motDePasseSuppression.value);
    // Le compte n'existe plus et la session est fermée : on retourne à l'accueil
    utilisateurStore.utilisateur = null;
    router.push({ name: "accueil" });
  } catch (erreur) {
    // 422 : mauvais mot de passe (erreur sur le champ). 409 : un gérant qui a encore des cinémas (message général).
    if (erreur.erreurs?.mot_de_passe) erreursSuppression.value = erreur.erreurs;
    else messageSuppression.value = erreur.message;
  } finally {
    envoiSuppression.value = false;
  }
}
</script>

<template>
  <section class="mx-auto max-w-3xl px-6 py-12">
    <h1 class="text-5xl font-extrabold">Mon profil</h1>

    <dl v-if="utilisateur" class="mt-8 grid grid-cols-[auto_1fr] gap-x-8 gap-y-3 rounded-lg bg-surface p-6">
      <dt class="text-texte-secondaire">E-mail</dt>
      <dd class="font-bold">{{ utilisateur.email }}</dd>

      <dt class="text-texte-secondaire">Type de compte</dt>
      <dd class="font-bold">{{ utilisateur.role === "gerant" ? "Gérant de cinéma" : "Spectateur" }}</dd>

      <template v-if="utilisateur.ville">
        <dt class="text-texte-secondaire">Ville</dt>
        <dd class="font-bold">{{ utilisateur.ville }}</dd>
      </template>
    </dl>

    <!-- Modifier le nom -->
    <form v-if="utilisateur" class="mt-8 rounded-lg bg-surface p-6" @submit.prevent="enregistrerNom">
      <h2 class="text-2xl font-extrabold">Mon nom</h2>

      <label for="nom" class="mt-4 block text-sm text-texte-secondaire">Nom</label>
      <input id="nom" v-model="nom" type="text" maxlength="255" class="mt-1 w-full rounded-md bg-fond p-3" />
      <p v-for="message in erreursNom.nom" :key="message" class="mt-1 text-sm text-orange">{{ message }}</p>

      <p v-if="messageNom" class="mt-3 text-sm text-orange">{{ messageNom }}</p>

      <button type="submit" :disabled="envoiNom" class="mt-4 rounded-full bg-orange px-6 py-3 font-bold text-texte-sur-orange disabled:opacity-50">
        Enregistrer
      </button>
    </form>

    <!-- Changer le mot de passe -->
    <form v-if="utilisateur" class="mt-8 rounded-lg bg-surface p-6" @submit.prevent="enregistrerMotDePasse">
      <h2 class="text-2xl font-extrabold">Mon mot de passe</h2>

      <label for="actuel" class="mt-4 block text-sm text-texte-secondaire">Mot de passe actuel</label>
      <input id="actuel" v-model="motDePasseActuel" type="password" autocomplete="current-password" class="mt-1 w-full rounded-md bg-fond p-3" />
      <p v-for="message in erreursMotDePasse.mot_de_passe_actuel" :key="message" class="mt-1 text-sm text-orange">{{ message }}</p>

      <label for="nouveau" class="mt-4 block text-sm text-texte-secondaire">Nouveau mot de passe (8 caractères minimum)</label>
      <input id="nouveau" v-model="nouveauMotDePasse" type="password" autocomplete="new-password" class="mt-1 w-full rounded-md bg-fond p-3" />
      <p v-for="message in erreursMotDePasse.nouveau_mot_de_passe" :key="message" class="mt-1 text-sm text-orange">{{ message }}</p>

      <label for="confirmation" class="mt-4 block text-sm text-texte-secondaire">Confirmer le nouveau mot de passe</label>
      <input id="confirmation" v-model="confirmation" type="password" autocomplete="new-password" class="mt-1 w-full rounded-md bg-fond p-3" />
      <p v-for="message in erreursMotDePasse.nouveau_mot_de_passe_confirmation" :key="message" class="mt-1 text-sm text-orange">{{ message }}</p>

      <p v-if="messageMotDePasse" class="mt-3 text-sm text-orange">{{ messageMotDePasse }}</p>

      <button type="submit" :disabled="envoiMotDePasse" class="mt-4 rounded-full bg-orange px-6 py-3 font-bold text-texte-sur-orange disabled:opacity-50">
        Changer le mot de passe
      </button>
    </form>

    <!-- Supprimer le compte -->
    <div v-if="utilisateur" class="mt-8 rounded-lg bg-surface p-6">
      <h2 class="text-2xl font-extrabold">Supprimer mon compte</h2>

      <template v-if="!suppressionOuverte">
        <p class="mt-3 text-texte-secondaire">
          Votre compte, vos alertes et vos notifications seront supprimés. Vos réservations à venir seront annulées et les places libérées.
        </p>
        <button type="button" class="mt-4 rounded-full border border-orange px-6 py-3 font-bold text-orange" @click="suppressionOuverte = true">
          Supprimer mon compte
        </button>
      </template>

      <form v-else @submit.prevent="confirmerSuppression">
        <p class="mt-3 font-bold text-orange">Cette action est définitive. Vos réservations à venir seront annulées.</p>

        <label for="mot-de-passe-suppression" class="mt-4 block text-sm text-texte-secondaire">Entrez votre mot de passe pour confirmer</label>
        <input
          id="mot-de-passe-suppression"
          v-model="motDePasseSuppression"
          type="password"
          autocomplete="current-password"
          class="mt-1 w-full rounded-md bg-fond p-3"
        />
        <p v-for="message in erreursSuppression.mot_de_passe" :key="message" class="mt-1 text-sm text-orange">{{ message }}</p>
        <p v-if="messageSuppression" class="mt-3 text-sm text-orange">{{ messageSuppression }}</p>

        <div class="mt-4 flex gap-3">
          <button type="submit" :disabled="envoiSuppression" class="rounded-full bg-orange px-6 py-3 font-bold text-texte-sur-orange disabled:opacity-50">
            Supprimer définitivement
          </button>
          <button type="button" class="rounded-full bg-fond px-6 py-3" @click="annulerSuppression">Annuler</button>
        </div>
      </form>
    </div>
  </section>
</template>