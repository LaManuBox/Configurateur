import * as THREE from "three";
import { GLTFLoader } from "three/addons/loaders/GLTFLoader.js";
import { clampToWalls } from "./bounds.js";

export const models = [
  {
    id: "room",
    name: "Pièce de stockage 20m³",
    url: "/assets/models/20m3.glb",
    position: { x: 0, y: 0, z: 0 },
    rotation: { x: 0, y: 0, z: 0 },
    scale: 1,
    selectable: false,
  },
  {
    id: "chair-1",
    name: "Chaise 1",
    url: "/assets/models/chaise.glb",
    position: { x: 1, y: 0.103, z: 0.9 },
    rotation: { x: 0, y: Math.PI, z: 0 },
    scale: 1,
    selectable: true,
  },
  {
    id: "canape",
    name: "Canape",
    url: "/assets/models/canape_3_places.glb",
    position: { x: -3.5, y: 0.103, z: -1.2 },
    rotation: { x: 0, y: 0, z: 0 },
    scale: 1,
    selectable: true,
  },
  {
    id: "grand_carton",
    name: "Grand carton",
    url: "/assets/models/grand_carton.glb",
    position: { x: 1.1, y: 0.103, z: -0.2 },
    rotation: { x: 0, y: 0, z: 0 },
    scale: 1,
    selectable: true,
  },
  {
    id: "grand_carton",
    name: "Grand carton",
    url: "/assets/models/micro_ondes.glb",
    position: { x: -4.1, y: 0.103, z: 12 },
    rotation: { x: 0, y: 0, z: 0 },
    scale: 1,
    selectable: true,
  },
];

/**
 * Charge tous les modèles de la liste et les ajoute
 * applique position / rotation / scale
 * active les ombres et renseigne userData
 *
 * @param {THREE.Scene} scene
 * @param {Array<object>} configList
 */
export function loadModelsFromConfig(scene, configList = models) {
  const loader = new GLTFLoader();
  const selectableObjects = [];
  const loadedModels = new Map();

  for (const config of configList) {
    loader.load(
      config.url,
      (gltf) => {
        const container = new THREE.Group();
        container.name = config.id;
        container.add(gltf.scene);
        if (config.normalize ?? config.selectable) {
          normalizeModel(gltf.scene);
        }
        applyTransform(container, config);
        prepareModel(container, config);
        if (config.selectable) {
          clampToWalls(container);
          container.updateMatrixWorld(true);
        }
        scene.add(container);
        loadedModels.set(config.id, { config, object: container });
        if (config.selectable) {
          selectableObjects.push(container);
        }
      },
      undefined,
      (error) => {
        console.error(
          `Erreur de chargement pour "${config.id}" (${config.url}) :`,
          error,
        );
      },
    );
  }
  return { selectableObjects, loadedModels };
}

export function applyTransform(object, config = {}) {
  const position = config.position ?? {};
  object.position.set(position.x ?? 0, position.y ?? 0, position.z ?? 0);
  const rotation = config.rotation ?? {};
  object.rotation.set(rotation.x ?? 0, rotation.y ?? 0, rotation.z ?? 0);
  const scale = config.scale ?? 1;
  if (typeof scale === "number") {
    object.scale.setScalar(scale);
  } else {
    object.scale.set(scale.x ?? 1, scale.y ?? 1, scale.z ?? 1);
  }
  return object;
}

function prepareModel(object, config) {
  object.userData.modelId = config.id;
  object.userData.selectable = Boolean(config.selectable);
  object.traverse((child) => {
    if (!child.isMesh) return;
    child.castShadow = true;
    child.receiveShadow = true;
    child.userData.modelId = config.id;
  });
}

function normalizeModel(object) {
  object.updateMatrixWorld(true);
  const box = new THREE.Box3().setFromObject(object);
  if (box.isEmpty()) return object;
  const center = box.getCenter(new THREE.Vector3());
  object.position.x -= center.x;
  object.position.z -= center.z;
  object.position.y -= box.min.y;
  return object;
}
