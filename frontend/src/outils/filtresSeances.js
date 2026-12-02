// Les filtres de séances de la page d'un film : version, moment de la journée, services du cinéma.

export const VERSIONS = ["VF", "VOST"];

export const MOMENTS = [
  { valeur: "matin", nom: "Matin", precision: "avant 12 h" },
  { valeur: "apres-midi", nom: "Après-midi", precision: "12 h – 18 h" },
  { valeur: "soir", nom: "Soir", precision: "dès 18 h" },
];

// Les mêmes identifiants que côté API (Cinema::LISTE_DES_SERVICES)
export const LIBELLES_SERVICES = {
  "dolby-atmos": "Dolby Atmos",
  "acces-pmr": "Accès PMR",
  "salle-4dx": "Salle 4DX",
  "bar-confiserie": "Bar & confiserie",
  parking: "Parking",
};

export function creerFiltresVides() {
  return { version: "", moment: "", services: [] };
}

export function filtresActifs(filtres) {
  return filtres.version !== "" || filtres.moment !== "" || filtres.services.length > 0;
}

export function momentDe(dateHeure) {
  const heure = new Date(dateHeure).getHours();
  if (heure < 12) return "matin";
  if (heure < 18) return "apres-midi";
  return "soir";
}

// Ne garde que les séances qui respectent tous les filtres choisis.
// Plusieurs services : le cinéma doit proposer TOUS ceux qui sont cochés.
export function filtrerSeances(seances, filtres) {
  return seances.filter(
    (seance) =>
      (!filtres.version || seance.version === filtres.version) &&
      (!filtres.moment || momentDe(seance.date_heure) === filtres.moment) &&
      filtres.services.every((service) => seance.cinema.services?.includes(service)),
  );
}