import { appelerApi } from "./client";

// Les films dont le titre contient le texte (la recherche est faite par l'API)
export function rechercherFilms(texte) {
  return appelerApi(`/api/films?recherche=${encodeURIComponent(texte)}`);
}