<script setup>
import { computed, onMounted, onUnmounted, ref, watch } from "vue";
import { RouterLink, useRoute, useRouter } from "vue-router";
import BarreRecherche from "@/components/BarreRecherche.vue";
import { useUtilisateurStore } from "@/stores/utilisateur";
import Cloche from "@/components/Cloche.vue";

const utilisateurStore = useUtilisateurStore();
const routeur = useRouter();
const route = useRoute();

// Les liens de la barre : ceux que tout le monde voit.
const liens = [
  { texte: "Accueil", route: "accueil" },
  { texte: "Cinémas", route: "cinemas" },
  { texte: "Films", route: "films" },
];

// Les liens du menu de la personne connectée. Pour en ajouter un : une ligne ici.
// "reserve" limite un lien à un type de compte. L'API vérifiera aussi les droits,
// pas seulement l'affichage.
const tousLesLiensDuMenu = [
  { texte: "Mon profil", route: "profil" },
  { texte: "Mes réservations", route: "mes-reservations", reserve: "spectateur" },
  { texte: "Mes cinémas", route: "espace-gerant", reserve: "gerant" },
  { texte: "Mes films", route: "mes-films", reserve: "gerant" },
  { texte: "Pointage", route: "pointage", reserve: "gerant" },
  { texte: "Statistiques", route: "statistiques", reserve: "gerant" },
  { texte: "Mes favoris", route: "mes-favoris", reserve: "spectateur" }
];

// computed : se recalcule tout seul quand la personne se connecte ou se déconnecte
const liensDuMenu = computed(() =>
  tousLesLiensDuMenu.filter((lien) => !lien.reserve || lien.reserve === utilisateurStore.utilisateur?.role),
);

// Les initiales : première lettre des deux premiers mots du nom. "Léa Fontaine" → "LF"
const initiales = computed(() => {
  const nom = utilisateurStore.utilisateur?.nom ?? "";
  return nom
    .split(" ")
    .filter(Boolean)
    .slice(0, 2)
    .map((mot) => mot[0].toUpperCase())
    .join("");
});

const menuOuvert = ref(false);
const conteneurMenu = ref(null);

// Un clic en dehors du menu le ferme
function fermerSiClicDehors(evenement) {
  if (conteneurMenu.value && !conteneurMenu.value.contains(evenement.target)) menuOuvert.value = false;
}

function fermerAvecEchap(evenement) {
  if (evenement.key === "Escape") menuOuvert.value = false;
}

onMounted(() => {
  document.addEventListener("click", fermerSiClicDehors);
  document.addEventListener("keydown", fermerAvecEchap);
});

// On retire les écouteurs quand l'en-tête disparaît, sinon ils s'accumulent
onUnmounted(() => {
  document.removeEventListener("click", fermerSiClicDehors);
  document.removeEventListener("keydown", fermerAvecEchap);
});

// Le menu se referme dès qu'on change de page
watch(() => route.fullPath, () => (menuOuvert.value = false));

async function deconnecter() {
  menuOuvert.value = false;
  await utilisateurStore.seDeconnecter();
  routeur.push({ name: "accueil" });
}
</script>

<template>
  <!-- relative z-40 : l'en-tête passe au-dessus du contenu de la page, donc ses menus aussi -->
  <header class="relative z-40 border-b border-orange bg-barre">
    <div class="mx-auto flex min-h-20 max-w-6xl flex-wrap items-center justify-between gap-x-8 gap-y-3 px-6">
      <RouterLink :to="{ name: 'accueil' }" aria-label="Cinemax, retour à l'accueil" class="flex items-center gap-2.5">
        <svg width="32" height="32" viewBox="0 0 32 32" aria-hidden="true">
          <rect width="32" height="32" rx="8" fill="#FF8A1F" />
          <polygon points="12,9 12,23 24,16" fill="#1A0F05" />
        </svg>
        <span class="text-2xl font-extrabold tracking-[0.14em]">CINEMAX</span>
      </RouterLink>

      <nav aria-label="Navigation principale" class="flex flex-wrap items-center gap-2">
        <!-- active-class : le lien de la page où l'on se trouve est en orange sur fond orange doux.
             Il reste actif sur les sous-pages (une page de cinéma garde « Cinémas » allumé). -->
        <RouterLink
          v-for="lien in liens"
          :key="lien.route"
          :to="{ name: lien.route }"
          class="rounded-full px-5 py-2 text-lg font-semibold text-texte-secondaire transition-colors hover:bg-white/10 hover:text-white"
          active-class="bg-orange/15 !text-orange hover:!text-orange"
        >
          {{ lien.texte }}
        </RouterLink>
      </nav>

      <!-- La recherche de films : elle prend la place disponible entre la navigation et le compte -->
      <BarreRecherche class="w-full max-w-xs flex-1" />

      <div class="flex flex-wrap items-center gap-3">
        <Cloche v-if="utilisateurStore.utilisateur" />

        <!-- Connecté : l'avatar avec les initiales, qui ouvre le menu -->
        <div v-if="utilisateurStore.utilisateur" ref="conteneurMenu" class="relative">
          <button
            type="button"
            class="flex size-12 items-center justify-center rounded-full bg-orange text-lg font-extrabold text-texte-sur-orange"
            aria-haspopup="menu"
            :aria-expanded="menuOuvert"
            :aria-label="'Menu de ' + utilisateurStore.utilisateur.nom"
            @click="menuOuvert = !menuOuvert"
          >
            {{ initiales }}
          </button>

          <!-- absolute : le menu flotte sous l'avatar sans changer la taille de la barre -->
          <div
            v-if="menuOuvert"
            role="menu"
            class="absolute top-full right-0 z-50 mt-3 w-64 overflow-hidden rounded-xl border border-orange bg-surface shadow-2xl shadow-black/60"
          >
            <div class="bg-barre px-4 py-3">
              <p class="font-bold">{{ utilisateurStore.utilisateur.nom }}</p>
              <p class="text-sm text-texte-secondaire">{{ utilisateurStore.utilisateur.role === "gerant" ? "Gérant" : "Spectateur" }}</p>
            </div>

            <RouterLink
              v-for="lien in liensDuMenu"
              :key="lien.route"
              :to="{ name: lien.route }"
              role="menuitem"
              class="block px-4 py-3 hover:bg-orange hover:text-texte-sur-orange"
            >
              {{ lien.texte }}
            </RouterLink>

            <button
              type="button"
              role="menuitem"
              class="block w-full border-t border-white/10 px-4 py-3 text-left hover:bg-orange hover:text-texte-sur-orange"
              @click="deconnecter"
            >
              Déconnexion
            </button>
          </div>
        </div>

        <!-- Pas connecté : connexion et inscription -->
        <template v-else>
          <RouterLink :to="{ name: 'connexion' }" class="flex min-h-12 items-center rounded-md border-2 border-white px-6 text-lg font-bold">
            Se connecter
          </RouterLink>
          <RouterLink :to="{ name: 'inscription' }" class="flex min-h-12 items-center rounded-md bg-orange px-6 text-lg font-extrabold text-texte-sur-orange">
            Créer un compte
          </RouterLink>
        </template>
      </div>
    </div>
  </header>
</template>