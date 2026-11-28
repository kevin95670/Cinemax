import { appelerApi } from "./client";

export function listerCinemas() {
  return appelerApi("/api/cinemas");
}

export function lireCinema(cinemaId) {
  return appelerApi(`/api/cinemas/${cinemaId}`);
}

// Les séances à venir d'un cinéma. jour = "AAAA-MM-JJ" (facultatif).
export function listerSeancesDuCinema(cinemaId, jour = null) {
  const parametres = jour ? `?jour=${jour}` : "";
  return appelerApi(`/api/cinemas/${cinemaId}/seances${parametres}`);
}