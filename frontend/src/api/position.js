import { appelerApi } from "./client";

// Les cinémas autour d'un point, du plus proche au plus loin, chacun avec sa distance_km
export function listerCinemasProches(latitude, longitude, rayon) {
  return appelerApi(`/api/cinemas-proches?latitude=${latitude}&longitude=${longitude}&rayon=${rayon}`);
}

// Enregistre la position sur le compte de la personne connectée (la ville est facultative)
export function enregistrerPosition(latitude, longitude, ville = null) {
  return appelerApi("/api/utilisateur/position", { method: "PUT", donnees: { latitude, longitude, ville } });
}

// Transforme un nom de ville en { latitude, longitude, ville }
export function localiserVille(ville) {
  return appelerApi(`/api/localiser-ville?ville=${encodeURIComponent(ville)}`);
}