import "./nav.js";
import "./configurateur.js";
import { initScene } from "./scene.js";
import { models } from "./models.js";

const container = document.querySelector("#scene-container");
if (container) {
  initScene(container, models);
}

