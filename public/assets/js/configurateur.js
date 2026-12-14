// Boutons + / − / × et « Tout effacer » du configurateur, sans recharger la page.
// Le formulaire est envoyé en arrière-plan, puis seules les zones marquées data-maj sont remplacées
// par celles de la page renvoyée. Le calcul reste fait par le serveur.
// Sans JavaScript, le formulaire est envoyé normalement et la page se recharge.
(() => {
    const form = document.getElementById('configurateur');
    if (!form || !window.fetch || !window.DOMParser) {
        return;
    }

    // Un clic à la fois : chaque envoi part des quantités renvoyées par le précédent.
    let queue = Promise.resolve();
    // Passe à true si l'envoi en arrière-plan échoue : on revient à l'envoi classique.
    let fallback = false;

    form.addEventListener('submit', (event) => {
        const button = event.submitter;
        // « Réserver mon box » : envoi classique vers ?page=reservation (page « Votre demande de devis »).
        if (fallback || !button || button.name !== 'action') {
            return;
        }
        event.preventDefault();
        queue = queue
            .then(() => refresh(button))
            .catch(() => {
                // Réponse inattendue ou réseau coupé : on refait le clic avec un envoi classique.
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

        // Adresse du bouton (?page=configurateur), sans l'ancre.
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
