import * as THREE from "three";
import { loadModelsFromConfig, models } from "./models.js";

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
  renderer.shadowMap.type = THREE.PCFSoftShadowMap;
  container.innerHTML = "";
  container.appendChild(renderer.domElement);
  // éclairage
  const ambientLight = new THREE.AmbientLight(0xffffff, 1.5);
  scene.add(ambientLight);
  const dirLight = new THREE.DirectionalLight(0xffffff, 5.5);
  dirLight.position.set(5, 8, 5);
  dirLight.castShadow = true;
  dirLight.shadow.mapSize.width = 2048;
  dirLight.shadow.mapSize.height = 2048;
  dirLight.shadow.bias = -0.0001;
  dirLight.shadow.normalBias = 0.02;
  scene.add(dirLight);
  // Chargement des objets de la liste
  const { selectableObjects, loadedModels } = loadModelsFromConfig(
    scene,
    configList,
  );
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

  // nettoyage
  return () => {
    cancelAnimationFrame(animationFrameId);
    window.removeEventListener("resize", handleResize);
    loadedModels.forEach(({ object }) => {
      scene.remove(object);
      object.traverse((child) => {
        if (child.isMesh) {
          child.geometry?.dispose();
          if (Array.isArray(child.material)) {
            child.material.forEach((mat) => mat.dispose());
          } else {
            child.material?.dispose();
          }
        }
      });
    });
    loadedModels.clear();
    selectableObjects.length = 0;
    renderer.dispose();
  };
}
