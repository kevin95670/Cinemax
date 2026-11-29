// L'adresse où renvoyer la personne après sa connexion ou son inscription : celle du paramètre
// ?retour=/films/3 si elle est valide, sinon l'adresse par défaut.
// On n'accepte qu'une adresse DU SITE (qui commence par un seul "/"). Sans ce contrôle, un lien
// piégé comme /connexion?retour=//site-pirate.com renverrait la personne vers un autre site
// juste après qu'elle a saisi son mot de passe.
export function adresseDeRetour(route, parDefaut) {
  const retour = String(route.query.retour ?? "");
  const estUneAdresseDuSite = retour.startsWith("/") && !retour.startsWith("//") && !retour.startsWith("/\\");

  return estUneAdresseDuSite ? retour : parDefaut;
}