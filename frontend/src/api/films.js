import { appelerApi } from "./client";

// GET /api/films ou /api/films?genre=drame -> FilmController::lister
export function listerFilms(genre = "") {
  const parametres = genre ? "?genre=" + encodeURIComponent(genre) : "";
  return appelerApi("/api/films" + parametres);
}

// POST /api/films : un gérant ajoute un film. Renvoie le film créé (avec son id).
export function creerFilm(donnees) {
  return appelerApi("/api/films", { method: "POST", donnees });
}

// PUT /api/films/12 : le créateur modifie son film
export function modifierFilm(id, donnees) {
  return appelerApi(`/api/films/${id}`, { method: "PUT", donnees });
}

// POST /api/films/12/affiche : envoi du fichier d'affiche.
// Un fichier ne s'envoie pas en JSON mais en « multipart » : on laisse le navigateur
// écrire lui-même l'en-tête Content-Type (il y ajoute une séparation propre au fichier).
export async function deposerAffiche(id, fichier) {
  const corps = new FormData();
  corps.append("affiche", fichier);

  const reponse = await fetch(`/api/films/${id}/affiche`, {
    method: "POST",
    body: corps,
    credentials: "same-origin",
    headers: { Accept: "application/json" },
  });
  const donnees = await reponse.json().catch(() => ({}));

  if (!reponse.ok) {
    const erreur = new Error(donnees.message ?? `Erreur ${reponse.status}`);
    erreur.statut = reponse.status;
    erreur.erreurs = donnees.errors;
    throw erreur;
  }
  return donnees;
}