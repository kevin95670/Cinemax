import { appelerApi } from "./client";

// GET /api/mes-favoris -> les films favoris du spectateur (le dernier ajouté en premier)
export function listerMesFavoris() {
  return appelerApi("/api/mes-favoris");
}

// PUT /api/films/12/favori
export function ajouterFavori(filmId) {
  return appelerApi(`/api/films/${filmId}/favori`, { method: "PUT" });
}

// DELETE /api/films/12/favori
export function retirerFavori(filmId) {
  return appelerApi(`/api/films/${filmId}/favori`, { method: "DELETE" });
}