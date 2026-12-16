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
