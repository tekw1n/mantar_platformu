// Baked ambient occlusion: a per-vertex grey factor, computed once at build time (no post-processing pass).
// Materials of these meshes must set vertexColors: true.
import * as THREE from 'three';

/** ao: (vertexIndex) -> 0..1 */
export function applyAO(geometry, ao) {
  const n = geometry.attributes.position.count;
  const col = new Float32Array(n * 3);
  for (let i = 0; i < n; i++) col.fill(ao(i), i * 3, i * 3 + 3);
  geometry.setAttribute('color', new THREE.BufferAttribute(col, 3));
}
