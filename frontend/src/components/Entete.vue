<script setup>
import { computed } from "vue";
import { RouterLink, useRouter } from "vue-router";
import { useUtilisateurStore } from "@/stores/utilisateur";

const utilisateurStore = useUtilisateurStore();
const routeur = useRouter();

// Les liens de navigation. Pour en ajouter un : une ligne ici, dès que la page existe.
// "reserve" limite un lien à un type de compte (comme dans la maquette : seul le
// gérant voit « Espace gérant »). L'API vérifiera aussi les droits, pas seulement l'affichage.
const tousLesLiens = [
  { texte: "Accueil", route: "accueil" },
  // { texte: "Films", route: "films" },                                  // étape 5
  // { texte: "Cinémas", route: "cinemas" },                              // étape 5
  // { texte: "Mes réservations", route: "mes-reservations", reserve: "spectateur" },   // étape 6
  // { texte: "Espace gérant", route: "espace-gerant", reserve: "gerant" },             // étape 6
];

// computed : se recalcule tout seul quand la personne se connecte ou se déconnecte
const liens = computed(() =>
  tousLesLiens.filter((lien) => !lien.reserve || lien.reserve === utilisateurStore.utilisateur?.role),
);

async function deconnecter() {
  await utilisateurStore.seDeconnecter();
  routeur.push({ name: "accueil" });
}
</script>

<template>
  <header class="border-b border-orange bg-barre">
    <div class="mx-auto flex min-h-20 max-w-6xl flex-wrap items-center justify-between gap-x-8 gap-y-3 px-6">
      <RouterLink :to="{ name: 'accueil' }" aria-label="Cinemax, retour à l'accueil" class="flex items-center gap-2.5">
        <svg width="32" height="32" viewBox="0 0 32 32" aria-hidden="true">
          <rect width="32" height="32" rx="8" fill="#FF8A1F" />
          <polygon points="12,9 12,23 24,16" fill="#1A0F05" />
        </svg>
        <span class="text-2xl font-extrabold tracking-[0.14em]">CINEMAX</span>
      </RouterLink>

      <nav aria-label="Navigation principale" class="flex flex-wrap items-stretch gap-x-8">
        <!-- exact-active-class : le lien de la page où l'on se trouve est souligné en orange -->
        <RouterLink
          v-for="lien in liens"
          :key="lien.route"
          :to="{ name: lien.route }"
          class="-mb-px flex min-h-20 items-center border-b-[3px] text-lg font-semibold"
          active-class="border-transparent text-texte-secondaire"
          exact-active-class="!border-orange !text-white"
        >
          {{ lien.texte }}
        </RouterLink>
      </nav>

      <div class="flex flex-wrap items-center gap-3">
        <!-- La cloche de notifications viendra ici (étape 8) -->

        <!-- Connecté : le nom, puis le bouton de déconnexion -->
        <template v-if="utilisateurStore.utilisateur">
          <span class="text-texte-secondaire">{{ utilisateurStore.utilisateur.nom }}</span>
          <button type="button" class="min-h-11 rounded-md border-2 border-white px-5 text-[15px] font-bold" @click="deconnecter">
            Déconnexion
          </button>
        </template>

        <!-- Pas connecté : connexion et inscription -->
        <template v-else>
          <RouterLink :to="{ name: 'connexion' }" class="flex min-h-11 items-center rounded-md border-2 border-white px-5 text-[15px] font-bold">
            Se connecter
          </RouterLink>
          <RouterLink :to="{ name: 'inscription' }" class="flex min-h-11 items-center rounded-md bg-orange px-5 text-[15px] font-extrabold text-texte-sur-orange">
            Créer un compte
          </RouterLink>
        </template>
      </div>
    </div>
  </header>
</template>