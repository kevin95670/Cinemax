<script setup>
import { ref } from "vue";
import { modifierSeance } from "@/api/gerant";

const props = defineProps({ seance: { type: Object, required: true } });
const emit = defineEmits(["modifiee"]);

const ouvert = ref(false);
const salle = ref("");
const dateHeure = ref("");
const version = ref("VF");
const nombrePlaces = ref(100);
const erreurs = ref({});
const messageErreur = ref("");
const envoiEnCours = ref(false);

function formaterDateHeure(valeur) {
  return new Date(valeur).toLocaleString("fr-FR", { weekday: "short", day: "numeric", month: "short", hour: "2-digit", minute: "2-digit" });
}

function ouvrir() {
  salle.value = props.seance.salle;
  // "2026-12-01T20:00:00+01:00" → "2026-12-01T20:00", le format de <input type="datetime-local">
  dateHeure.value = props.seance.date_heure.slice(0, 16);
  version.value = props.seance.version;
  nombrePlaces.value = props.seance.nombre_places;
  erreurs.value = {};
  messageErreur.value = "";
  ouvert.value = true;
}

async function enregistrer() {
  erreurs.value = {};
  messageErreur.value = "";
  envoiEnCours.value = true;
  try {
    await modifierSeance(props.seance.id, {
      film_id: props.seance.film.id,
      cinema_id: props.seance.cinema.id,
      salle: salle.value,
      date_heure: dateHeure.value,
      version: version.value,
      nombre_places: nombrePlaces.value,
    });
    ouvert.value = false;
    emit("modifiee");
  } catch (erreur) {
    erreurs.value = erreur.erreurs ?? {};
    messageErreur.value = erreur.message;
  } finally {
    envoiEnCours.value = false;
  }
}
</script>

<template>
  <li class="text-sm">
    <div v-if="!ouvert" class="flex items-center justify-between gap-3 text-texte-secondaire">
      <span>{{ formaterDateHeure(seance.date_heure) }} · {{ seance.salle }} · {{ seance.version }}</span>
      <span class="flex items-center gap-3">
        <span>{{ seance.places_reservees }} / {{ seance.nombre_places }} réservées</span>
        <button type="button" class="rounded-md bg-barre px-3 py-1 hover:text-orange" @click="ouvrir">Modifier</button>
      </span>
    </div>

    <form v-else class="grid gap-3 rounded-md bg-barre p-4 md:grid-cols-2" @submit.prevent="enregistrer">
      <div>
        <label :for="'dh-' + seance.id" class="block text-texte-secondaire">Date et heure</label>
        <input :id="'dh-' + seance.id" v-model="dateHeure" type="datetime-local" class="mt-1 w-full rounded-md bg-fond p-2" />
        <p v-if="erreurs.date_heure" class="mt-1 text-orange">{{ erreurs.date_heure[0] }}</p>
      </div>

      <div>
        <label :for="'sa-' + seance.id" class="block text-texte-secondaire">Salle</label>
        <input :id="'sa-' + seance.id" v-model="salle" type="text" class="mt-1 w-full rounded-md bg-fond p-2" />
        <p v-if="erreurs.salle" class="mt-1 text-orange">{{ erreurs.salle[0] }}</p>
      </div>

      <div>
        <label :for="'ve-' + seance.id" class="block text-texte-secondaire">Version</label>
        <select :id="'ve-' + seance.id" v-model="version" class="mt-1 w-full rounded-md bg-fond p-2">
          <option value="VF">VF</option>
          <option value="VOST">VOST</option>
        </select>
      </div>

      <div>
        <label :for="'pl-' + seance.id" class="block text-texte-secondaire">Capacité (minimum {{ seance.places_reservees }})</label>
        <input :id="'pl-' + seance.id" v-model.number="nombrePlaces" type="number" :min="Math.max(1, seance.places_reservees)" class="mt-1 w-full rounded-md bg-fond p-2" />
        <p v-if="erreurs.nombre_places" class="mt-1 text-orange">{{ erreurs.nombre_places[0] }}</p>
      </div>

      <p v-if="messageErreur && Object.keys(erreurs).length === 0" class="text-orange md:col-span-2">{{ messageErreur }}</p>

      <div class="flex gap-3 md:col-span-2">
        <button type="submit" class="rounded-md bg-orange px-5 py-1.5 font-extrabold text-texte-sur-orange disabled:opacity-50" :disabled="envoiEnCours">Enregistrer</button>
        <button type="button" class="rounded-md bg-surface px-5 py-1.5" @click="ouvert = false">Annuler</button>
      </div>
    </form>
  </li>
</template>