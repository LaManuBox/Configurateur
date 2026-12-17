import * as THREE from "three";
import { GLTFLoader } from "three/addons/loaders/GLTFLoader.js";
import { clone as cloneSkeleton } from "three/addons/utils/SkeletonUtils.js";

export const models = [
  {
    id: "room",
    name: "Pièce de stockage 9m³",
    url: "/assets/models/9m3.glb",
    position: { x: 0, y: -0.05, z: 0 },
    rotation: { x: 0, y: 0, z: 0 },
    scale: 1,
    selectable: false,
    normalize: false,
    minX: -1.44,
    maxX: 1.54,
    minZ: -0.77,
    maxZ: 0.77,
  },
  {
    id: "room",
    name: "Pièce de stockage 15m³",
    url: "/assets/models/15m3.glb",
    position: { x: 0, y: -0.1, z: 0 },
    rotation: { x: 0, y: 0, z: 0 },
    scale: 1,
    selectable: false,
    normalize: false,
    minX: -3.47,
    maxX: 2.57,
    minZ: -0.8,
    maxZ: 1.25,
  },
  {
    id: "room",
    name: "Pièce de stockage 20m³",
    url: "/assets/models/20m3.glb",
    position: { x: 0, y: -0.05, z: 0 },
    rotation: { x: 0, y: 0, z: 0 },
    scale: 1,
    selectable: false,
    normalize: false,
    minX: -2.63,
    maxX: 1.4,
    minZ: -1.2,
    maxZ: 1.26,
  },
];

const loader = new GLTFLoader();
const cache = new Map();

/**
 * Charge un modèle GLTF avec cache
 *
 * @param {string} url
 * @returns {Promise<import("three/addons/loaders/GLTFLoader.js").GLTF>}
 */
export function chargerModele(url) {
  if (cache.has(url)) {
    return cache.get(url);
  }
  const promesse = new Promise((resolve, reject) => {
    loader.load(url, resolve, undefined, (error) => {
      cache.delete(url);
      console.error(`Erreur de chargement du modèle "${url}" :`, error);
      reject(error);
    });
  });
  cache.set(url, promesse);
  return promesse;
}

/**
 * Fabrique une instance prête à placer dans la scène
 *
 * @param {array} config
 * @returns {Promise<THREE.Group>}
 */
export async function creerInstance(config = {}) {
  if (!config.url) {
    throw new Error("Impossible de créer une instance sans URL de modèle.");
  }
  const gltf = await chargerModele(config.url);
  const clone = cloneSkeleton(gltf.scene);
  if (config.normalize ?? config.selectable ?? true) {
    normalizeModel(clone);
  }
  const conteneur = new THREE.Group();
  conteneur.name = config.id !== undefined ? String(config.id) : config.url;
  conteneur.add(clone);
  applyTransform(conteneur, config);
  prepareModel(conteneur, config);
  return conteneur;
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
