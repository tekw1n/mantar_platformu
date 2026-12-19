// Automatic framing from the model's real bounds: the whole mushroom stays inside the frustum at every aspect ratio.
import * as THREE from 'three';

export function createFraming(camera, controls, group) {
  group.updateMatrixWorld(true);
  const box = new THREE.Box3().setFromObject(group);
  const center = box.getCenter(new THREE.Vector3());
  // Tight sphere around the real vertices (instanced meshes of a GLB are skipped): fits at EVERY orbit angle, so auto-rotate never clips.
  let r2 = 0;
  const v = new THREE.Vector3();
  group.traverse((o) => {
    if (!o.isMesh || o.isInstancedMesh) return;
    const p = o.geometry.attributes.position;
    for (let i = 0; i < p.count; i++) r2 = Math.max(r2, v.fromBufferAttribute(p, i).applyMatrix4(o.matrixWorld).distanceToSquared(center));
  });
  const sphere = new THREE.Sphere(center, Math.sqrt(r2) || box.getBoundingSphere(new THREE.Sphere()).radius);
  let touched = false;
  controls.addEventListener('start', () => { touched = true; });

  function distanceFor() {
    const vf = THREE.MathUtils.degToRad(camera.fov);
    const hf = 2 * Math.atan(Math.tan(vf / 2) * camera.aspect);
    return (sphere.radius / Math.sin(Math.min(vf, hf) / 2)) * 1.05;
  }

  function place(dir, save) {
    const dist = distanceFor();
    controls.target.copy(sphere.center);
    controls.minDistance = dist * 0.4;
    controls.maxDistance = dist * 2.4;
    controls.minPolarAngle = 0;
    controls.maxPolarAngle = Math.PI; // bottom views are wanted
    camera.position.copy(sphere.center).addScaledVector(dir, dist);
    camera.near = dist / 100;
    camera.far = dist * 12;
    camera.updateProjectionMatrix();
    controls.update();
    if (save) controls.saveState();
  }

  const az = THREE.MathUtils.degToRad(35), pol = THREE.MathUtils.degToRad(80); // three-quarter view, a little above the horizon so stalk and veils show
  const initial = new THREE.Vector3(Math.sin(az) * Math.sin(pol), Math.cos(pol), Math.cos(az) * Math.sin(pol));

  return {
    sphere,
    box,
    info: () => ({ size: box.getSize(new THREE.Vector3()).toArray().map((n) => +n.toFixed(2)), distance: +camera.position.distanceTo(controls.target).toFixed(2), aspect: +camera.aspect.toFixed(2) }),
    /** Call after every resize: re-fits, keeping the user's viewing direction once they have moved the camera. */
    refit() {
      if (!touched) place(initial, true);
      else place(camera.position.clone().sub(controls.target).normalize(), false);
    },
    resetView() { controls.reset(); touched = false; },
  };
}
