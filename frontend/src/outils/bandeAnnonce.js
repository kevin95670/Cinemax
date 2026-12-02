// Que faire du lien de bande-annonce d'un film ?
// - YouTube ou Vimeo : on l'intègre dans la page (lecteur « sans cookies » pour YouTube)
// - un autre lien http(s) : un simple bouton qui l'ouvre dans un nouvel onglet
// - rien, ou un lien douteux : rien
// Renvoie null, ou { type: "integree" | "lien", adresse }
export function analyserBandeAnnonce(url) {
  if (!url) return null;

  let adresse;
  try {
    adresse = new URL(url);
  } catch {
    return null;
  }
  if (adresse.protocol !== "https:" && adresse.protocol !== "http:") return null;

  const hote = adresse.hostname.replace(/^(www|m)\./, "");

  // YouTube : youtube.com/watch?v=ID, youtu.be/ID, youtube.com/embed/ID, youtube.com/shorts/ID
  let identifiant = null;
  if (hote === "youtube.com") {
    if (adresse.pathname === "/watch") identifiant = adresse.searchParams.get("v");
    else identifiant = adresse.pathname.match(/^\/(?:embed|shorts|live)\/([\w-]{11})/)?.[1] ?? null;
  } else if (hote === "youtu.be") {
    identifiant = adresse.pathname.slice(1).split("/")[0];
  }
  if (identifiant && /^[\w-]{11}$/.test(identifiant)) {
    return { type: "integree", adresse: `https://www.youtube-nocookie.com/embed/${identifiant}` };
  }

  // Vimeo : vimeo.com/123456789
  if (hote === "vimeo.com") {
    const numero = adresse.pathname.match(/^\/(\d+)/)?.[1];
    if (numero) return { type: "integree", adresse: `https://player.vimeo.com/video/${numero}` };
  }

  return { type: "lien", adresse: adresse.href };
}