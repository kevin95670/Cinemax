// Toutes les requêtes vers l'API passent par cette fonction.
// L'adresse est relative ("/api/films") : en local, Vite la transmet à l'API (proxy),
// en ligne, le site et l'API sont sur le même domaine. Aucune adresse à configurer.
// Pas besoin du jeton CSRF de Laravel : le cookie de session est en SameSite=Lax.
export async function appelerApi(chemin, options = {}) {
  const methode = options.method ?? "GET";
  const entetes = { Accept: "application/json" };

  let corps;
  if (options.donnees) {
    corps = JSON.stringify(options.donnees);
    entetes["Content-Type"] = "application/json";
  }

  const reponse = await fetch(chemin, {
    method: methode,
    credentials: "include",     // envoie et reçoit le cookie de session
    headers: entetes,
    body: corps,
  });

  // .catch(() => null) : certaines réponses n'ont pas de corps JSON
  const donnees = await reponse.json().catch(() => null);

  if (!reponse.ok) {
    const erreur = new Error(donnees?.message ?? "Erreur " + reponse.status);
    erreur.statut = reponse.status;
    erreur.erreurs = donnees?.errors ?? {};   // { champ: ["message", ...] }
    throw erreur;
  }
  return donnees;
}