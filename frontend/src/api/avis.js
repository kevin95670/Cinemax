import { appelerApi } from "./client";

// GET /api/films/12/avis -> { moyenne, nombre, avis, mon_avis, peut_donner_son_avis, peut_moderer }
export function listerAvis(filmId) {
  return appelerApi(`/api/films/${filmId}/avis`);
}

// PUT /api/films/12/avis : donner son avis, ou le modifier. donnees : { note, commentaire }
export function enregistrerAvis(filmId, donnees) {
  return appelerApi(`/api/films/${filmId}/avis`, { method: "PUT", donnees });
}

// DELETE /api/films/12/avis
export function supprimerMonAvis(filmId) {
  return appelerApi(`/api/films/${filmId}/avis`, { method: "DELETE" });
}

// Modération (gérant) : PUT /api/avis/5/masque et DELETE /api/avis/5/masque
export function masquerAvis(avisId) {
  return appelerApi(`/api/avis/${avisId}/masque`, { method: "PUT" });
}

export function afficherAvis(avisId) {
  return appelerApi(`/api/avis/${avisId}/masque`, { method: "DELETE" });
}