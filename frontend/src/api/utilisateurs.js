import { appelerApi } from "./client";

// POST /api/inscription -> AuthentificationController::inscrire
export function inscrire(donnees) {
  return appelerApi("/api/inscription", { method: "POST", donnees });
}

// POST /api/connexion -> AuthentificationController::connecter
export function connecter(donnees) {
  return appelerApi("/api/connexion", { method: "POST", donnees });
}

// POST /api/deconnexion -> AuthentificationController::deconnecter
export function deconnecter() {
  return appelerApi("/api/deconnexion", { method: "POST" });
}

// GET /api/utilisateur -> la personne connectée (erreur 401 si personne)
export function recupererUtilisateurConnecte() {
  return appelerApi("/api/utilisateur");
}

// PUT /api/utilisateur -> ProfilController::modifier (le nom). Renvoie la personne mise à jour.
export function modifierProfil(donnees) {
  return appelerApi("/api/utilisateur", { method: "PUT", donnees });
}

// PUT /api/utilisateur/mot-de-passe -> ProfilController::changer_mot_de_passe
export function changerMotDePasse(donnees) {
  return appelerApi("/api/utilisateur/mot-de-passe", { method: "PUT", donnees });
}

// POST /api/mot-de-passe-oublie -> envoie le lien par e-mail (même réponse que le compte existe ou non)
export function demanderReinitialisation(email) {
  return appelerApi("/api/mot-de-passe-oublie", { method: "POST", donnees: { email } });
}

// POST /api/mot-de-passe-reinitialise -> choisit le nouveau mot de passe avec le jeton du lien
export function reinitialiserMotDePasse(donnees) {
  return appelerApi("/api/mot-de-passe-reinitialise", { method: "POST", donnees });
}

// DELETE /api/utilisateur -> supprime le compte (il faut redonner le mot de passe)
export function supprimerCompte(motDePasse) {
  return appelerApi("/api/utilisateur", { method: "DELETE", donnees: { mot_de_passe: motDePasse } });
}