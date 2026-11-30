import { appelerApi } from "./client";

// { actif: true, rayon_km: 25 }
export function lireAlerte(filmId) {
  return appelerApi(`/api/films/${filmId}/alerte`);
}

export function creerAlerte(filmId, latitude, longitude, rayonKm) {
  return appelerApi(`/api/films/${filmId}/alerte`, { method: "PUT", donnees: { latitude, longitude, rayon_km: rayonKm } });
}

export function supprimerAlerte(filmId) {
  return appelerApi(`/api/films/${filmId}/alerte`, { method: "DELETE" });
}

// { actif: true }
export function lireAlertePlace(seanceId) {
  return appelerApi(`/api/seances/${seanceId}/alerte-place`);
}

export function creerAlertePlace(seanceId) {
  return appelerApi(`/api/seances/${seanceId}/alerte-place`, { method: "PUT" });
}

export function supprimerAlertePlace(seanceId) {
  return appelerApi(`/api/seances/${seanceId}/alerte-place`, { method: "DELETE" });
}