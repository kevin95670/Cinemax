<script setup>
import { computed, onMounted, ref } from "vue";
import { annulerReservation, listerMesReservations } from "@/api/reservations";

const reservations = ref([]);
const chargement = ref(true);
const messageErreur = ref("");

async function charger() {
  reservations.value = await listerMesReservations();
  chargement.value = false;
}
onMounted(charger);

// À venir : non annulée et séance pas encore commencée
const aVenir = computed(() => reservations.value.filter((r) => !r.est_annulee && new Date(r.seance.date_heure) > new Date()));
const passees = computed(() => reservations.value.filter((r) => !r.est_annulee && new Date(r.seance.date_heure) <= new Date()));
const annulees = computed(() => reservations.value.filter((r) => r.est_annulee));

const groupes = computed(() => [
  { titre: "À venir", liste: aVenir.value, annulable: true },
  { titre: "Passées", liste: passees.value, annulable: false },
  { titre: "Annulées", liste: annulees.value, annulable: false },
]);

// Le bouton Annuler n'apparaît que s'il reste plus d'une heure (le serveur revérifie de toute façon)
function peutAnnuler(reservation) {
  return new Date(reservation.seance.date_heure) - new Date() > 60 * 60 * 1000;
}

function formater(dateHeure) {
  return new Date(dateHeure).toLocaleString("fr-FR", { weekday: "long", day: "numeric", month: "long", hour: "2-digit", minute: "2-digit" });
}

async function annuler(reservation) {
  messageErreur.value = "";
  try {
    await annulerReservation(reservation.id);
    await charger();
  } catch (erreur) {
    messageErreur.value = erreur.message;
  }
}
</script>

<template>
  <section class="mx-auto max-w-6xl px-6 py-12">
    <h1 class="mb-8 text-5xl font-extrabold">Mes réservations</h1>

    <p v-if="chargement" class="text-texte-secondaire">Chargement…</p>
    <p v-else-if="reservations.length === 0" class="text-texte-secondaire">Vous n'avez encore rien réservé.</p>
    <p v-if="messageErreur" class="mb-4 text-orange">{{ messageErreur }}</p>

    <template v-for="groupe in groupes" :key="groupe.titre">
      <div v-if="groupe.liste.length" class="mb-8">
        <h2 class="mb-3 text-2xl font-bold">{{ groupe.titre }}</h2>
        <ul class="grid gap-3">
          <li v-for="reservation in groupe.liste" :key="reservation.id" class="flex items-center justify-between rounded-lg bg-surface p-4">
            <div>
              <p class="font-bold">{{ reservation.seance.film.titre }}</p>
              <p class="text-sm text-texte-secondaire">
                {{ reservation.seance.cinema.nom }} · {{ formater(reservation.seance.date_heure) }} · {{ reservation.nombre_places }} place(s)
              </p>
              <p class="mt-1 text-sm">
                Code : <span class="font-extrabold tracking-widest text-orange">{{ reservation.code }}</span>
              </p>
            </div>
            <button
              v-if="groupe.annulable && peutAnnuler(reservation)"
              type="button"
              class="rounded-md bg-barre px-4 py-1.5 text-sm"
              @click="annuler(reservation)"
            >
              Annuler
            </button>
            <p v-else-if="groupe.annulable" class="text-xs text-texte-secondaire">Annulation impossible à moins d'1 h</p>
          </li>
        </ul>
      </div>
    </template>
  </section>
</template>