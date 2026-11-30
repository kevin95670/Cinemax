<script setup>
import { computed, onBeforeUnmount, ref } from "vue";
import { RouterLink, useRoute, useRouter } from "vue-router";
import { creerFilm, deposerAffiche, listerFilms, modifierFilm } from "@/api/films";
import { useUtilisateurStore } from "@/stores/utilisateur";

const GENRES = [
  { valeur: "thriller", nom: "Thriller" },
  { valeur: "drame", nom: "Drame" },
  { valeur: "comedie", nom: "Comédie" },
  { valeur: "science-fiction", nom: "Science-fiction" },
  { valeur: "aventure", nom: "Aventure" },
  { valeur: "animation", nom: "Animation" },
  { valeur: "documentaire", nom: "Documentaire" },
  { valeur: "autre", nom: "Autre" },
];
const TYPES_ACCEPTES = ["image/jpeg", "image/png", "image/webp"];
const TAILLE_MAXIMUM = 2 * 1024 * 1024; // 2 Mo, comme côté serveur

const route = useRoute();
const routeur = useRouter();
const utilisateurStore = useUtilisateurStore();

// filmId : l'id du film en cours (modification), ou null tant qu'il n'est pas créé.
// Il se remplit aussi après la création : si l'envoi de l'affiche échoue, on ne recrée pas le film.
const filmId = ref(route.params.id ? Number(route.params.id) : null);
const enEdition = computed(() => filmId.value !== null);

const chargement = ref(enEdition.value);
const interdit = ref(false);
const envoiEnCours = ref(false);
const messageErreur = ref("");
const erreurs = ref({});

const formulaire = ref({
  titre: "",
  genre: "drame",
  dureeMinutes: 100,
  dateSortie: "",
  realisateur: "",
  acteurs: "",
  synopsis: "",
  bandeAnnonceUrl: "",
});

// L'affiche : celle déjà enregistrée, le fichier choisi et son aperçu
const afficheActuelle = ref(null);
const fichier = ref(null);
const apercu = ref(null);
const erreurAffiche = ref("");

function erreur(champ) {
  return erreurs.value[champ]?.[0] ?? "";
}

async function charger() {
  if (!enEdition.value) return;

  // Pas d'endpoint « un seul film » : on prend la liste et on cherche
  const films = await listerFilms();
  const film = films.find((f) => f.id === filmId.value);

  // Seul le gérant qui a ajouté le film peut le modifier (le serveur le vérifie aussi)
  if (!film || film.cree_par_id !== utilisateurStore.utilisateur?.id) {
    interdit.value = true;
    chargement.value = false;
    return;
  }

  formulaire.value = {
    titre: film.titre,
    genre: film.genre,
    dureeMinutes: film.duree_minutes,
    dateSortie: film.date_sortie.slice(0, 10),
    realisateur: film.realisateur ?? "",
    acteurs: film.acteurs ?? "",
    synopsis: film.synopsis ?? "",
    bandeAnnonceUrl: film.bande_annonce_url ?? "",
  };
  afficheActuelle.value = film.affiche_chemin;
  chargement.value = false;
}
charger();

function oublierApercu() {
  if (apercu.value) URL.revokeObjectURL(apercu.value);
  apercu.value = null;
}
onBeforeUnmount(oublierApercu);

function choisirFichier(evenement) {
  erreurAffiche.value = "";
  oublierApercu();
  fichier.value = null;

  const choisi = evenement.target.files[0];
  if (!choisi) return;

  // Les mêmes vérifications que le serveur, pour répondre tout de suite
  if (!TYPES_ACCEPTES.includes(choisi.type)) {
    erreurAffiche.value = "L'affiche doit être une image JPEG, PNG ou WebP.";
    return;
  }
  if (choisi.size > TAILLE_MAXIMUM) {
    erreurAffiche.value = "L'affiche ne doit pas dépasser 2 Mo.";
    return;
  }

  fichier.value = choisi;
  apercu.value = URL.createObjectURL(choisi);
}

async function enregistrer() {
  messageErreur.value = "";
  erreurs.value = {};
  envoiEnCours.value = true;

  const f = formulaire.value;
  const donnees = {
    titre: f.titre,
    genre: f.genre,
    duree_minutes: Number(f.dureeMinutes) || 0,
    date_sortie: f.dateSortie || null,
    synopsis: f.synopsis || null,
    realisateur: f.realisateur || null,
    acteurs: f.acteurs || null,
    bande_annonce_url: f.bandeAnnonceUrl || null,
  };

  // 1) Le film
  try {
    const film = enEdition.value ? await modifierFilm(filmId.value, donnees) : await creerFilm(donnees);
    filmId.value = film.id;
  } catch (e) {
    erreurs.value = e.erreurs ?? {};
    messageErreur.value = e.message;
    envoiEnCours.value = false;
    return;
  }

  // 2) L'affiche, si on en a choisi une
  if (fichier.value) {
    try {
      await deposerAffiche(filmId.value, fichier.value);
    } catch (e) {
      messageErreur.value = "Le film est enregistré, mais l'affiche n'a pas pu être envoyée : " + (e.erreurs?.affiche?.[0] ?? e.message);
      envoiEnCours.value = false;
      return;
    }
  }

  envoiEnCours.value = false;
  routeur.push({ name: "film", params: { id: filmId.value } });
}
</script>

<template>
  <section class="mx-auto max-w-3xl px-6 py-12">
    <RouterLink :to="{ name: 'espace-gerant' }" class="text-sm text-texte-secondaire hover:text-orange">← Mes cinémas</RouterLink>

    <h1 class="mt-3 text-4xl font-extrabold">{{ enEdition ? "Modifier le film" : "Ajouter un film" }}</h1>

    <p v-if="chargement" class="mt-6 text-texte-secondaire">Chargement…</p>
    <p v-else-if="interdit" class="mt-6 text-texte-secondaire">Ce film n'existe pas, ou vous n'en êtes pas le créateur : vous ne pouvez pas le modifier.</p>

    <form v-else class="mt-6 grid gap-5 rounded-lg bg-surface p-6" @submit.prevent="enregistrer">
      <div>
        <label for="titre" class="block text-sm text-texte-secondaire">Titre</label>
        <input id="titre" v-model="formulaire.titre" type="text" class="mt-1 w-full rounded-md bg-fond p-2" />
        <p v-if="erreur('titre')" class="mt-1 text-sm text-orange">{{ erreur("titre") }}</p>
      </div>

      <div class="grid gap-5 md:grid-cols-3">
        <div>
          <label for="genre" class="block text-sm text-texte-secondaire">Genre</label>
          <select id="genre" v-model="formulaire.genre" class="mt-1 w-full rounded-md bg-fond p-2">
            <option v-for="genre in GENRES" :key="genre.valeur" :value="genre.valeur">{{ genre.nom }}</option>
          </select>
          <p v-if="erreur('genre')" class="mt-1 text-sm text-orange">{{ erreur("genre") }}</p>
        </div>

        <div>
          <label for="duree" class="block text-sm text-texte-secondaire">Durée (minutes)</label>
          <input id="duree" v-model.number="formulaire.dureeMinutes" type="number" min="1" max="600" class="mt-1 w-full rounded-md bg-fond p-2" />
          <p v-if="erreur('duree_minutes')" class="mt-1 text-sm text-orange">{{ erreur("duree_minutes") }}</p>
        </div>

        <div>
          <label for="sortie" class="block text-sm text-texte-secondaire">Date de sortie</label>
          <input id="sortie" v-model="formulaire.dateSortie" type="date" class="mt-1 w-full rounded-md bg-fond p-2" />
          <p v-if="erreur('date_sortie')" class="mt-1 text-sm text-orange">{{ erreur("date_sortie") }}</p>
        </div>
      </div>

      <div class="grid gap-5 md:grid-cols-2">
        <div>
          <label for="realisateur" class="block text-sm text-texte-secondaire">Réalisateur (facultatif)</label>
          <input id="realisateur" v-model="formulaire.realisateur" type="text" class="mt-1 w-full rounded-md bg-fond p-2" />
          <p v-if="erreur('realisateur')" class="mt-1 text-sm text-orange">{{ erreur("realisateur") }}</p>
        </div>

        <div>
          <label for="acteurs" class="block text-sm text-texte-secondaire">Acteurs (facultatif)</label>
          <input id="acteurs" v-model="formulaire.acteurs" type="text" placeholder="Léa Marchand, Idris Okoye" class="mt-1 w-full rounded-md bg-fond p-2" />
          <p v-if="erreur('acteurs')" class="mt-1 text-sm text-orange">{{ erreur("acteurs") }}</p>
        </div>
      </div>

      <div>
        <label for="synopsis" class="block text-sm text-texte-secondaire">Synopsis (facultatif)</label>
        <textarea id="synopsis" v-model="formulaire.synopsis" rows="5" class="mt-1 w-full rounded-md bg-fond p-2"></textarea>
        <p v-if="erreur('synopsis')" class="mt-1 text-sm text-orange">{{ erreur("synopsis") }}</p>
      </div>

      <div>
        <label for="bande_annonce" class="block text-sm text-texte-secondaire">Lien de la bande-annonce (facultatif)</label>
        <input id="bande_annonce" v-model="formulaire.bandeAnnonceUrl" type="url" placeholder="https://…" class="mt-1 w-full rounded-md bg-fond p-2" />
        <p v-if="erreur('bande_annonce_url')" class="mt-1 text-sm text-orange">{{ erreur("bande_annonce_url") }}</p>
      </div>

<div>
        <p class="block text-sm text-texte-secondaire">Affiche (JPEG, PNG ou WebP, 2 Mo maximum)</p>

        <div class="mt-2 flex items-center gap-5">
          <img
            v-if="apercu || afficheActuelle"
            :src="apercu ?? afficheActuelle"
            alt="Aperçu de l'affiche"
            class="aspect-[2/3] w-28 rounded-md object-cover"
          />
          <div
            v-else
            class="flex aspect-[2/3] w-28 items-center justify-center rounded-md border-2 border-dashed border-barre px-2 text-center text-xs text-texte-secondaire"
          >
            Aucune affiche
          </div>

          <div>
            <!-- Le champ natif est caché mais reste utilisable au clavier ; le label joue le rôle du bouton -->
            <input id="affiche" type="file" accept="image/jpeg,image/png,image/webp" class="peer sr-only" @change="choisirFichier" />
            <label
              for="affiche"
              class="inline-block cursor-pointer rounded-md bg-barre px-5 py-2 font-bold hover:text-orange peer-focus-visible:outline-2 peer-focus-visible:outline-orange"
            >
              {{ fichier || afficheActuelle ? "Changer l'affiche" : "Choisir une affiche" }}
            </label>
            <p class="mt-2 text-sm text-texte-secondaire">{{ fichier ? fichier.name : "Aucun nouveau fichier choisi" }}</p>
          </div>
        </div>

        <p v-if="erreurAffiche" class="mt-2 text-sm text-orange">{{ erreurAffiche }}</p>
      </div>

      <p v-if="messageErreur" class="text-orange">{{ messageErreur }}</p>

      <div class="flex items-center gap-4">
        <button type="submit" class="rounded-md bg-orange px-6 py-2 font-extrabold text-texte-sur-orange disabled:opacity-50" :disabled="envoiEnCours">
          {{ enEdition ? "Enregistrer" : "Ajouter le film" }}
        </button>
        <RouterLink :to="{ name: 'espace-gerant' }" class="text-texte-secondaire hover:text-orange">Annuler</RouterLink>
      </div>
    </form>
  </section>
</template>