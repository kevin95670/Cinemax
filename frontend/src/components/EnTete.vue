<script setup>
import { computed, nextTick, onMounted, onUnmounted, ref, watch } from "vue";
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
  { texte: "Mes favoris", route: "mes-favoris", reserve: "spectateur" },
  { texte: "Mes cinémas", route: "espace-gerant", reserve: "gerant" },
  { texte: "Mes films", route: "mes-films", reserve: "gerant" },
  { texte: "Pointage", route: "pointage", reserve: "gerant" },
  { texte: "Statistiques", route: "statistiques", reserve: "gerant" },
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

// --- Écran étroit (téléphone) ou large (ordinateur) ---
// On affiche une seule version à la fois (v-if) plutôt que de cacher l'autre avec du CSS :
// ainsi la barre de recherche n'existe qu'une fois dans la page.
const requeteMobile = window.matchMedia("(max-width: 767px)");
const estMobile = ref(requeteMobile.matches);

function surChangementEcran(evenement) {
  estMobile.value = evenement.matches;
  burgerOuvert.value = false;
  rechercheOuverte.value = false;
}

// --- États des menus ---
const menuOuvert = ref(false);       // menu de l'avatar
const burgerOuvert = ref(false);     // menu burger (mobile)
const rechercheOuverte = ref(false); // champ de recherche déroulé (mobile)
const conteneurMenu = ref(null);

function basculerBurger() {
  burgerOuvert.value = !burgerOuvert.value;
  rechercheOuverte.value = false;
  menuOuvert.value = false;
}

async function basculerRecherche() {
  rechercheOuverte.value = !rechercheOuverte.value;
  burgerOuvert.value = false;
  menuOuvert.value = false;
  if (rechercheOuverte.value) {
    // On attend que le champ soit dans la page, puis on le sélectionne : le clavier s'ouvre tout de suite
    await nextTick();
    document.getElementById("recherche-film")?.focus();
  }
}

function basculerMenuAvatar() {
  menuOuvert.value = !menuOuvert.value;
  burgerOuvert.value = false;
  rechercheOuverte.value = false;
}

// Un clic en dehors du menu de l'avatar le ferme
function fermerSiClicDehors(evenement) {
  if (conteneurMenu.value && !conteneurMenu.value.contains(evenement.target)) menuOuvert.value = false;
}

function toutFermer() {
  menuOuvert.value = false;
  burgerOuvert.value = false;
  rechercheOuverte.value = false;
}

function fermerAvecEchap(evenement) {
  if (evenement.key === "Escape") toutFermer();
}

onMounted(() => {
  document.addEventListener("click", fermerSiClicDehors);
  document.addEventListener("keydown", fermerAvecEchap);
  requeteMobile.addEventListener("change", surChangementEcran);
});

// On retire les écouteurs quand l'en-tête disparaît, sinon ils s'accumulent
onUnmounted(() => {
  document.removeEventListener("click", fermerSiClicDehors);
  document.removeEventListener("keydown", fermerAvecEchap);
  requeteMobile.removeEventListener("change", surChangementEcran);
});

// Les menus se referment dès qu'on change de page
watch(() => route.fullPath, toutFermer);

async function deconnecter() {
  toutFermer();
  await utilisateurStore.seDeconnecter();
  routeur.push({ name: "accueil" });
}
</script>

<template>
  <!-- relative z-40 : l'en-tête passe au-dessus du contenu de la page, donc ses menus aussi -->
  <header class="relative z-40 border-b border-orange bg-barre">
    <div class="mx-auto flex min-h-16 max-w-6xl items-center justify-between gap-x-2 px-3 md:min-h-20 md:gap-x-8 md:px-6">
      <RouterLink :to="{ name: 'accueil' }" aria-label="Cinemax, retour à l'accueil" class="flex shrink-0 items-center gap-2">
        <svg width="32" height="32" viewBox="0 0 32 32" aria-hidden="true">
          <rect width="32" height="32" rx="8" fill="#FF8A1F" />
          <polygon points="12,9 12,23 24,16" fill="#1A0F05" />
        </svg>
        <span class="text-lg font-extrabold tracking-[0.08em] md:text-2xl md:tracking-[0.14em]">CINEMAX</span>
      </RouterLink>

      <!-- ORDINATEUR : la navigation et la recherche dans la barre -->
      <nav v-if="!estMobile" aria-label="Navigation principale" class="flex flex-wrap items-center gap-2">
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

      <BarreRecherche v-if="!estMobile" class="w-full max-w-xs flex-1" />

      <!-- À droite : sur téléphone « loupe, cloche, burger, avatar » ; sur ordinateur « cloche, avatar » -->
      <div class="flex shrink-0 items-center gap-0.5 md:gap-3">
        <!-- Loupe (téléphone) : déroule le champ de recherche -->
        <button
          v-if="estMobile"
          type="button"
          class="flex size-10 items-center justify-center rounded-full text-texte-secondaire hover:bg-white/10 hover:text-white"
          :aria-expanded="rechercheOuverte"
          aria-label="Rechercher un film"
          @click="basculerRecherche"
        >
          <svg class="size-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
            <circle cx="11" cy="11" r="7" />
            <path d="m20 20-3.5-3.5" stroke-linecap="round" />
          </svg>
        </button>

        <Cloche v-if="utilisateurStore.utilisateur" />

        <!-- Burger (téléphone) : ouvre la liste des pages -->
        <button
          v-if="estMobile"
          type="button"
          class="flex size-10 items-center justify-center rounded-full text-texte-secondaire hover:bg-white/10 hover:text-white"
          :aria-expanded="burgerOuvert"
          aria-controls="menu-burger"
          aria-label="Menu"
          @click="basculerBurger"
        >
          <svg class="size-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true">
            <path v-if="!burgerOuvert" d="M4 7h16M4 12h16M4 17h16" />
            <path v-else d="M6 6l12 12M18 6L6 18" />
          </svg>
        </button>

        <!-- Connecté : l'avatar avec les initiales, qui ouvre le menu (à droite du burger) -->
        <div v-if="utilisateurStore.utilisateur" ref="conteneurMenu" class="relative">
          <button
            type="button"
            class="flex size-10 items-center justify-center rounded-full bg-orange text-sm font-extrabold text-texte-sur-orange md:size-12 md:text-lg"
            aria-haspopup="menu"
            :aria-expanded="menuOuvert"
            :aria-label="'Menu de ' + utilisateurStore.utilisateur.nom"
            @click="basculerMenuAvatar"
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

        <!-- Pas connecté, ordinateur : connexion et inscription dans la barre -->
        <template v-else-if="!estMobile">
          <RouterLink :to="{ name: 'connexion' }" class="flex min-h-12 items-center rounded-md border-2 border-white px-6 text-lg font-bold">
            Se connecter
          </RouterLink>
          <RouterLink :to="{ name: 'inscription' }" class="flex min-h-12 items-center rounded-md bg-orange px-6 text-lg font-extrabold text-texte-sur-orange">
            Créer un compte
          </RouterLink>
        </template>
      </div>
    </div>

    <!-- TÉLÉPHONE : champ de recherche déroulé sous la barre -->
    <div v-if="estMobile && rechercheOuverte" class="border-t border-white/10 px-4 py-3">
      <BarreRecherche class="w-full" />
    </div>

    <!-- TÉLÉPHONE : menu burger. Les pages en haut, la connexion tout en bas. -->
    <nav
      v-if="estMobile && burgerOuvert"
      id="menu-burger"
      aria-label="Navigation principale"
      class="flex flex-col border-t border-white/10 px-4 pt-2 pb-4"
    >
      <RouterLink
        v-for="lien in liens"
        :key="lien.route"
        :to="{ name: lien.route }"
        class="rounded-lg px-3 py-3.5 text-lg font-semibold text-texte-secondaire hover:bg-white/10 hover:text-white"
        active-class="bg-orange/15 !text-orange hover:!text-orange"
      >
        {{ lien.texte }}
      </RouterLink>

      <!-- Boutons de connexion : seulement si la personne n'est pas connectée (sinon, l'avatar est dans la barre) -->
      <div v-if="!utilisateurStore.utilisateur" class="mt-3 flex flex-col gap-3 border-t border-white/10 pt-4">
        <RouterLink :to="{ name: 'connexion' }" class="flex min-h-12 items-center justify-center rounded-md border-2 border-white text-lg font-bold">
          Se connecter
        </RouterLink>
        <RouterLink :to="{ name: 'inscription' }" class="flex min-h-12 items-center justify-center rounded-md bg-orange text-lg font-extrabold text-texte-sur-orange">
          Créer un compte
        </RouterLink>
      </div>
    </nav>
  </header>
</template>