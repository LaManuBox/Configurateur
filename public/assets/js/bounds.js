import * as THREE from "three";

/**
 * Limites horizontales de la box, en mètres.
 *
 * Ces valeurs sont calées sur le modèle public/models/20m3.glb
 * (qui s'étend de -2 à 2 en X et de -1.25 à 1.25 en Z).
 * Adapte-les à ta propre box.
 */
export const ROOM_BOUNDS = {
  minX: -1.95,
  maxX: 1.95,
  minZ: -1.2,
  maxZ: 1.2,
};

const _box = new THREE.Box3();
const _size = new THREE.Vector3();

/**
 * Rayon horizontal approximatif de l'objet (vu du dessus).
 * Sert à empêcher un meuble de traverser les murs.
 */
export function getHorizontalRadius(object) {
  _box.setFromObject(object);
  _box.getSize(_size);
  return Math.max(_size.x, _size.z) * 0.45;
}

/**
 * Ramène un meuble à l'intérieur de la box.
 * Modifie object.position.x / object.position.z et renvoie l'objet.
 *
 * @param {THREE.Object3D} object
 * @param {{minX:number,maxX:number,minZ:number,maxZ:number}} [bounds]
 */
export function clampToWalls(object, bounds = ROOM_BOUNDS) {
  const radius = getHorizontalRadius(object);

  object.position.x = THREE.MathUtils.clamp(
    object.position.x,
    bounds.minX + radius,
    bounds.maxX - radius,
  );
  object.position.z = THREE.MathUtils.clamp(
    object.position.z,
    bounds.minZ + radius,
    bounds.maxZ - radius,
  );

  return object;
}
