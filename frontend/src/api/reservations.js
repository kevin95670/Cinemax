import { appelerApi } from "./client";

export function reserver(seanceId, nombrePlaces) {
  return appelerApi(`/api/seances/${seanceId}/reservations`, {
    method: "POST",
    donnees: { nombre_places: nombrePlaces },
  });
}

export function listerMesReservations() {
  return appelerApi("/api/mes-reservations");
}

export function annulerReservation(reservationId) {
  return appelerApi(`/api/reservations/${reservationId}`, { method: "DELETE" });
}