<script setup>
import { ref } from "vue";
import { creerCinema, modifierCinema } from "@/api/gerant";

// cinema = null : création. cinema = un cinéma : modification (champs préremplis).
const props = defineProps({ cinema: { type: Object, default: null } });
const emit = defineEmits(["enregistre"]);

const SERVICES = [
  { slug: "dolby-atmos", libelle: "Dolby Atmos" },
  { slug: "acces-pmr", libelle: "Accès PMR" },
  { slug: "salle-4dx", libelle: "Salle 4DX" },
  { slug: "bar-confiserie", libelle: "Bar & confiserie" },
  { slug: "parking", libelle: "Parking" },
];

// Le formulaire travaille en euros ; l'API attend des centimes
const nom = ref(props.cinema?.nom ?? "");
const adresse = ref(props.cinema?.adresse ?? "");
const ville = ref(props.cinema?.ville ?? "");
const nombreSalles = ref(props.cinema?.nombre_salles ?? 1);
const tarifPlein = ref(props.cinema ? props.cinema.tarif_plein_centimes / 100 : 11);
const tarifReduit = ref(props.cinema ? props.cinema.tarif_reduit_centimes / 100 : 8);
const services = ref([...(props.cinema?.services ?? [])]);

const erreurs = ref({});
const messageErreur = ref("");
const envoiEnCours = ref(false);

async function envoyer() {
  erreurs.value = {};
  messageErreur.value = "";
  envoiEnCours.value = true;

  const donnees = {
    nom: nom.value,
    adresse: adresse.value,
    ville: ville.value,
    nombre_salles: nombreSalles.value,
    // Math.round : 11.5 * 100 donne parfois 1150.0000000000002 en JavaScript
    tarif_plein_centimes: Math.round(tarifPlein.value * 100),
    tarif_reduit_centimes: Math.round(tarifReduit.value * 100),
    services: services.value,
  };

  try {
    const cinemaEnregistre = props.cinema ? await modifierCinema(props.cinema.id, donnees) : await creerCinema(donnees);
    emit("enregistre", cinemaEnregistre);
  } catch (erreur) {
    erreurs.value = erreur.erreurs ?? {};
    messageErreur.value = erreur.message;
  } finally {
    envoiEnCours.value = false;
  }
}
</script>

<template>
  <form class="grid gap-4 rounded-lg bg-surface p-6" @submit.prevent="envoyer">
    <div>
      <label for="nom" class="block text-sm text-texte-secondaire">Nom du cinéma</label>
      <input id="nom" v-model="nom" type="text" class="mt-1 w-full rounded-md bg-fond p-2" />
      <p v-if="erreurs.nom" class="mt-1 text-sm text-orange">{{ erreurs.nom[0] }}</p>
    </div>

    <div class="grid gap-4 md:grid-cols-2">
      <div>
        <label for="adresse" class="block text-sm text-texte-secondaire">Adresse</label>
        <input id="adresse" v-model="adresse" type="text" class="mt-1 w-full rounded-md bg-fond p-2" />
        <p v-if="erreurs.adresse" class="mt-1 text-sm text-orange">{{ erreurs.adresse[0] }}</p>
      </div>
      <div>
        <label for="ville" class="block text-sm text-texte-secondaire">Ville</label>
        <input id="ville" v-model="ville" type="text" class="mt-1 w-full rounded-md bg-fond p-2" />
        <p v-if="erreurs.ville" class="mt-1 text-sm text-orange">{{ erreurs.ville[0] }}</p>
      </div>
    </div>

    <div class="grid gap-4 md:grid-cols-3">
      <div>
        <label for="salles" class="block text-sm text-texte-secondaire">Nombre de salles</label>
        <input id="salles" v-model.number="nombreSalles" type="number" min="1" class="mt-1 w-full rounded-md bg-fond p-2" />
        <p v-if="erreurs.nombre_salles" class="mt-1 text-sm text-orange">{{ erreurs.nombre_salles[0] }}</p>
      </div>
      <div>
        <label for="plein" class="block text-sm text-texte-secondaire">Tarif plein (€)</label>
        <input id="plein" v-model.number="tarifPlein" type="number" min="0" step="0.5" class="mt-1 w-full rounded-md bg-fond p-2" />
        <p v-if="erreurs.tarif_plein_centimes" class="mt-1 text-sm text-orange">{{ erreurs.tarif_plein_centimes[0] }}</p>
      </div>
      <div>
        <label for="reduit" class="block text-sm text-texte-secondaire">Tarif réduit (€)</label>
        <input id="reduit" v-model.number="tarifReduit" type="number" min="0" step="0.5" class="mt-1 w-full rounded-md bg-fond p-2" />
        <p v-if="erreurs.tarif_reduit_centimes" class="mt-1 text-sm text-orange">{{ erreurs.tarif_reduit_centimes[0] }}</p>
      </div>
    </div>

    <fieldset>
      <legend class="text-sm text-texte-secondaire">Services</legend>
      <div class="mt-2 flex flex-wrap gap-4">
        <label v-for="service in SERVICES" :key="service.slug" class="flex items-center gap-2">
          <!-- v-model sur un tableau : la case cochée ajoute son slug au tableau -->
          <input v-model="services" type="checkbox" :value="service.slug" class="accent-orange" />
          {{ service.libelle }}
        </label>
      </div>
    </fieldset>

    <p class="text-sm text-texte-secondaire">La position du cinéma sur la carte est calculée automatiquement à partir de l'adresse.</p>
    <p v-if="messageErreur && Object.keys(erreurs).length === 0" class="text-sm text-orange">{{ messageErreur }}</p>

    <div>
      <button
        type="submit"
        class="rounded-md bg-orange px-6 py-2 font-extrabold text-texte-sur-orange disabled:opacity-50"
        :disabled="envoiEnCours"
      >
        {{ cinema ? "Enregistrer les modifications" : "Créer mon cinéma" }}
      </button>
    </div>
  </form>
</template>