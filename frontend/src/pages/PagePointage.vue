<script setup>
import { ref } from "vue";
import { RouterLink } from "vue-router";
import { annulerPointage, chercherReservation, pointerReservation } from "@/api/gerant";

const code = ref("");
const reservation = ref(null);
const messageErreur = ref("");
const envoiEnCours = ref(false);

function formaterDateHeure(valeur) {
  return new Date(valeur).toLocaleString("fr-FR", { weekday: "long", day: "numeric", month: "long", hour: "2-digit", minute: "2-digit" });
}

function formaterHeure(valeur) {
  return new Date(valeur).toLocaleTimeString("fr-FR", { hour: "2-digit", minute: "2-digit" });
}

async function chercher() {
  messageErreur.value = "";
  reservation.value = null;
  if (!code.value.trim()) return;

  envoiEnCours.value = true;
  try {
    reservation.value = await chercherReservation(code.value.trim());
  } catch (erreur) {
    messageErreur.value = erreur.message;
  } finally {
    envoiEnCours.value = false;
  }
}

// Un seul bouton : il pointe, ou corrige le pointage si la personne est déjà marquée « venue »
async function basculerPointage() {
  messageErreur.value = "";
  envoiEnCours.value = true;
  try {
    reservation.value = reservation.value.est_venue
      ? await annulerPointage(reservation.value.id)
      : await pointerReservation(reservation.value.id);
  } catch (erreur) {
    messageErreur.value = erreur.message;
  } finally {
    envoiEnCours.value = false;
  }
}

// Pour passer à la personne suivante
function recommencer() {
  code.value = "";
  reservation.value = null;
  messageErreur.value = "";
}
</script>

<template>
  <section class="mx-auto max-w-2xl px-6 py-12">
    <RouterLink :to="{ name: 'espace-gerant' }" class="text-sm text-texte-secondaire hover:text-orange">← Mes cinémas</RouterLink>

    <h1 class="mt-3 text-4xl font-extrabold">Pointage à l'accueil</h1>
    <p class="mt-2 text-texte-secondaire">Tapez le code montré par le spectateur, par exemple CX-7K4M2.</p>

    <form class="mt-6 flex gap-3" @submit.prevent="chercher">
      <input
        v-model="code"
        type="text"
        autofocus
        autocomplete="off"
        placeholder="CX-XXXXX"
        aria-label="Code de réservation"
        class="min-w-0 flex-1 rounded-md bg-surface p-3 text-2xl font-extrabold uppercase tracking-widest"
      />
      <button type="submit" class="rounded-md bg-orange px-6 font-extrabold text-texte-sur-orange disabled:opacity-50" :disabled="envoiEnCours">
        Chercher
      </button>
    </form>

    <p v-if="messageErreur" class="mt-4 text-orange">{{ messageErreur }}</p>

    <div v-if="reservation" class="mt-6 rounded-lg bg-surface p-6">
      <p class="text-3xl font-extrabold tracking-widest text-orange">{{ reservation.code }}</p>
      <p class="mt-3 text-xl font-bold">{{ reservation.seance.film }}</p>
      <p class="text-texte-secondaire">
        {{ formaterDateHeure(reservation.seance.date_heure) }} · {{ reservation.seance.salle }} · {{ reservation.seance.version }}
      </p>
      <p class="mt-3">
        <span class="font-bold">{{ reservation.spectateur }}</span>
        · {{ reservation.nombre_places }} place(s) à régler à l'accueil
      </p>

      <p v-if="reservation.est_annulee" class="mt-4 rounded-md bg-barre p-3 text-orange">Cette réservation est annulée.</p>
      <p v-else-if="reservation.est_venue" class="mt-4 rounded-md bg-barre p-3 text-orange">
        Pointée à {{ formaterHeure(reservation.venue_le) }}.
      </p>

      <div class="mt-5 flex flex-wrap gap-3">
        <button
          v-if="!reservation.est_annulee"
          type="button"
          class="rounded-md px-6 py-2 font-extrabold disabled:opacity-50"
          :class="reservation.est_venue ? 'bg-barre' : 'bg-orange text-texte-sur-orange'"
          :disabled="envoiEnCours"
          @click="basculerPointage"
        >
          {{ reservation.est_venue ? "Annuler le pointage" : "Marquer comme venue" }}
        </button>
        <button type="button" class="rounded-md bg-barre px-6 py-2" @click="recommencer">Personne suivante</button>
      </div>
    </div>
  </section>
</template>