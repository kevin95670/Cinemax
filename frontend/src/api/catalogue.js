import { appelerApi } from "./client";

// GET /api/films/catalogue?page=2&genre=drame&recherche=phare&prochainement=1
// -> { films, page, par_page, total, nombre_pages }
export function listerCatalogue({ page = 1, genre = "", recherche = "", prochainement = false } = {}) {
  const parametres = new URLSearchParams({ page });
  if (genre) parametres.set("genre", genre);
  if (recherche) parametres.set("recherche", recherche);
  if (prochainement) parametres.set("prochainement", "1");
  return appelerApi("/api/films/catalogue?" + parametres.toString());
}