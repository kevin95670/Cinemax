<script setup>
import { computed, ref, watch } from "vue";
import { RouterLink, useRoute, useRouter } from "vue-router";
import { listerFilms } from "@/api/films";
import { listerSeancesDuFilm } from "@/api/seances";
import { listerCinemasProches } from "@/api/position";
import { reserver } from "@/api/reservations";
import { usePositionStore } from "@/stores/position";
import { useUtilisateurStore } from "@/stores/utilisateur";
import { analyserBandeAnnonce } from "@/outils/bandeAnnonce";
import { creerFiltresVides, filtrerSeances, filtresActifs } from "@/outils/filtresSeances";
import ChoixPosition from "@/components/ChoixPosition.vue";
import AlerteFilm from "@/components/AlerteFilm.vue";
import AlertePlace from "@/components/AlertePlace.vue";
import BoutonFavori from "@/components/BoutonFavori.vue";
import AvisFilm from "@/components/AvisFilm.vue";
import FiltresSeances from "@/components/FiltresSeances.vue";

const route = useRoute();
const routeur = useRouter();
const utilisateurStore = useUtilisateurStore();
const positionStore = usePositionStore();

const RAYONS = [10, 25, 50, 100];

const film = ref(null);
const tousLesFilms = ref([]);
const seances = ref([]);
const chargement = ref(true);
const jourChoisi = ref(null);

// Les filtres de séances : version, moment de la journée, services du cinéma
const filtres = ref(creerFiltresVides());

// Proximité : le rayon choisi (10, 25, 50, 100 ou "tous") et les cinémas proches renvoyés par l'API.
// cinemasProches vaut null tant qu'on n'a pas de position : alors on ne filtre rien.
const rayon = ref(25);
const cinemasProches = ref(null);

// La séance sur laquelle on réserve, le nombre de places, le résultat
const seanceChoisie = ref(null);
const nombrePlaces = ref(1);
const messageErreur = ref("");
const reservationFaite = ref(null);
const envoiEnCours = ref(false);

// Message affiché au-dessus des séances quand une réservation est impossible pour ce compte
const avertissement = ref("");

// id du cinéma → distance en km (seulement pour les cinémas renvoyés par l'API)
const distances = computed(() => new Map((cinemasProches.value ?? []).map((cinema) => [cinema.id, cinema.distance_km])));

// La bande-annonce : lecteur intégré (YouTube, Vimeo), simple lien, ou rien
const bandeAnnonce = computed(() => analyserBandeAnnonce(film.value?.bande_annonce_url));

// Les séances à venir dans le rayon choisi, avant les filtres de version / moment / services.
const seancesDansLeRayon = computed(() => {
  // On cache les séances déjà commencées : la page peut être restée ouverte longtemps
  const aVenir = seances.value.filter((seance) => new Date(seance.date_heure) > new Date());

  if (cinemasProches.value === null || rayon.value === "tous") return aVenir;
  return aVenir.filter((seance) => distances.value.has(seance.cinema.id));
});

// Les séances montrées : celles du rayon qui respectent aussi les filtres.
const seancesAffichees = computed(() => filtrerSeances(seancesDansLeRayon.value, filtres.value));
const filtresSontActifs = computed(() => filtresActifs(filtres.value));

// Séances groupées par jour : { "2026-11-29": [séance, …], … }
// Dans un jour : du cinéma le plus proche au plus loin (s'il y a une position), puis par heure.
const seancesParJour = computed(() => {
  const groupes = {};
  for (const seance of seancesAffichees.value) {
    const jour = seance.date_heure.slice(0, 10);
    (groupes[jour] ??= []).push(seance);
  }
  for (const liste of Object.values(groupes)) {
    liste.sort(
      (a, b) =>
        (distances.value.get(a.cinema.id) ?? Infinity) - (distances.value.get(b.cinema.id) ?? Infinity) ||
        new Date(a.date_heure) - new Date(b.date_heure),
    );
  }
  return groupes;
});

const jours = computed(() => Object.keys(seancesParJour.value).sort());
// Le jour affiché : celui choisi s'il existe encore (un filtre peut le faire disparaître), sinon le premier
const jourActif = computed(() => (jours.value.includes(jourChoisi.value) ? jourChoisi.value : (jours.value[0] ?? null)));
const seancesDuJour = computed(() => seancesParJour.value[jourActif.value] ?? []);

const estSpectateur = computed(() => utilisateurStore.utilisateur?.role === "spectateur");
const maximumPlaces = computed(() => Math.min(6, seanceChoisie.value?.places_restantes ?? 1));

// Les cinémas qui jouent le film (dans le rayon, avec les filtres), du plus proche au plus loin
const cinemas = computed(() => {
  const parId = new Map();
  for (const seance of seancesAffichees.value) parId.set(seance.cinema.id, seance.cinema);
  return [...parId.values()].sort((a, b) => (distances.value.get(a.id) ?? Infinity) - (distances.value.get(b.id) ?? Infinity));
});

// Le cinéma le plus proche qui joue le film, avec sa prochaine séance
const plusProche = computed(() => {
  if (cinemasProches.value === null) return null;
  const premier = cinemas.value.find((cinema) => distances.value.has(cinema.id));
  if (!premier) return null;

  const dates = seancesAffichees.value.filter((s) => s.cinema.id === premier.id).map((s) => new Date(s.date_heure));
  return { cinema: premier, distance: distances.value.get(premier.id), prochaineSeance: new Date(Math.min(...dates)) };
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

function formaterDateEtHeure(date) {
  return date.toLocaleString("fr-FR", { weekday: "long", day: "numeric", month: "long", hour: "2-digit", minute: "2-digit" });
}

function formaterDateSortie(date) {
  return new Date(date).toLocaleDateString("fr-FR", { day: "numeric", month: "long", year: "numeric" });
}

function formaterDistance(km) {
  return km.toLocaleString("fr-FR", { maximumFractionDigits: 1 }) + " km";
}

async function charger() {
  chargement.value = true;
  seanceChoisie.value = null;
  avertissement.value = "";
  filtres.value = creerFiltresVides();
  const id = Number(route.params.id);
  // Pas d'endpoint « un seul film » : on prend la liste et on cherche (peu de films, c'est léger)
  tousLesFilms.value = await listerFilms();
  film.value = tousLesFilms.value.find((f) => f.id === id) ?? null;

  // Film inconnu : on n'appelle pas l'API des séances (elle répondrait 404)
  if (film.value) seances.value = await listerSeancesDuFilm(id);
  chargement.value = false;
}

// immediate : charge dès l'ouverture de la page. Et recharge quand on clique sur un film similaire :
// la page reste la même, seul l'id dans l'adresse change.
watch(() => route.params.id, charger, { immediate: true });

// Dès qu'on a une position (ou qu'elle change) ou que le rayon change, on redemande les cinémas proches.
// "tous" : on demande quand même 100 km pour avoir les distances, mais on ne filtre pas.
async function chargerProximite() {
  const position = positionStore.position;
  if (!position) {
    cinemasProches.value = null;
    return;
  }
  try {
    cinemasProches.value = await listerCinemasProches(position.latitude, position.longitude, rayon.value === "tous" ? 100 : rayon.value);
  } catch {
    cinemasProches.value = null;
  }
}
watch([() => positionStore.position, rayon], chargerProximite, { immediate: true });

const messageAucuneSeance = computed(() => {
  if (cinemasProches.value !== null && seances.value.length > 0 && rayon.value !== "tous") {
    return `Aucun cinéma à moins de ${rayon.value} km ne joue ce film. Essayez un rayon plus grand.`;
  }
  return "Aucune séance à venir pour ce film.";
});

function choisirSeance(seance) {
  avertissement.value = "";

  // Pas connecté : on envoie vers la connexion, en retenant la page du film pour y revenir ensuite
  if (!utilisateurStore.utilisateur) {
    routeur.push({ name: "connexion", query: { retour: route.fullPath } });
    return;
  }

  // Connecté mais pas spectateur (un gérant) : il ne peut pas réserver
  if (!estSpectateur.value) {
    avertissement.value = "Seuls les comptes spectateur peuvent réserver des places. Connectez-vous avec un compte spectateur.";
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

          <BoutonFavori :film-id="film.id" class="mt-3" />

          <RouterLink
            v-if="film.cree_par_id && film.cree_par_id === utilisateurStore.utilisateur?.id"
            :to="{ name: 'modifier-film', params: { id: film.id } }"
            class="mt-3 inline-block rounded-md bg-surface px-4 py-1.5 text-sm hover:text-orange"
          >
            Modifier ce film
          </RouterLink>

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
                  <span v-if="distances.has(cinema.id)" class="text-texte-secondaire">· {{ formaterDistance(distances.get(cinema.id)) }}</span>
                </RouterLink>
              </li>
            </ul>
          </template>
        </div>
      </div>

      <!-- Bande-annonce -->
      <section v-if="bandeAnnonce" class="mt-12">
        <h2 class="mb-4 text-3xl font-extrabold">Bande-annonce</h2>

        <div v-if="bandeAnnonce.type === 'integree'" class="aspect-video w-full max-w-3xl overflow-hidden rounded-lg bg-surface">
          <iframe
            :src="bandeAnnonce.adresse"
            :title="'Bande-annonce de ' + film.titre"
            class="h-full w-full"
            loading="lazy"
            allowfullscreen
            allow="encrypted-media; picture-in-picture; fullscreen"
            referrerpolicy="strict-origin-when-cross-origin"
          ></iframe>
        </div>

        <a
          v-else
          :href="bandeAnnonce.adresse"
          target="_blank"
          rel="noopener noreferrer"
          class="inline-block rounded-full bg-surface px-6 py-3 font-bold hover:text-orange"
        >
          ▶ Voir la bande-annonce
        </a>
      </section>

      <!-- Séances -->
      <h2 class="mt-12 mb-4 text-3xl font-extrabold">Séances</h2>

      <!-- Près de chez vous -->
      <div class="mb-6 rounded-lg bg-surface p-4">
        <template v-if="!positionStore.position">
          <p class="font-bold">Où voir ce film près de chez vous ?</p>
          <p class="mt-1 mb-3 text-sm text-texte-secondaire">
            Donnez votre position ou votre ville pour classer les cinémas du plus proche au plus loin. Elle ne sert qu'à calculer les distances.
          </p>
          <ChoixPosition />
        </template>

        <template v-else>
          <div class="mb-4 flex flex-wrap items-center gap-3">
            <label for="rayon" class="text-sm text-texte-secondaire">
              Autour de {{ positionStore.nomDuLieu ?? "vous" }}, dans un rayon de
            </label>
            <select id="rayon" v-model="rayon" class="rounded-md bg-fond p-2">
              <option v-for="valeur in RAYONS" :key="valeur" :value="valeur">{{ valeur }} km</option>
              <option value="tous">Tous les cinémas</option>
            </select>
          </div>

          <ChoixPosition dejaLocalise />

          <p v-if="plusProche" class="mt-4">
            Le plus proche :
            <RouterLink :to="{ name: 'cinema', params: { id: plusProche.cinema.id } }" class="font-bold text-orange hover:underline">
              {{ plusProche.cinema.nom }}
            </RouterLink>
            à {{ formaterDistance(plusProche.distance) }}. Prochaine séance : {{ formaterDateEtHeure(plusProche.prochaineSeance) }}.
          </p>
        </template>
      </div>

      <!-- Filtres : seulement s'il y a des séances à filtrer -->
      <FiltresSeances v-if="seancesDansLeRayon.length > 0" v-model="filtres" avec-services />

      <!-- Aucune séance affichée -->
      <template v-if="jours.length === 0">
        <!-- Il y a des séances, mais les filtres les cachent toutes -->
        <div v-if="seancesDansLeRayon.length > 0">
          <p class="text-texte-secondaire">Aucune séance ne correspond à ces filtres.</p>
          <button type="button" class="mt-2 text-sm underline hover:text-orange" @click="filtres = creerFiltresVides()">
            Réinitialiser les filtres
          </button>
        </div>

        <!-- Aucune séance : on le dit, et on propose d'être prévenu quand le film sortira -->
        <template v-else>
          <p class="text-texte-secondaire">{{ messageAucuneSeance }}</p>
          <AlerteFilm :film-id="film.id" :rayon-km="rayon === 'tous' ? 100 : rayon" />
        </template>
      </template>

      <template v-else>
        <div class="mb-4 flex flex-wrap gap-2">
          <button
            v-for="jour in jours"
            :key="jour"
            type="button"
            class="rounded-full px-4 py-1.5 text-sm"
            :class="jour === jourActif ? 'bg-orange font-bold text-texte-sur-orange' : 'bg-surface'"
            @click="jourChoisi = jour"
          >
            {{ formaterJour(jour) }}
          </button>
        </div>

        <p v-if="avertissement" class="mb-3 rounded-lg bg-barre p-3 text-sm text-orange">{{ avertissement }}</p>

        <ul class="grid gap-3">
          <li v-for="seance in seancesDuJour" :key="seance.id" class="overflow-hidden rounded-lg bg-surface">
            <div class="flex items-center justify-between p-4">
              <div>
                <p class="font-bold">{{ formaterHeure(seance.date_heure) }} · {{ seance.version }}</p>
                <p class="text-sm text-texte-secondaire">
                  {{ seance.cinema.nom }} — {{ seance.cinema.ville }} · {{ seance.salle }}
                  <span v-if="distances.has(seance.cinema.id)">· à {{ formaterDistance(distances.get(seance.cinema.id)) }}</span>
                </p>
              </div>

              <div class="text-right">
                <p class="mb-1 text-sm" :class="seance.places_restantes === 0 ? 'text-orange-fonce' : 'text-texte-secondaire'">
                  {{ seance.places_restantes === 0 ? "Complet" : seance.places_restantes + " places" }}
                </p>
                <!-- Le bouton disparaît tant que le panneau de CETTE séance est ouvert -->
                <button
                  v-if="seance.places_restantes > 0 && seanceChoisie?.id !== seance.id"
                  type="button"
                  class="rounded-md bg-orange px-4 py-1.5 text-sm font-extrabold text-texte-sur-orange"
                  @click="choisirSeance(seance)"
                >
                  Réserver
                </button>
                <!-- Séance complète : on propose d'être prévenu si une place se libère -->
                <AlertePlace v-if="seance.places_restantes === 0" :seance-id="seance.id" />
              </div>
            </div>

            <!-- Le panneau de réservation s'ouvre juste sous la séance choisie -->
            <div v-if="seanceChoisie?.id === seance.id" class="border-t border-orange bg-barre p-5">
              <template v-if="reservationFaite">
                <h3 class="text-lg font-bold">Réservation confirmée</h3>
                <p class="mt-2">Votre code :</p>
                <p class="my-2 text-3xl font-extrabold tracking-widest text-orange">{{ reservationFaite.code }}</p>
                <p class="text-sm text-texte-secondaire">
                  {{ reservationFaite.nombre_places }} place(s) à régler à l'accueil du cinéma. Annulation possible jusqu'à 1 h avant la séance.
                </p>
                <div class="mt-4 flex flex-wrap items-center gap-4">
                  <RouterLink :to="{ name: 'mes-reservations' }" class="text-orange underline">Voir mes réservations</RouterLink>
                  <button type="button" class="rounded-md bg-surface px-5 py-2" @click="seanceChoisie = null">Fermer</button>
                </div>
              </template>

              <template v-else>
                <h3 class="text-lg font-bold">Réserver pour {{ formaterHeure(seance.date_heure) }} · {{ seance.cinema.nom }}</h3>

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
            </div>
          </li>
        </ul>
      </template>

      <!-- Avis -->
      <AvisFilm :film-id="film.id" />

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