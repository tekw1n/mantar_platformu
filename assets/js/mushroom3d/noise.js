// Seeded 3D gradient noise (Perlin). Pure module (no three.js) so it can be checked with node.
// Sample at 3D positions, never in (s, theta) parameter space: seams and poles then match by construction.

/** rand: () -> [0,1). Returns { noise(x,y,z), fbm(x,y,z,octaves) }, both in [-1,1]. */
export function createNoise(rand) {
  const perm = Array.from({ length: 256 }, (_, i) => i);
  for (let i = 255; i > 0; i--) {
    const j = Math.floor(rand() * (i + 1));
    [perm[i], perm[j]] = [perm[j], perm[i]];
  }
  const p = (i) => perm[i & 255];
  const fade = (t) => t * t * t * (t * (t * 6 - 15) + 10);
  const lerp = (a, b, t) => a + (b - a) * t;
  const grad = (h, x, y, z) => { // one of the 12 cube-edge directions
    const k = h & 15;
    const u = k < 8 ? x : y, v = k < 4 ? y : k === 12 || k === 14 ? x : z;
    return (k & 1 ? -u : u) + (k & 2 ? -v : v);
  };
  function noise(x, y, z) {
    const X = Math.floor(x), Y = Math.floor(y), Z = Math.floor(z);
    x -= X; y -= Y; z -= Z;
    const corner = (i, j, k) => grad(p(p(p(X + i) + Y + j) + Z + k), x - i, y - j, z - k);
    const u = fade(x), v = fade(y);
    const n = lerp(
      lerp(lerp(corner(0, 0, 0), corner(1, 0, 0), u), lerp(corner(0, 1, 0), corner(1, 1, 0), u), v),
      lerp(lerp(corner(0, 0, 1), corner(1, 0, 1), u), lerp(corner(0, 1, 1), corner(1, 1, 1), u), v),
      fade(z));
    return Math.max(-1, Math.min(1, n));
  }
  function fbm(x, y, z, octaves = 3) {
    let sum = 0, amp = 1, norm = 0;
    for (let o = 0; o < octaves; o++) {
      const f = 1 << o;
      sum += amp * noise(x * f + o * 17.3, y * f, z * f);
      norm += amp;
      amp *= 0.5;
    }
    return sum / norm;
  }
  return { noise, fbm };
}
