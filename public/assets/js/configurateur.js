// Boutons + / − / × et « Tout effacer » du configurateur, sans recharger la page.
//
// Sans JavaScript, chaque clic envoie le formulaire : le serveur recalcule et renvoie toute la page,
// qui se recharge et saute à l'ancre (#objet-12, #resultat).
// Ici, le même envoi est fait en arrière-plan (fetch). On lit la page renvoyée par le serveur et on ne
// remplace que les zones marquées data-maj : la page ne bouge pas, les pièces ouvertes et le texte
// déjà tapé sont gardés. Le calcul reste fait par le serveur : aucune règle n'est recopiée ici.
(() => {
    const form = document.getElementById('configurateur');
    if (!form || !window.fetch || !window.DOMParser) {
        return;
    }

    // Les clics sont traités un par un : chaque envoi part des quantités mises à jour par le précédent.
    let queue = Promise.resolve();
    // Vrai pendant un envoi classique de secours : on laisse alors le navigateur recharger la page.
    let fallback = false;

    form.addEventListener('submit', (event) => {
        const button = event.submitter;
        // « Envoyer ma demande de devis », touche Entrée… : envoi normal vers ?page=devis.
        if (fallback || !button || button.name !== 'action') {
            return;
        }
        event.preventDefault();
        queue = queue
            .then(() => refresh(button))
            .catch(() => {
                // Réponse inattendue ou réseau coupé : on refait le clic à l'ancienne.
                fallback = true;
                if (form.contains(button)) {
                    button.click();
                } else {
                    window.location.reload();
                }
            });
    });

    async function refresh(button) {
        const data = new FormData(form);
        data.append(button.name, button.value);

        // Même adresse que le bouton (?page=configurateur), sans l'ancre.
        const url = new URL(button.formAction, window.location.href);
        url.hash = '';

        const response = await fetch(url, { method: 'POST', body: data, credentials: 'same-origin' });
        if (!response.ok) {
            throw new Error(`Réponse ${response.status}`);
        }
        const page = new DOMParser().parseFromString(await response.text(), 'text/html');

        const zones = [...document.querySelectorAll('[data-maj]')].map((zone) => [
            zone,
            page.querySelector(`[data-maj="${CSS.escape(zone.dataset.maj)}"]`),
        ]);
        if (zones.length === 0 || zones.some(([, next]) => next === null)) {
            throw new Error('Zone introuvable dans la réponse');
        }

        // Si le bouton cliqué est remplacé, on remet le focus sur son équivalent (navigation au clavier).
        const zoneName = button.closest('[data-maj]')?.dataset.maj;

        zones.forEach(([zone, next]) => zone.replaceWith(document.importNode(next, true)));

        if (zoneName) {
            document
                .querySelector(`[data-maj="${CSS.escape(zoneName)}"] button[value="${CSS.escape(button.value)}"]`)
                ?.focus({ preventScroll: true });
        }
    }
})();
