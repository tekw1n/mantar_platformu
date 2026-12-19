// Height canvas pixels (grey, RGBA) to tangent-space normal map pixels. No three.js import: checked with plain node.

/**
 * k: slope per grey level. u (x) always wraps; v (y) wraps only for tiling textures, otherwise it is clamped.
 * grain: micro relief in grey levels, from a fixed hash, so it takes nothing from the seeded stream.
 * flatBottom: fade out over the lowest rows (the cap centre, where every u meets and the tangent frame degenerates).
 */
export function normalPixels(rgba, size, k, { grain = 0, wrapV = false, flatBottom = false } = {}) {
  const h = new Float32Array(size * size);
  for (let y = 0; y < size; y++) {
    for (let x = 0; x < size; x++) {
      const n = Math.imul(((x >> 1) * 73856093) ^ ((y >> 1) * 19349663), 0x27d4eb2d) >>> 24;
      h[y * size + x] = rgba[(y * size + x) * 4] + grain * (n / 255 - 0.5);
    }
  }
  const out = new Uint8ClampedArray(size * size * 4);
  const row = (y) => (wrapV ? (y + size) % size : Math.min(size - 1, Math.max(0, y))) * size;
  for (let y = 0; y < size; y++) {
    const s = flatBottom ? k * Math.min(1, (size - 1 - y) / (size * 0.08)) : k;
    for (let x = 0; x < size; x++) {
      const dx = h[y * size + ((x + 1) % size)] - h[y * size + ((x + size - 1) % size)];
      const dy = h[row(y + 1) + x] - h[row(y - 1) + x];
      const nx = -dx * s, ny = dy * s; // canvas y points down, texture v (green) up
      const len = Math.sqrt(nx * nx + ny * ny + 1);
      const i = (y * size + x) * 4;
      out[i] = 127.5 + 127.5 * nx / len;
      out[i + 1] = 127.5 + 127.5 * ny / len;
      out[i + 2] = 127.5 + 127.5 / len;
      out[i + 3] = 255;
    }
  }
  return out;
}
