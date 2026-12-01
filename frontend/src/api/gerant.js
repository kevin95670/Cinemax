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

export function modifierSeance(seanceId, donnees) {
  return appelerApi(`/api/seances/${seanceId}`, { method: "PUT", donnees });
}

// Une série de séances d'un coup. Renvoie { creees, ignorees: [messages] }
export function creerSerie(donnees) {
  return appelerApi("/api/seances/serie", { method: "POST", donnees });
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

// Retrouver une réservation par son code (CX-7K4M2, avec ou sans le « CX- »)
export function chercherReservation(code) {
  return appelerApi(`/api/mon-cinema/reservations/code/${encodeURIComponent(code)}`);
}

// Pointer : la personne s'est présentée à l'accueil
export function pointerReservation(reservationId) {
  return appelerApi(`/api/reservations/${reservationId}/venue`, { method: "POST" });
}

// Corriger une erreur de pointage
export function annulerPointage(reservationId) {
  return appelerApi(`/api/reservations/${reservationId}/venue`, { method: "DELETE" });
}

// Les statistiques du gérant. periode : 7, 30 ou 90 jours. cinemaId vide : tous ses cinémas.
export function lireStatistiques(periode = 30, cinemaId = "") {
  const parametres = new URLSearchParams({ periode });
  if (cinemaId) parametres.set("cinema_id", cinemaId);
  return appelerApi("/api/mon-cinema/statistiques?" + parametres.toString());
}