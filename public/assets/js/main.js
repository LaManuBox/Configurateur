import "./nav.js";
import "./configurateur.js";
import { initScene } from "./scene.js";
import { models } from "./models.js";

const container = document.querySelector("#scene-container");
if (container) {
  const scene3d = initScene(container, models);
  const lireQuantites = () => {
    const quantites = new Map();
    const champs = document.querySelectorAll(
      '[data-maj="quantites"] input[name^="objets["]',
    );
    for (const champ of champs) {
      const correspondance = /^objets\[(\d+)\]$/.exec(champ.name);
      const quantite = Number.parseInt(champ.value, 10);
      if (!correspondance || !Number.isInteger(quantite) || quantite <= 0) {
        continue;
      }
      quantites.set(Number(correspondance[1]), quantite);
    }
    return quantites;
  };
  const synchroniser = () => {
    scene3d.synchroniser(lireQuantites());
  };
  document.addEventListener("panier:maj", synchroniser);
  synchroniser();
}
