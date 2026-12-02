<script setup>
// ⚠️ À personnaliser : remplace les valeurs ci-dessous par les tiennes avant la mise en ligne.
const editeur = {
  nom: "Votre nom ou raison sociale",
  contact: "contact@exemple.fr",
};
const hebergeur = {
  nom: "Hostinger International Ltd",
  adresse: "61 Lordou Vironos Street, 6023 Larnaca, Chypre",
};
</script>

<template>
  <main class="mx-auto max-w-3xl px-6 py-14">
    <h1 class="mb-8 text-4xl font-extrabold">Mentions légales</h1>

    <section class="mb-8">
      <h2 class="mb-2 text-2xl font-semibold">Éditeur du site</h2>
      <p class="text-texte-secondaire">
        Cinemax est un projet de démonstration édité par {{ editeur.nom }}.
        Contact : <a :href="`mailto:${editeur.contact}`" class="text-orange hover:underline">{{ editeur.contact }}</a>.
      </p>
    </section>

    <section class="mb-8">
      <h2 class="mb-2 text-2xl font-semibold">Hébergement</h2>
      <p class="text-texte-secondaire">{{ hebergeur.nom }}, {{ hebergeur.adresse }}.</p>
    </section>

    <section class="mb-8">
      <h2 class="mb-2 text-2xl font-semibold">Site de démonstration</h2>
      <p class="text-texte-secondaire">
        Les films, cinémas, séances et comptes présentés sont fictifs. Aucune réservation n'a de valeur réelle
        et aucun paiement n'est demandé. N'y saisissez pas de vraies données personnelles sensibles.
      </p>
    </section>

    <section class="mb-8">
      <h2 class="mb-2 text-2xl font-semibold">Crédits</h2>
      <p class="text-texte-secondaire">
        Les bandes-annonces de démonstration sont des courts-métrages Blender Open Movies,
        © Blender Foundation (<a href="https://studio.blender.org" target="_blank" rel="noopener noreferrer" class="text-orange hover:underline">studio.blender.org</a>),
        diffusés sous licence
        <a href="https://creativecommons.org/licenses/by/4.0/deed.fr" target="_blank" rel="noopener noreferrer" class="text-orange hover:underline">Creative Commons CC BY 4.0</a>.
        Police Catamaran (Google Fonts, licence SIL OFL).
      </p>
    </section>

    <section>
      <h2 class="mb-2 text-2xl font-semibold">Données personnelles</h2>
      <p class="text-texte-secondaire">
        Voir la <RouterLink :to="{ name: 'confidentialite' }" class="text-orange hover:underline">politique de confidentialité</RouterLink>.
      </p>
    </section>
  </main>
</template>