<script setup>
import { computed, ref, watch } from "vue";
import { useUtilisateurStore } from "@/stores/utilisateur";
import { afficherAvis, enregistrerAvis, listerAvis, masquerAvis, supprimerMonAvis } from "@/api/avis";

const props = defineProps({ filmId: { type: Number, required: true } });

const utilisateurStore = useUtilisateurStore();

const donnees = ref(null);
const messageErreur = ref("");

// Le formulaire (nouvel avis ou modification)
const enEdition = ref(false);
const note = ref(0);
const commentaire = ref("");
const erreurs = ref({});
const envoiEnCours = ref(false);
const suppressionDemandee = ref(false);

const estSpectateur = computed(() => utilisateurStore.utilisateur?.role === "spectateur");

// Son propre avis est montré à part : on l'enlève de la liste
const autresAvis = computed(() => (donnees.value?.avis ?? []).filter((avis) => !avis.est_le_mien));

const formulaireVisible = computed(
  () => enEdition.value || (donnees.value && !donnees.value.mon_avis && donnees.value.peut_donner_son_avis),
);

async function charger() {
  try {
    donnees.value = await listerAvis(props.filmId);
    messageErreur.value = "";
  } catch (erreur) {
    messageErreur.value = erreur.message;
  }
}

// Recharge à l'ouverture, quand on change de film, et quand on se connecte ou se déconnecte
watch(
  [() => props.filmId, () => utilisateurStore.utilisateur?.id],
  () => {
    donnees.value = null;
    enEdition.value = false;
    suppressionDemandee.value = false;
    note.value = 0;
    commentaire.value = "";
    erreurs.value = {};
    charger();
  },
  { immediate: true },
);

function ouvrirModification() {
  note.value = donnees.value.mon_avis.note;
  commentaire.value = donnees.value.mon_avis.commentaire ?? "";
  erreurs.value = {};
  enEdition.value = true;
}

function annulerEdition() {
  enEdition.value = false;
  erreurs.value = {};
}

async function enregistrer() {
  erreurs.value = {};
  envoiEnCours.value = true;
  try {
    await enregistrerAvis(props.filmId, { note: note.value, commentaire: commentaire.value });
    enEdition.value = false;
    note.value = 0;
    commentaire.value = "";
    await charger();
  } catch (erreur) {
    erreurs.value = Object.keys(erreur.erreurs ?? {}).length ? erreur.erreurs : { general: [erreur.message] };
  } finally {
    envoiEnCours.value = false;
  }
}

async function supprimer() {
  try {
    await supprimerMonAvis(props.filmId);
    suppressionDemandee.value = false;
    await charger();
  } catch (erreur) {
    messageErreur.value = erreur.message;
  }
}

async function basculerMasque(avis) {
  try {
    await (avis.est_masque ? afficherAvis(avis.id) : masquerAvis(avis.id));
    await charger();
  } catch (erreur) {
    messageErreur.value = erreur.message;
  }
}

function etoiles(valeur) {
  return "★".repeat(valeur) + "☆".repeat(5 - valeur);
}

function formaterDate(date) {
  return new Date(date).toLocaleDateString("fr-FR", { day: "numeric", month: "long", year: "numeric" });
}

function formaterMoyenne(moyenne) {
  return moyenne.toLocaleString("fr-FR", { maximumFractionDigits: 1 });
}
</script>

<template>
  <section class="mt-14">
    <h2 class="text-3xl font-extrabold">Avis des spectateurs</h2>

    <p v-if="messageErreur" class="mt-3 text-orange">{{ messageErreur }}</p>

    <template v-if="donnees">
      <p v-if="donnees.nombre > 0" class="mt-2 text-texte-secondaire">
        <span class="text-2xl font-extrabold text-orange">{{ formaterMoyenne(donnees.moyenne) }} / 5</span>
        · {{ donnees.nombre }} avis
      </p>
      <p v-else class="mt-2 text-texte-secondaire">Aucun avis pour l'instant.</p>

      <!-- Mon avis -->
      <div v-if="donnees.mon_avis && !enEdition" class="mt-6 rounded-lg bg-surface p-5">
        <p class="font-bold">Votre avis</p>
        <p class="mt-1 text-orange">{{ etoiles(donnees.mon_avis.note) }}</p>
        <p v-if="donnees.mon_avis.commentaire" class="mt-2 whitespace-pre-line">{{ donnees.mon_avis.commentaire }}</p>
        <p v-if="donnees.mon_avis.est_masque" class="mt-3 rounded-md bg-barre p-3 text-sm text-orange">
          Votre avis a été masqué par un cinéma : il n'est plus visible du public.
        </p>

        <div class="mt-4 flex flex-wrap items-center gap-3">
          <button type="button" class="rounded-md bg-barre px-4 py-1.5 text-sm hover:text-orange" @click="ouvrirModification">Modifier</button>
          <template v-if="!suppressionDemandee">
            <button type="button" class="text-sm text-texte-secondaire hover:text-orange" @click="suppressionDemandee = true">Supprimer</button>
          </template>
          <template v-else>
            <span class="text-sm">Supprimer votre avis ?</span>
            <button type="button" class="rounded-md bg-orange px-4 py-1.5 text-sm font-bold text-texte-sur-orange" @click="supprimer">Oui, supprimer</button>
            <button type="button" class="text-sm text-texte-secondaire" @click="suppressionDemandee = false">Non</button>
          </template>
        </div>
      </div>

      <!-- Formulaire : donner son avis, ou le modifier -->
      <form v-else-if="formulaireVisible" class="mt-6 rounded-lg bg-surface p-5" @submit.prevent="enregistrer">
        <p class="font-bold">{{ enEdition ? "Modifier votre avis" : "Donnez votre avis" }}</p>

        <div class="mt-3 flex gap-1" role="group" aria-label="Note">
          <button
            v-for="valeur in 5"
            :key="valeur"
            type="button"
            class="text-3xl leading-none"
            :class="valeur <= note ? 'text-orange' : 'text-texte-secondaire'"
            :aria-label="valeur + ' étoile' + (valeur > 1 ? 's' : '')"
            :aria-pressed="valeur <= note"
            @click="note = valeur"
          >
            {{ valeur <= note ? "★" : "☆" }}
          </button>
        </div>
        <p v-for="message in erreurs.note" :key="message" class="mt-1 text-sm text-orange">{{ message }}</p>

        <label for="commentaire-avis" class="mt-4 block text-sm text-texte-secondaire">Commentaire (facultatif, 1000 caractères maximum)</label>
        <textarea id="commentaire-avis" v-model="commentaire" rows="4" maxlength="1000" class="mt-1 w-full rounded-md bg-fond p-3"></textarea>
        <p v-for="message in erreurs.commentaire" :key="message" class="mt-1 text-sm text-orange">{{ message }}</p>
        <p v-for="message in erreurs.general" :key="message" class="mt-1 text-sm text-orange">{{ message }}</p>

        <div class="mt-4 flex gap-3">
          <button type="submit" :disabled="envoiEnCours" class="rounded-full bg-orange px-6 py-2 font-bold text-texte-sur-orange disabled:opacity-50">
            Publier
          </button>
          <button v-if="enEdition" type="button" class="rounded-full bg-barre px-6 py-2" @click="annulerEdition">Annuler</button>
        </div>
      </form>

      <p v-else-if="estSpectateur" class="mt-6 rounded-lg bg-surface p-4 text-sm text-texte-secondaire">
        Vous pourrez donner votre avis après avoir vu ce film (une réservation sur une séance passée).
      </p>

      <!-- Les avis des autres -->
      <ul v-if="autresAvis.length" class="mt-6 grid gap-3">
        <li v-for="avis in autresAvis" :key="avis.id" class="rounded-lg bg-surface p-5" :class="avis.est_masque ? 'opacity-60' : ''">
          <div class="flex flex-wrap items-baseline justify-between gap-2">
            <p>
              <span class="font-bold">{{ avis.auteur }}</span>
              <span class="ml-3 text-orange">{{ etoiles(avis.note) }}</span>
            </p>
            <p class="text-sm text-texte-secondaire">{{ formaterDate(avis.cree_le) }}</p>
          </div>

          <p v-if="avis.commentaire" class="mt-2 whitespace-pre-line">{{ avis.commentaire }}</p>

          <div v-if="donnees.peut_moderer" class="mt-3 flex items-center gap-3">
            <span v-if="avis.est_masque" class="rounded-full bg-barre px-3 py-0.5 text-xs text-orange">Masqué</span>
            <button type="button" class="text-sm text-texte-secondaire hover:text-orange" @click="basculerMasque(avis)">
              {{ avis.est_masque ? "Réafficher" : "Masquer cet avis" }}
            </button>
          </div>
        </li>
      </ul>
    </template>
  </section>
</template>