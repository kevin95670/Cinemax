<script setup>
import { computed, ref, watch } from "vue";
import { RouterLink, useRoute } from "vue-router";
import { listerFilms } from "@/api/films";
import { annulerReservation } from "@/api/reservations";
import {
  creerSeance,
  listerMesCinemas,
  listerReservationsDeMesCinemas,
  listerSeancesDeMesCinemas,
  reprogrammerFilm,
  retirerFilm,
} from "@/api/gerant";
import FormulaireCinema from "@/components/FormulaireCinema.vue";
import FormulaireSerie from "@/components/FormulaireSerie.vue";
import SeanceModifiable from "@/components/SeanceModifiable.vue";

const route = useRoute();

const cinema = ref(null);
const seances = ref([]);
const reservations = ref([]);
const films = ref([]);
const chargement = ref(true);
const modificationOuverte = ref(false);
const messageErreur = ref("");

// Formulaire d'ajout de séance
const filmId = ref("");
const salle = ref("Salle 1");
const dateHeure = ref("");
const version = ref("VF");
const nombrePlaces = ref(100);
const erreursSeance = ref({});
const seanceAjoutee = ref(false);

// Annulation d'une réservation en deux temps : on mémorise laquelle attend une confirmation
const reservationAConfirmer = ref(null);

// Les séances et les réservations arrivent pour TOUS les cinémas du gérant :
// on ne garde que celles du cinéma ouvert.
async function chargerSeancesEtReservations() {
  const [toutesLesSeances, toutesLesReservations] = await Promise.all([
    listerSeancesDeMesCinemas(),
    listerReservationsDeMesCinemas(),
  ]);
  seances.value = toutesLesSeances.filter((seance) => seance.cinema.id === cinema.value.id);
  reservations.value = toutesLesReservations.filter((reservation) => reservation.seance.cinema_id === cinema.value.id);
}

async function chargerTout() {
  chargement.value = true;
  // On cherche le cinéma parmi ceux du gérant : si l'adresse contient le cinéma de quelqu'un
  // d'autre (ou un numéro inconnu), on ne le trouve pas et la page le dit.
  const mesCinemas = await listerMesCinemas();
  cinema.value = mesCinemas.find((c) => c.id === Number(route.params.id)) ?? null;

  if (cinema.value) {
    films.value = await listerFilms();
    await chargerSeancesEtReservations();
  }
  chargement.value = false;
}

watch(() => route.params.id, chargerTout, { immediate: true });

// La programmation rangée par film : [{ film, seances, retire }, …]
const programmation = computed(() => {
  const parFilm = new Map();
  for (const seance of seances.value) {
    if (!parFilm.has(seance.film.id)) parFilm.set(seance.film.id, { film: seance.film, seances: [] });
    parFilm.get(seance.film.id).seances.push(seance);
  }
  return [...parFilm.values()].map((ligne) => ({
    ...ligne,
    // Un film est « retiré » quand toutes ses séances à venir le sont
    retire: ligne.seances.every((s) => s.est_retiree),
  }));
});

function formaterDateHeure(dateHeure) {
  return new Date(dateHeure).toLocaleString("fr-FR", { weekday: "short", day: "numeric", month: "short", hour: "2-digit", minute: "2-digit" });
}

async function apresModificationCinema() {
  modificationOuverte.value = false;
  await chargerTout();
}

async function basculerRetrait(ligne) {
  messageErreur.value = "";
  try {
    if (ligne.retire) await reprogrammerFilm(cinema.value.id, ligne.film.id);
    else await retirerFilm(cinema.value.id, ligne.film.id);
    await chargerSeancesEtReservations();
  } catch (erreur) {
    messageErreur.value = erreur.message;
  }
}

async function ajouterSeance() {
  erreursSeance.value = {};
  seanceAjoutee.value = false;
  messageErreur.value = "";
  try {
    await creerSeance({
      film_id: Number(filmId.value),
      cinema_id: cinema.value.id,
      salle: salle.value,
      date_heure: dateHeure.value, // "2026-11-30T20:00", le format envoyé par <input type="datetime-local">
      version: version.value,
      nombre_places: nombrePlaces.value,
    });
    seanceAjoutee.value = true;
    await chargerSeancesEtReservations();
  } catch (erreur) {
    erreursSeance.value = erreur.erreurs ?? {};
    messageErreur.value = erreur.message;
  }
}

async function annulerUneReservation(reservation) {
  messageErreur.value = "";
  try {
    await annulerReservation(reservation.id);
    reservationAConfirmer.value = null;
    await chargerSeancesEtReservations();
  } catch (erreur) {
    messageErreur.value = erreur.message;
  }
}
</script>

<template>
  <section class="mx-auto max-w-6xl px-6 py-12">
    <RouterLink :to="{ name: 'espace-gerant' }" class="text-sm text-texte-secondaire hover:text-orange">← Mes cinémas</RouterLink>

    <p v-if="chargement" class="mt-6 text-texte-secondaire">Chargement…</p>
    <p v-else-if="!cinema" class="mt-6 text-texte-secondaire">Ce cinéma n'existe pas ou ne fait pas partie de vos cinémas.</p>

    <template v-else>
      <h1 class="mt-3 text-5xl font-extrabold">{{ cinema.nom }}</h1>
      <p class="mt-2 text-lg text-texte-secondaire">{{ cinema.adresse }}, {{ cinema.ville }} · {{ cinema.nombre_salles }} salles</p>

      <div class="mt-4 flex flex-wrap gap-2">
        <RouterLink :to="{ name: 'cinema', params: { id: cinema.id } }" class="rounded-md bg-surface px-4 py-1.5 text-sm">Voir la page publique</RouterLink>
        <button type="button" class="rounded-md bg-surface px-4 py-1.5 text-sm" @click="modificationOuverte = !modificationOuverte">
          {{ modificationOuverte ? "Fermer" : "Modifier les informations" }}
        </button>
        <RouterLink :to="{ name: 'mes-films' }" class="rounded-md bg-surface px-4 py-1.5 text-sm">Mes films</RouterLink>
        <RouterLink :to="{ name: 'ajouter-film' }" class="rounded-md bg-orange px-4 py-1.5 text-sm font-extrabold text-texte-sur-orange">
          Ajouter un film
        </RouterLink>
      </div>

      <p v-if="messageErreur" class="mt-4 text-orange">{{ messageErreur }}</p>

      <div v-if="modificationOuverte" class="mt-4">
        <FormulaireCinema :cinema="cinema" @enregistre="apresModificationCinema" />
      </div>

      <!-- Programmation -->
      <h2 class="mt-12 mb-4 text-3xl font-extrabold">Programmation</h2>
      <p v-if="programmation.length === 0" class="text-texte-secondaire">Aucune séance à venir. Ajoutez-en une ci-dessous.</p>

      <ul class="grid gap-4">
        <li v-for="ligne in programmation" :key="ligne.film.id" class="rounded-lg bg-surface p-4">
          <div class="flex items-center justify-between gap-4">
            <div>
              <h3 class="text-xl font-bold" :class="{ 'text-texte-secondaire line-through': ligne.retire }">{{ ligne.film.titre }}</h3>
              <p v-if="ligne.retire" class="text-sm text-orange">Ce film n'est plus joué : ses séances ne sont plus proposées aux spectateurs.</p>
            </div>
            <button type="button" class="shrink-0 rounded-md bg-barre px-4 py-1.5 text-sm" @click="basculerRetrait(ligne)">
              {{ ligne.retire ? "Reprogrammer" : "Ne plus jouer" }}
            </button>
          </div>

          <ul class="mt-3 grid gap-2">
            <SeanceModifiable
              v-for="seance in ligne.seances"
              :key="seance.id"
              :seance="seance"
              @modifiee="chargerSeancesEtReservations"
            />
          </ul>
        </li>
      </ul>

      <!-- Ajouter une séance -->
      <h2 class="mt-12 mb-4 text-3xl font-extrabold">Ajouter une séance</h2>
      <form class="grid gap-4 rounded-lg bg-surface p-6 md:grid-cols-2" @submit.prevent="ajouterSeance">
        <div>
          <label for="film" class="block text-sm text-texte-secondaire">Film</label>
          <select id="film" v-model="filmId" class="mt-1 w-full rounded-md bg-fond p-2">
            <option value="" disabled>Choisir un film</option>
            <option v-for="film in films" :key="film.id" :value="film.id">{{ film.titre }}</option>
          </select>
          <p v-if="erreursSeance.film_id" class="mt-1 text-sm text-orange">{{ erreursSeance.film_id[0] }}</p>
          <p class="mt-1 text-sm text-texte-secondaire">
            Le film n'est pas dans la liste ?
            <RouterLink :to="{ name: 'ajouter-film' }" class="text-orange hover:underline">Ajouter un film</RouterLink>
          </p>
        </div>

        <div>
          <label for="date_heure" class="block text-sm text-texte-secondaire">Date et heure</label>
          <input id="date_heure" v-model="dateHeure" type="datetime-local" class="mt-1 w-full rounded-md bg-fond p-2" />
          <p v-if="erreursSeance.date_heure" class="mt-1 text-sm text-orange">{{ erreursSeance.date_heure[0] }}</p>
        </div>

        <div>
          <label for="salle" class="block text-sm text-texte-secondaire">Salle</label>
          <input id="salle" v-model="salle" type="text" class="mt-1 w-full rounded-md bg-fond p-2" />
          <p v-if="erreursSeance.salle" class="mt-1 text-sm text-orange">{{ erreursSeance.salle[0] }}</p>
        </div>

        <div class="grid grid-cols-2 gap-4">
          <div>
            <label for="version" class="block text-sm text-texte-secondaire">Version</label>
            <select id="version" v-model="version" class="mt-1 w-full rounded-md bg-fond p-2">
              <option value="VF">VF</option>
              <option value="VOST">VOST</option>
            </select>
          </div>
          <div>
            <label for="places" class="block text-sm text-texte-secondaire">Capacité (places)</label>
            <input id="places" v-model.number="nombrePlaces" type="number" min="1" class="mt-1 w-full rounded-md bg-fond p-2" />
            <p v-if="erreursSeance.nombre_places" class="mt-1 text-sm text-orange">{{ erreursSeance.nombre_places[0] }}</p>
          </div>
        </div>

        <div class="md:col-span-2">
          <button type="submit" class="rounded-md bg-orange px-6 py-2 font-extrabold text-texte-sur-orange">Ajouter la séance</button>
          <span v-if="seanceAjoutee" class="ml-4 text-sm text-texte-secondaire">Séance ajoutée.</span>
        </div>
      </form>

      <!-- Programmer en série -->
      <h2 class="mt-12 mb-1 text-3xl font-extrabold">Programmer en série</h2>
      <p class="mb-4 text-texte-secondaire">
        Un film, une salle, une heure, certains jours de la semaine entre deux dates : toutes les séances sont créées d'un coup.
      </p>
      <FormulaireSerie :cinema-id="cinema.id" :films="films" @creee="chargerSeancesEtReservations" />

      <!-- Réservations -->
      <h2 class="mt-12 mb-4 text-3xl font-extrabold">Réservations à venir</h2>
      <p v-if="reservations.length === 0" class="text-texte-secondaire">Aucune réservation pour le moment.</p>

      <ul class="grid gap-3">
        <li v-for="reservation in reservations" :key="reservation.id" class="flex items-center justify-between gap-4 rounded-lg bg-surface p-4">
          <div :class="{ 'opacity-50': reservation.est_annulee }">
            <p class="font-bold">
              {{ reservation.seance.film }} · {{ formaterDateHeure(reservation.seance.date_heure) }}
              <span v-if="reservation.est_annulee" class="ml-2 text-sm font-normal text-orange">annulée</span>
              <span v-if="reservation.est_venue" class="ml-2 text-sm font-normal text-orange">venue</span>
            </p>
            <p class="text-sm text-texte-secondaire">
              {{ reservation.spectateur }} · {{ reservation.nombre_places }} place(s) ·
              <span class="font-extrabold tracking-widest text-orange">{{ reservation.code }}</span>
            </p>
          </div>

          <template v-if="!reservation.est_annulee">
            <button
              v-if="reservationAConfirmer !== reservation.id"
              type="button"
              class="shrink-0 rounded-md bg-barre px-4 py-1.5 text-sm"
              @click="reservationAConfirmer = reservation.id"
            >
              Annuler
            </button>
            <div v-else class="flex shrink-0 items-center gap-2 text-sm">
              <span class="text-texte-secondaire">Confirmer ?</span>
              <button type="button" class="rounded-md bg-orange px-3 py-1.5 font-bold text-texte-sur-orange" @click="annulerUneReservation(reservation)">Oui</button>
              <button type="button" class="rounded-md bg-barre px-3 py-1.5" @click="reservationAConfirmer = null">Non</button>
            </div>
          </template>
        </li>
      </ul>
    </template>
  </section>
</template>