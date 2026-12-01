<script setup>
import { ref } from "vue";
import { creerSerie } from "@/api/gerant";

const props = defineProps({
  cinemaId: { type: Number, required: true },
  films: { type: Array, required: true },
});
const emit = defineEmits(["creee"]);

// 1 = lundi … 7 = dimanche, comme côté serveur
const JOURS_DE_LA_SEMAINE = [
  { numero: 1, nom: "Lun" },
  { numero: 2, nom: "Mar" },
  { numero: 3, nom: "Mer" },
  { numero: 4, nom: "Jeu" },
  { numero: 5, nom: "Ven" },
  { numero: 6, nom: "Sam" },
  { numero: 7, nom: "Dim" },
];

const filmId = ref("");
const salle = ref("Salle 1");
const heure = ref("20:00");
const dateDebut = ref("");
const dateFin = ref("");
const jours = ref([1, 2, 3, 4, 5, 6, 7]);
const version = ref("VF");
const nombrePlaces = ref(100);

const erreurs = ref({});
const messageErreur = ref("");
const resultat = ref(null);
const envoiEnCours = ref(false);

async function creer() {
  erreurs.value = {};
  messageErreur.value = "";
  resultat.value = null;
  envoiEnCours.value = true;
  try {
    resultat.value = await creerSerie({
      film_id: Number(filmId.value),
      cinema_id: props.cinemaId,
      salle: salle.value,
      heure: heure.value,
      date_debut: dateDebut.value || null,
      date_fin: dateFin.value || null,
      jours: [...jours.value].sort((a, b) => a - b),
      version: version.value,
      nombre_places: nombrePlaces.value,
    });
    emit("creee");
  } catch (erreur) {
    erreurs.value = erreur.erreurs ?? {};
    messageErreur.value = erreur.message;
  } finally {
    envoiEnCours.value = false;
  }
}
</script>

<template>
  <form class="grid gap-4 rounded-lg bg-surface p-6 md:grid-cols-2" @submit.prevent="creer">
    <div>
      <label for="serie-film" class="block text-sm text-texte-secondaire">Film</label>
      <select id="serie-film" v-model="filmId" class="mt-1 w-full rounded-md bg-fond p-2">
        <option value="" disabled>Choisir un film</option>
        <option v-for="film in films" :key="film.id" :value="film.id">{{ film.titre }}</option>
      </select>
      <p v-if="erreurs.film_id" class="mt-1 text-sm text-orange">{{ erreurs.film_id[0] }}</p>
    </div>

    <div class="grid grid-cols-2 gap-4">
      <div>
        <label for="serie-salle" class="block text-sm text-texte-secondaire">Salle</label>
        <input id="serie-salle" v-model="salle" type="text" class="mt-1 w-full rounded-md bg-fond p-2" />
        <p v-if="erreurs.salle" class="mt-1 text-sm text-orange">{{ erreurs.salle[0] }}</p>
      </div>
      <div>
        <label for="serie-heure" class="block text-sm text-texte-secondaire">Heure</label>
        <input id="serie-heure" v-model="heure" type="time" class="mt-1 w-full rounded-md bg-fond p-2" />
        <p v-if="erreurs.heure" class="mt-1 text-sm text-orange">{{ erreurs.heure[0] }}</p>
      </div>
    </div>

    <div>
      <label for="serie-debut" class="block text-sm text-texte-secondaire">Du</label>
      <input id="serie-debut" v-model="dateDebut" type="date" class="mt-1 w-full rounded-md bg-fond p-2" />
      <p v-if="erreurs.date_debut" class="mt-1 text-sm text-orange">{{ erreurs.date_debut[0] }}</p>
    </div>

    <div>
      <label for="serie-fin" class="block text-sm text-texte-secondaire">Au (60 jours maximum)</label>
      <input id="serie-fin" v-model="dateFin" type="date" class="mt-1 w-full rounded-md bg-fond p-2" />
      <p v-if="erreurs.date_fin" class="mt-1 text-sm text-orange">{{ erreurs.date_fin[0] }}</p>
    </div>

    <fieldset class="md:col-span-2">
      <legend class="text-sm text-texte-secondaire">Les jours de la semaine</legend>
      <div class="mt-2 flex flex-wrap gap-2">
        <label
          v-for="jour in JOURS_DE_LA_SEMAINE"
          :key="jour.numero"
          class="cursor-pointer rounded-full px-4 py-1.5 text-sm"
          :class="jours.includes(jour.numero) ? 'bg-orange font-bold text-texte-sur-orange' : 'bg-barre'"
        >
          <input v-model="jours" type="checkbox" :value="jour.numero" class="sr-only" />
          {{ jour.nom }}
        </label>
      </div>
      <p v-if="erreurs.jours" class="mt-1 text-sm text-orange">{{ erreurs.jours[0] }}</p>
    </fieldset>

    <div>
      <label for="serie-version" class="block text-sm text-texte-secondaire">Version</label>
      <select id="serie-version" v-model="version" class="mt-1 w-full rounded-md bg-fond p-2">
        <option value="VF">VF</option>
        <option value="VOST">VOST</option>
      </select>
    </div>

    <div>
      <label for="serie-places" class="block text-sm text-texte-secondaire">Capacité (places)</label>
      <input id="serie-places" v-model.number="nombrePlaces" type="number" min="1" class="mt-1 w-full rounded-md bg-fond p-2" />
      <p v-if="erreurs.nombre_places" class="mt-1 text-sm text-orange">{{ erreurs.nombre_places[0] }}</p>
    </div>

    <div v-if="messageErreur" class="md:col-span-2">
      <p class="text-orange">{{ messageErreur }}</p>
      <ul v-if="erreurs.serie" class="mt-1 list-disc pl-5 text-sm text-texte-secondaire">
        <li v-for="ligne in erreurs.serie" :key="ligne">{{ ligne }}</li>
      </ul>
    </div>

    <div v-if="resultat" class="md:col-span-2">
      <p class="font-bold">{{ resultat.creees }} séance(s) créée(s).</p>
      <template v-if="resultat.ignorees.length">
        <p class="mt-1 text-sm text-texte-secondaire">Ignorées :</p>
        <ul class="list-disc pl-5 text-sm text-texte-secondaire">
          <li v-for="ligne in resultat.ignorees" :key="ligne">{{ ligne }}</li>
        </ul>
      </template>
    </div>

    <div class="md:col-span-2">
      <button type="submit" class="rounded-md bg-orange px-6 py-2 font-extrabold text-texte-sur-orange disabled:opacity-50" :disabled="envoiEnCours">
        Programmer la série
      </button>
    </div>
  </form>
</template>