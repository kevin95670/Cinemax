<script setup>
import { onMounted, onUnmounted, ref, watch } from "vue";
import { RouterLink, useRoute } from "vue-router";
import { listerNotifications, marquerNotificationsLues } from "@/api/notifications";

const route = useRoute();

const notifications = ref([]);
const nonLues = ref(0);
const ouvert = ref(false);
const conteneur = ref(null);

// Pas de temps réel (ce serait un autre chantier) : la cloche redemande toutes les 30 secondes
const INTERVALLE_MS = 30000;
let minuteur = null;

async function charger() {
  try {
    const reponse = await listerNotifications();
    notifications.value = reponse.notifications;
    nonLues.value = reponse.non_lues;
  } catch {
    // Pas de réseau ou session expirée : on réessaiera au prochain tour
  }
}

async function basculer() {
  ouvert.value = !ouvert.value;

  // On ouvre la cloche : tout est considéré comme lu. Le badge disparaît tout de suite, mais la liste
  // garde ses points orange (elle est gardée telle quelle) pour qu'on voie ce qui était nouveau.
  if (ouvert.value && nonLues.value > 0) {
    nonLues.value = 0;
    try {
      await marquerNotificationsLues();
    } catch {
      // pas grave : elles seront à nouveau « non lues » au prochain rafraîchissement
    }
  }
}

// « il y a 5 minutes », « hier »… avec l'outil de traduction intégré au navigateur
function ilYA(dateIso) {
  const secondes = Math.round((new Date(dateIso) - new Date()) / 1000);
  if (Math.abs(secondes) < 60) return "à l'instant";

  const formateur = new Intl.RelativeTimeFormat("fr", { numeric: "auto" });
  const minutes = Math.round(secondes / 60);
  if (Math.abs(minutes) < 60) return formateur.format(minutes, "minute");

  const heures = Math.round(minutes / 60);
  if (Math.abs(heures) < 24) return formateur.format(heures, "hour");

  return formateur.format(Math.round(heures / 24), "day");
}

// Même principe que les autres menus : clic ailleurs, Échap ou changement de page ferment la liste
function fermerSiClicDehors(evenement) {
  if (conteneur.value && !conteneur.value.contains(evenement.target)) ouvert.value = false;
}
function fermerAvecEchap(evenement) {
  if (evenement.key === "Escape") ouvert.value = false;
}

onMounted(() => {
  charger();
  minuteur = setInterval(charger, INTERVALLE_MS);
  document.addEventListener("click", fermerSiClicDehors);
  document.addEventListener("keydown", fermerAvecEchap);
});
onUnmounted(() => {
  clearInterval(minuteur);
  document.removeEventListener("click", fermerSiClicDehors);
  document.removeEventListener("keydown", fermerAvecEchap);
});

watch(() => route.fullPath, () => (ouvert.value = false));
</script>

<template>
  <div ref="conteneur" class="relative">
    <button
      type="button"
      class="relative flex size-10 items-center justify-center rounded-full bg-surface hover:bg-white/10 md:size-12"
      :aria-label="nonLues > 0 ? `Notifications, ${nonLues} non lues` : 'Notifications'"
      aria-haspopup="true"
      :aria-expanded="ouvert"
      @click="basculer"
    >
      <svg class="size-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
        <path d="M6 8a6 6 0 0 1 12 0c0 7 3 9 3 9H3s3-2 3-9" />
        <path d="M10.3 21a1.94 1.94 0 0 0 3.4 0" />
      </svg>

      <span
        v-if="nonLues > 0"
        class="absolute -top-1 -right-1 flex min-w-5 items-center justify-center rounded-full bg-orange px-1 text-xs font-extrabold text-texte-sur-orange"
      >
        {{ nonLues > 9 ? "9+" : nonLues }}
      </span>
    </button>

    <!-- Téléphone : fixed, la liste occupe la largeur de l'écran sous l'en-tête, elle ne peut donc pas déborder.
         Ordinateur (md) : absolute, elle flotte sous la cloche sans changer la taille de l'en-tête. -->
    <div
      v-if="ouvert"
      class="fixed top-[4.25rem] right-3 left-3 z-50 overflow-hidden rounded-xl border border-orange bg-surface shadow-2xl shadow-black/60 md:absolute md:top-full md:right-0 md:left-auto md:mt-3 md:w-80"
    >
      <p class="bg-barre px-4 py-3 font-bold">Notifications</p>

      <p v-if="notifications.length === 0" class="px-4 py-6 text-center text-sm text-texte-secondaire">Aucune notification pour le moment.</p>

      <ul v-else class="max-h-96 overflow-y-auto">
        <li v-for="notification in notifications" :key="notification.id" class="border-t border-white/10 first:border-t-0">
          <!-- Un lien si la notification en a un, sinon un simple bloc -->
          <component
            :is="notification.lien ? RouterLink : 'div'"
            v-bind="notification.lien ? { to: notification.lien } : {}"
            class="block px-4 py-3"
            :class="[notification.lien ? 'hover:bg-barre' : '', notification.est_lue ? '' : 'bg-barre/60']"
          >
            <span class="flex items-start gap-2">
              <span v-if="!notification.est_lue" class="mt-1.5 size-2 shrink-0 rounded-full bg-orange" aria-label="Non lue"></span>
              <span>
                <span class="block text-sm">{{ notification.message }}</span>
                <span class="mt-1 block text-xs text-texte-secondaire">{{ ilYA(notification.cree_le) }}</span>
              </span>
            </span>
          </component>
        </li>
      </ul>
    </div>
  </div>
</template>