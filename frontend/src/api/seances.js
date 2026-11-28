import { appelerApi } from "./client";

// Les séances à venir d'un film. jour = "AAAA-MM-JJ" (facultatif) pour une seule journée.
export function listerSeancesDuFilm(filmId, jour = null) {
  const parametres = jour ? `?jour=${jour}` : "";
  return appelerApi(`/api/films/${filmId}/seances${parametres}`);
}