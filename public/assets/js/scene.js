import * as THREE from "three";
import { creerInstance, models } from "./models.js";
import { catalogueObjets } from "./catalogue.js";
import { getSizeXZ } from "./bounds.js";

const ANCRE = { x: 0, y: 0, z: 0 };

export function initScene(container, configList = models) {
  if (!container) {
    throw new Error("Conteneur 3D introuvable.");
  }
  const width = container.clientWidth || 600;
  const height = container.clientHeight || 360;
  const scene = new THREE.Scene();
  scene.background = null;
  const camera = new THREE.PerspectiveCamera(40, width / height, 0.1, 1000);
  const renderer = new THREE.WebGLRenderer({ antialias: true, alpha: true });
  renderer.setClearColor(0x000000, 0);
  renderer.setSize(width, height);
  renderer.setPixelRatio(Math.min(window.devicePixelRatio, 2));
  renderer.shadowMap.enabled = true;
  renderer.outputColorSpace = THREE.SRGBColorSpace;
  renderer.toneMapping = THREE.ACESFilmicToneMapping;
  renderer.toneMappingExposure = 1;
  renderer.shadowMap.enabled = true;
  container.innerHTML = "";
  container.appendChild(renderer.domElement);
  // éclairage
  const ambientLight = new THREE.HemisphereLight(0xe9e2d2, 0x343b35, 3);
  scene.add(ambientLight);
  const mainLight = new THREE.DirectionalLight(0xffedda, 2);
  mainLight.position.set(3, 7, 4);
  mainLight.castShadow = true;
  mainLight.shadow.mapSize.set(2048, 2048);
  mainLight.shadow.bias = -0.0001;
  mainLight.shadow.normalBias = 0.02;
  mainLight.shadow.radius = 8;
  scene.add(mainLight);
  // Tube
  const tubeMaterial = new THREE.MeshStandardMaterial({
    color: 0xededed,
    emissive: 0xededed,
    emissiveIntensity: 1.2,
  });
  const tubeGeometry = new THREE.BoxGeometry(1.8, 0.04, 0.04);
  const tube = new THREE.Mesh(tubeGeometry, tubeMaterial);
  scene.add(tube);
  const tubeLight = new THREE.PointLight(0xfff1dc, 15, 10);
  tubeLight.position.set(0, 0, 0);
  scene.add(tubeLight);
  // objets du panier vidé puis reconstruit à chaque changement
  const groupePanier = new THREE.Group();
  groupePanier.name = "panier";
  scene.add(groupePanier);
  const objetsFixes = [];
  let generation = 0;
  let file = Promise.resolve();
  let detruit = false;
  let boxCurrent = models[2];
  let displayBox = null;
  // la box
  async function chargeBox(config) {
    try {
      const piece = await creerInstance(config);
      if (detruit) return;
      if (displayBox) {
        scene.remove(displayBox);
      }
      scene.add(piece);
      displayBox = piece;
      objetsFixes.push(piece);
    } catch (error) {
      console.error("La pièce 3D n'a pas pu être chargée :", error);
    }
  }
  chargeBox(boxCurrent);

  // Redimensionnement selon la taille du conteneur
  const handleResize = () => {
    const newWidth = container.clientWidth || 600;
    const newHeight = container.clientHeight || 360;
    camera.aspect = newWidth / newHeight;
    camera.updateProjectionMatrix();
    updateCamera();
    renderer.setSize(newWidth, newHeight);
  };
  window.addEventListener("resize", handleResize);
  function updateCamera() {
    const width = container.clientWidth;
    if (width < 600) {
      camera.position.set(-5, 2, 6);
    } else if (width < 1024) {
      camera.position.set(-3.8, 1.7, 4.5);
    } else {
      camera.position.set(-3.5, 2, 5);
    }
    camera.lookAt(-0.7, 1, 0);
  }
  updateCamera();

  // Boucle de rendu
  let animationFrameId;
  function animate() {
    animationFrameId = requestAnimationFrame(animate);
    renderer.render(scene, camera);
  }
  animate();

  /**
   * Position dans la box
   *
   * @param {number} index
   * @returns {{x: number, y: number, z: number}}
   */
  function position(index) {
    if (index === 0) return ANCRE;
    const angle = index * 2;
    const rayon = 0.4 * Math.sqrt(index);
    return {
      x: ANCRE.x + Math.cos(angle) * rayon,
      y: ANCRE.y,
      z: ANCRE.z + Math.sin(angle) * rayon,
    };
  }

  function viderPanier() {
    for (const enfant of [...groupePanier.children]) {
      groupePanier.remove(enfant);
    }
  }

  async function reconstruire(quantites, jeton) {
    if (jeton !== generation || detruit) return;
    viderPanier();
    const objets = [];
    let total = 0;
    for (const [id, quantite] of quantites) {
      const modele = catalogueObjets[id];
      if (!modele) {
        console.warn(`Aucun modèle 3D n'est disponible pour l'objet ${id}.`);
        continue;
      }
      for (let index = 0; index < quantite; index += 1) {
        if (jeton !== generation || detruit) return;
        try {
          const objet = await creerInstance({ ...modele, id });
          if (jeton !== generation || detruit) return;
          const { x } = getSizeXZ(objet);
          objets.push(objet);
          total += x;
        } catch (error) {
          console.error(`L'objet ${id} n'a pas pu être créé :`, error);
        }
      }
      console.log(total, chooseBox(total).name)
    }
    let intendedBox = chooseBox(total);
    if (intendedBox !== boxCurrent) {
      boxCurrent = intendedBox;
      await chargeBox(boxCurrent);
    }
    let cursor = boxCurrent.minX;
    let bottom = boxCurrent.minZ;
    for (const objet of objets) {
      const { x, z } = getSizeXZ(objet);
      objet.position.x = cursor + x / 2;
      objet.position.z = bottom + z / 2;
      groupePanier.add(objet);
      cursor += x;
    }
  }

  function chooseBox(largeurTotale) {
    for (const model of models) {
      const place = model.maxX - model.minX;
      if (largeurTotale <= place) {
        return model;
      }
    }
    return models[models.length - 1];
  }

  /**
   * Aligne la scène sur les quantités du panier
   *
   * @returns {Promise<void>}
   */
  function synchroniser(quantites) {
    generation += 1;
    const jeton = generation;
    const entree = normaliserQuantites(quantites);
    file = file
      .then(() => reconstruire(entree, jeton))
      .catch((error) => {
        console.error("La mise à jour de la scène a échoué :", error);
      });
    return file;
  }

  // nettoyage
  function dispose() {
    detruit = true;
    generation += 1;
    cancelAnimationFrame(animationFrameId);
    window.removeEventListener("resize", handleResize);
    const geometries = new Set();
    const materials = new Set();
    const collecter = (racine) => {
      racine.traverse((child) => {
        if (!child.isMesh) return;
        if (child.geometry) geometries.add(child.geometry);
        if (Array.isArray(child.material)) {
          child.material.forEach((mat) => materials.add(mat));
        } else if (child.material) {
          materials.add(child.material);
        }
      });
    };
    collecter(groupePanier);
    objetsFixes.forEach(collecter);
    viderPanier();
    scene.remove(groupePanier);
    objetsFixes.forEach((objet) => scene.remove(objet));
    objetsFixes.length = 0;
    geometries.forEach((geometry) => geometry.dispose());
    materials.forEach((material) => material.dispose());
    renderer.dispose();
  }
  return { synchroniser, dispose };
}

function normaliserQuantites(quantites) {
  const entrees =
    quantites instanceof Map
      ? [...quantites.entries()]
      : Object.entries(quantites ?? {});
  return entrees
    .map(([id, quantite]) => [Number(id), Math.floor(Number(quantite))])
    .filter(([id, quantite]) => Number.isInteger(id) && id > 0 && quantite > 0)
    .map(([id, quantite]) => [id, Math.min(quantite, 99)]);
}
