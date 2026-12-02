<script setup>
// ⚠️ Remplace l'adresse de contact avant la mise en ligne.
const contact = "contact@exemple.fr";
</script>

<template>
  <main class="mx-auto max-w-3xl px-6 py-14">
    <h1 class="mb-8 text-4xl font-extrabold">Politique de confidentialité</h1>

    <section class="mb-8">
      <h2 class="mb-2 text-2xl font-semibold">Données collectées</h2>
      <ul class="list-disc space-y-1 pl-6 text-texte-secondaire">
        <li>Compte : nom, adresse e-mail, mot de passe (conservé uniquement sous forme chiffrée) et rôle.</li>
        <li>Position : ville ou coordonnées que vous indiquez, uniquement pour calculer des distances.</li>
        <li>Activité : réservations, favoris, avis, alertes de sortie et notifications.</li>
      </ul>
    </section>

    <section class="mb-8">
      <h2 class="mb-2 text-2xl font-semibold">Utilisation</h2>
      <p class="text-texte-secondaire">
        Ces données servent uniquement au fonctionnement du site : afficher les séances proches, gérer vos
        réservations et vous envoyer les e-mails liés à votre compte et à vos alertes. Elles ne sont ni vendues
        ni transmises à des tiers à des fins publicitaires.
      </p>
    </section>

    <section class="mb-8">
      <h2 class="mb-2 text-2xl font-semibold">Cookies</h2>
      <p class="text-texte-secondaire">
        Un seul cookie est utilisé : le cookie de session, nécessaire pour rester connecté. Il ne sert pas au suivi
        publicitaire. Les vidéos YouTube sont chargées via youtube-nocookie.com, sans cookie de suivi avant la lecture.
      </p>
    </section>

    <section class="mb-8">
      <h2 class="mb-2 text-2xl font-semibold">Vos droits</h2>
      <p class="text-texte-secondaire">
        Vous pouvez modifier votre nom et votre mot de passe, et supprimer votre compte depuis la page « Mon profil ».
        La suppression efface vos favoris, avis, alertes et notifications, annule vos réservations à venir et
        anonymise les réservations passées. Pour toute autre demande (accès, rectification) :
        <a :href="`mailto:${contact}`" class="text-orange hover:underline">{{ contact }}</a>.
      </p>
    </section>
  </main>
</template>