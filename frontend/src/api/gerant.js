import { appelerApi } from "./client";

// Tous les cinémas du gérant connecté
export function listerMesCinemas() {
  return appelerApi("/api/mes-cinemas");
}

export function creerCinema(donnees) {
  return appelerApi("/api/cinemas", { method: "POST", donnees });
}

export function modifierCinema(cinemaId, donnees) {
  return appelerApi(`/api/cinemas/${cinemaId}`, { method: "PUT", donnees });
}

// Les séances à venir de tous les cinémas du gérant, y compris celles d'un film retiré
export function listerSeancesDeMesCinemas() {
  return appelerApi("/api/mon-cinema/seances");
}

export function creerSeance(donnees) {
  return appelerApi("/api/seances", { method: "POST", donnees });
}

// « Ne plus jouer ce film » / « Reprogrammer »
export function retirerFilm(cinemaId, filmId) {
  return appelerApi(`/api/cinemas/${cinemaId}/films/${filmId}/retrait`, { method: "POST" });
}

export function reprogrammerFilm(cinemaId, filmId) {
  return appelerApi(`/api/cinemas/${cinemaId}/films/${filmId}/retrait`, { method: "DELETE" });
}

// Les réservations à venir de tous les cinémas du gérant
export function listerReservationsDeMesCinemas() {
  return appelerApi("/api/mon-cinema/reservations");
}