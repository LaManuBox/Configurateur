// Sans JavaScript, le formulaire est envoyé normalement et la page se recharge
(() => {
  const form = document.getElementById("configurateur");
  if (!form || !window.fetch || !window.DOMParser) {
    return;
  }

  let queue = Promise.resolve();
  let fallback = false;
  form.addEventListener("submit", (event) => {
    const button = event.submitter;
    if (fallback || !button || button.name !== "action") {
      return;
    }
    event.preventDefault();
    queue = queue
      .then(() => refresh(button))
      .catch(() => {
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
    const url = new URL(button.formAction, window.location.href);
    url.hash = "";
    const response = await fetch(url, {
      method: "POST",
      body: data,
      credentials: "same-origin",
    });
    if (!response.ok) {
      throw new Error(`Réponse ${response.status}`);
    }
    const page = new DOMParser().parseFromString(
      await response.text(),
      "text/html",
    );

    const zones = [...document.querySelectorAll("[data-maj]")].map((zone) => [
      zone,
      page.querySelector(`[data-maj="${CSS.escape(zone.dataset.maj)}"]`),
    ]);
    if (zones.length === 0 || zones.some(([, next]) => next === null)) {
      throw new Error("Zone introuvable dans la réponse");
    }
    const zoneName = button.closest("[data-maj]")?.dataset.maj;
    zones.forEach(([zone, next]) =>
      zone.replaceWith(document.importNode(next, true)),
    );
    if (zoneName) {
      document
        .querySelector(
          `[data-maj="${CSS.escape(zoneName)}"] button[value="${CSS.escape(button.value)}"]`,
        )
        ?.focus({ preventScroll: true });
    }
    document.dispatchEvent(new CustomEvent("panier:maj"));
  }
})();
