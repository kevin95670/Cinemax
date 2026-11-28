<script setup>
import { computed, ref, watch } from "vue";
import { RouterLink, useRoute, useRouter } from "vue-router";
import { listerFilms } from "@/api/films";
import { listerSeancesDuFilm } from "@/api/seances";
import { reserver } from "@/api/reservations";
import { useUtilisateurStore } from "@/stores/utilisateur";

const route = useRoute();
const routeur = useRouter();
const utilisateurStore = useUtilisateurStore();

const film = ref(null);
const tousLesFilms = ref([]);
const seances = ref([]);
const chargement = ref(true);
const jourChoisi = ref(null);

// La séance sur laquelle on réserve, le nombre de places, le résultat
const seanceChoisie = ref(null);
const nombrePlaces = ref(1);
const messageErreur = ref("");
const reservationFaite = ref(null);
const envoiEnCours = ref(false);

// Les séances groupées par jour : { "2026-11-29": [séance, …], … }
// slice(0, 10) garde "AAAA-MM-JJ" de "2026-11-29T14:00:00+01:00"
const seancesParJour = computed(() => {
  const groupes = {};
  for (const seance of seances.value) {
    const jour = seance.date_heure.slice(0, 10);
    (groupes[jour] ??= []).push(seance);
  }
  return groupes;
});

const jours = computed(() => Object.keys(seancesParJour.value).sort());
const seancesDuJour = computed(() => seancesParJour.value[jourChoisi.value] ?? []);
const estSpectateur = computed(() => utilisateurStore.utilisateur?.role === "spectateur");
const maximumPlaces = computed(() => Math.min(6, seanceChoisie.value?.places_restantes ?? 1));

// Les cinémas qui jouent ce film : on retire les doublons grâce à l'id
const cinemas = computed(() => {
  const parId = new Map();
  for (const seance of seances.value) parId.set(seance.cinema.id, seance.cinema);
  return [...parId.values()];
});

// Films similaires : même genre, sans le film actuel. S'il n'y en a pas (genre unique),
// on propose les autres films de l'affiche plutôt qu'une section vide.
const filmsSimilaires = computed(() => {
  const autres = tousLesFilms.value.filter((f) => f.id !== film.value?.id);
  const memeGenre = autres.filter((f) => f.genre === film.value?.genre);
  return (memeGenre.length > 0 ? memeGenre : autres).slice(0, 5);
});

function formaterJour(jour) {
  return new Date(jour + "T12:00:00").toLocaleDateString("fr-FR", { weekday: "short", day: "numeric", month: "short" });
}

function formaterHeure(dateHeure) {
  return new Date(dateHeure).toLocaleTimeString("fr-FR", { hour: "2-digit", minute: "2-digit" });
}

function formaterDateSortie(date) {
  return new Date(date).toLocaleDateString("fr-FR", { day: "numeric", month: "long", year: "numeric" });
}

async function charger() {
  chargement.value = true;
  seanceChoisie.value = null;
  const id = Number(route.params.id);
  // Pas d'endpoint « un seul film » : on prend la liste et on cherche (peu de films, c'est léger)
  tousLesFilms.value = await listerFilms();
  film.value = tousLesFilms.value.find((f) => f.id === id) ?? null;

  // Film inconnu : on n'appelle pas l'API des séances (elle répondrait 404), la page affiche « Film introuvable »
  if (film.value) {
    seances.value = await listerSeancesDuFilm(id);
    jourChoisi.value = jours.value[0] ?? null;
  }
  chargement.value = false;
}

// immediate : charge dès l'ouverture de la page. Et surtout, recharge quand on clique sur un
// film similaire : la page reste la même, seul l'id dans l'adresse change.
watch(() => route.params.id, charger, { immediate: true });

function choisirSeance(seance) {
  // Pas connecté : on envoie vers la connexion
  if (!utilisateurStore.utilisateur) {
    routeur.push({ name: "connexion" });
    return;
  }
  seanceChoisie.value = seance;
  nombrePlaces.value = 1;
  messageErreur.value = "";
  reservationFaite.value = null;
}

async function confirmer() {
  messageErreur.value = "";
  envoiEnCours.value = true;
  try {
    reservationFaite.value = await reserver(seanceChoisie.value.id, nombrePlaces.value);
  } catch (erreur) {
    messageErreur.value = erreur.erreurs?.nombre_places?.[0] ?? erreur.message;
  } finally {
    envoiEnCours.value = false;
    // On recharge pour afficher les places restantes à jour
    seances.value = await listerSeancesDuFilm(film.value.id);
  }
}
</script>

<template>
  <section class="mx-auto max-w-6xl px-6 py-12">
    <p v-if="chargement" class="text-texte-secondaire">Chargement…</p>
    <p v-else-if="!film" class="text-texte-secondaire">Film introuvable.</p>

    <template v-else>
      <!-- En-tête : affiche + informations -->
      <div class="grid gap-8 md:grid-cols-[280px_1fr]">
        <img :src="film.affiche_chemin" :alt="'Affiche de ' + film.titre" class="aspect-[2/3] w-full rounded-lg object-cover" />

        <div>
          <span class="inline-block rounded-full bg-orange px-3 py-1 text-sm font-extrabold capitalize text-texte-sur-orange">
            {{ film.genre }}
          </span>
          <h1 class="mt-3 text-5xl font-extrabold">{{ film.titre }}</h1>

          <dl class="mt-4 grid grid-cols-[auto_1fr] gap-x-6 gap-y-1 text-texte-secondaire">
            <dt>Durée</dt>
            <dd class="text-white">{{ film.duree_minutes }} min</dd>
            <template v-if="film.realisateur">
              <dt>Réalisé par</dt>
              <dd class="text-white">{{ film.realisateur }}</dd>
            </template>
            <template v-if="film.acteurs">
              <dt>Avec</dt>
              <dd class="text-white">{{ film.acteurs }}</dd>
            </template>
            <dt>Sortie</dt>
            <dd class="text-white">{{ formaterDateSortie(film.date_sortie) }}</dd>
          </dl>

          <h2 class="mt-8 text-2xl font-bold">Synopsis</h2>
          <p class="mt-2 max-w-2xl leading-relaxed text-texte-secondaire">
            {{ film.synopsis ?? "Le synopsis de ce film n'est pas encore disponible." }}
          </p>

          <template v-if="cinemas.length">
            <h2 class="mt-8 text-2xl font-bold">Où le voir</h2>
            <ul class="mt-2 flex flex-wrap gap-2">
              <li v-for="cinema in cinemas" :key="cinema.id">
                <RouterLink
                  :to="{ name: 'cinema', params: { id: cinema.id } }"
                  class="block rounded-full bg-surface px-4 py-1.5 text-sm hover:text-orange"
                >
                  {{ cinema.nom }} · {{ cinema.ville }}
                </RouterLink>
              </li>
            </ul>
          </template>
        </div>
      </div>

      <!-- Séances -->
      <h2 class="mt-12 mb-4 text-3xl font-extrabold">Séances</h2>

      <p v-if="jours.length === 0" class="text-texte-secondaire">Aucune séance à venir pour ce film.</p>

      <template v-else>
        <div class="mb-4 flex flex-wrap gap-2">
          <button
            v-for="jour in jours"
            :key="jour"
            type="button"
            class="rounded-full px-4 py-1.5 text-sm"
            :class="jour === jourChoisi ? 'bg-orange font-bold text-texte-sur-orange' : 'bg-surface'"
            @click="jourChoisi = jour"
          >
            {{ formaterJour(jour) }}
          </button>
        </div>

        <ul class="grid gap-3">
          <li v-for="seance in seancesDuJour" :key="seance.id" class="flex items-center justify-between rounded-lg bg-surface p-4">
            <div>
              <p class="font-bold">{{ formaterHeure(seance.date_heure) }} · {{ seance.version }}</p>
              <p class="text-sm text-texte-secondaire">{{ seance.cinema.nom }} — {{ seance.cinema.ville }} · {{ seance.salle }}</p>
            </div>

            <div class="text-right">
              <p class="mb-1 text-sm" :class="seance.places_restantes === 0 ? 'text-orange-fonce' : 'text-texte-secondaire'">
                {{ seance.places_restantes === 0 ? "Complet" : seance.places_restantes + " places" }}
              </p>
              <button
                v-if="seance.places_restantes > 0 && (!utilisateurStore.utilisateur || estSpectateur)"
                type="button"
                class="rounded-md bg-orange px-4 py-1.5 text-sm font-extrabold text-texte-sur-orange"
                @click="choisirSeance(seance)"
              >
                Réserver
              </button>
            </div>
          </li>
        </ul>
      </template>

      <!-- Le panneau de réservation -->
      <section v-if="seanceChoisie" class="mt-8 rounded-lg bg-barre p-5">
        <template v-if="reservationFaite">
          <h3 class="text-lg font-bold">Réservation confirmée</h3>
          <p class="mt-2">Votre code :</p>
          <p class="my-2 text-3xl font-extrabold tracking-widest text-orange">{{ reservationFaite.code }}</p>
          <p class="text-sm text-texte-secondaire">
            {{ reservationFaite.nombre_places }} place(s) à régler à l'accueil du cinéma. Annulation possible jusqu'à 1 h avant la séance.
          </p>
          <RouterLink :to="{ name: 'mes-reservations' }" class="mt-3 inline-block text-orange underline">Voir mes réservations</RouterLink>
        </template>

        <template v-else>
          <h3 class="text-lg font-bold">{{ seanceChoisie.cinema.nom }} · {{ formaterHeure(seanceChoisie.date_heure) }}</h3>

          <label class="mt-4 block text-sm text-texte-secondaire" for="nombre_places">Nombre de places (6 maximum)</label>
          <input
            id="nombre_places"
            v-model.number="nombrePlaces"
            type="number"
            min="1"
            :max="maximumPlaces"
            class="mt-1 w-24 rounded-md bg-fond p-2"
          />

          <p class="mt-3 text-sm text-texte-secondaire">Le paiement se fait à l'accueil du cinéma.</p>
          <p v-if="messageErreur" class="mt-3 text-sm text-orange">{{ messageErreur }}</p>

          <div class="mt-4 flex gap-3">
            <button
              type="button"
              class="rounded-md bg-orange px-5 py-2 font-extrabold text-texte-sur-orange disabled:opacity-50"
              :disabled="envoiEnCours"
              @click="confirmer"
            >
              Confirmer la réservation
            </button>
            <button type="button" class="rounded-md bg-surface px-5 py-2" @click="seanceChoisie = null">Annuler</button>
          </div>
        </template>
      </section>

      <!-- Films similaires -->
      <section v-if="filmsSimilaires.length" class="mt-14">
        <h2 class="mb-4 text-3xl font-extrabold">Vous aimerez aussi</h2>
        <div class="grid grid-cols-2 gap-6 md:grid-cols-4 lg:grid-cols-5">
          <RouterLink v-for="similaire in filmsSimilaires" :key="similaire.id" :to="{ name: 'film', params: { id: similaire.id } }">
            <img :src="similaire.affiche_chemin" :alt="'Affiche de ' + similaire.titre" class="aspect-[2/3] w-full rounded-lg object-cover" />
            <p class="mt-2 font-bold">{{ similaire.titre }}</p>
            <p class="text-sm capitalize text-texte-secondaire">{{ similaire.genre }} · {{ similaire.duree_minutes }} min</p>
          </RouterLink>
        </div>
      </section>
    </template>
  </section>
</template>