import { appelerApi } from "./client";

// GET /api/films ou /api/films?genre=drame -> FilmController::lister
export function listerFilms(genre = "") {
  const parametres = genre ? "?genre=" + encodeURIComponent(genre) : "";
  return appelerApi("/api/films" + parametres);
}