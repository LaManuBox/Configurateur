import * as THREE from "three";

const _box = new THREE.Box3();
const _size = new THREE.Vector3();

/**
 * Permet de récupérer les dimensions d'un objet
 * @returns Tableau de la taille d'un objet
 */
export function getSizeXZ(object) {
  _box.setFromObject(object);
  _box.getSize(_size);
  return { x: _size.x, z: _size.z };
}
