// PBR materials with procedural 512x512 canvas textures (colour + bump/roughness). Everything seeded, everything disposable.
import * as THREE from 'three';

export function createMaterials(rand, q) {
  const S = q.tex;
  const textures = [];
  const materials = [];
  const track = (m) => { materials.push(m); return m; };
  const css = (c) => '#' + c.getHexString();

  function canvas(size) {
    const c = document.createElement('canvas');
    c.width = c.height = size;
    return c;
  }
  function texture(c, srgb, repeatV = 1) {
    const t = new THREE.CanvasTexture(c);
    t.wrapS = t.wrapT = THREE.RepeatWrapping;
    t.repeat.set(1, repeatV);
    t.anisotropy = 4;
    if (srgb) t.colorSpace = THREE.SRGBColorSpace;
    textures.push(t);
    return t;
  }
  /** Draw fn(x) at x and at the wrapped position so the u seam is invisible. */
  function wrapped(x, w, size, fn) {
    fn(x);
    if (x < w) fn(x + size);
    if (x > size - w) fn(x - size);
  }

  /**
   * Colour map + one grey map used as bump AND roughness. Texture space: u around, v from the centre (canvas bottom)
   * to the rim (canvas top). Radial fibrils are therefore vertical lines.
   */
  function surfaceMaps(hex, surface, size = S, repeatV = 1) {
    const base = new THREE.Color(hex);
    const dark = base.clone().offsetHSL(0, 0.04, -0.13);
    const light = base.clone().offsetHSL(0, -0.05, 0.11);
    const c = canvas(size);
    const g = c.getContext('2d');
    const h = canvas(size);
    const hg = h.getContext('2d');
    g.fillStyle = css(base);
    g.fillRect(0, 0, size, size);
    hg.fillStyle = surface === 'moist' ? '#9a9a9a' : '#d6d6d6';
    hg.fillRect(0, 0, size, size);

    const grad = g.createLinearGradient(0, 0, 0, size);
    grad.addColorStop(0, css(light));
    grad.addColorStop(1, css(dark));
    g.globalAlpha = 0.55;
    g.fillStyle = grad;
    g.fillRect(0, 0, size, size);

    // soft colour blotches
    for (let i = 0; i < 46; i++) {
      const x = rand() * size, y = rand() * size, r = (0.02 + rand() * 0.06) * size;
      const col = rand() < 0.55 ? css(dark) : css(light);
      wrapped(x, r, size, (xx) => {
        g.fillStyle = col;
        [1, 0.68, 0.4].forEach((k) => { g.globalAlpha = surface === 'scaly' || surface === 'warty' ? 0.02 : 0.04; g.beginPath(); g.arc(xx, y, r * k, 0, 6.2832); g.fill(); });
      });
    }
    // fibrils
    const nFib = surface === 'fibrous' ? 360 : 24; // radial fibrils only read as natural on fibrous skins
    for (let i = 0; i < nFib; i++) {
      const x = rand() * size, drift = (rand() - 0.5) * 6;
      const lw = 0.5 + rand() * 1.3;
      const dk = rand() < 0.6;
      [[g, dk ? css(dark) : css(light), 0.07 + rand() * 0.08], [hg, dk ? '#808080' : '#ffffff', 0.16]].forEach(([ctx, col, a]) => {
        ctx.globalAlpha = a; ctx.strokeStyle = col; ctx.lineWidth = lw;
        ctx.beginPath(); ctx.moveTo(x, 0); ctx.lineTo(x + drift, size); ctx.stroke();
      });
    }
    if (surface === 'warty') { // many small warts: no large blotches
      for (let i = 0; i < size * 2.2; i++) {
        const x = rand() * size, y = rand() * size, w = 1.2 + rand() * 3.2;
        const dk = rand() < 0.6;
        wrapped(x, w, size, (xx) => {
          g.globalAlpha = 0.2; g.fillStyle = dk ? css(dark) : css(light);
          g.beginPath(); g.arc(xx, y, w, 0, 6.2832); g.fill();
          hg.globalAlpha = 0.5; hg.fillStyle = dk ? '#707070' : '#ffffff';
          hg.beginPath(); hg.arc(xx, y, w, 0, 6.2832); hg.fill();
        });
      }
    }
    if (surface === 'scaly') {
      for (let i = 0; i < size * 0.9; i++) {
        const x = rand() * size, y = size * (1 - Math.pow(rand(), 0.8)), w = 3 + rand() * 9, hh = w * (0.45 + rand() * 0.4);
        const dk = rand() < 0.65;
        wrapped(x, w, size, (xx) => {
          g.globalAlpha = 0.34; g.fillStyle = dk ? css(dark) : css(light);
          g.beginPath(); g.ellipse(xx, y, w, hh, 0, 0, 6.2832); g.fill();
          hg.globalAlpha = 0.55; hg.fillStyle = '#ffffff';
          hg.beginPath(); hg.ellipse(xx, y, w * 0.9, hh * 0.9, 0, 0, 6.2832); hg.fill();
        });
      }
    }
    if (surface === 'pruinose') {
      for (let i = 0; i < 3000; i++) {
        g.globalAlpha = 0.08; g.fillStyle = '#ffffff';
        g.beginPath(); g.arc(rand() * size, rand() * size, 0.6 + rand() * 0.9, 0, 6.2832); g.fill();
      }
    }
    if (surface === 'smooth' || surface === 'moist') {
      for (let i = 0; i < 800; i++) {
        g.globalAlpha = 0.04; g.fillStyle = css(dark);
        g.beginPath(); g.arc(rand() * size, rand() * size, 0.5 + rand(), 0, 6.2832); g.fill();
      }
    }
    g.globalAlpha = hg.globalAlpha = 1;
    return { map: texture(c, true, repeatV), bump: texture(h, false, repeatV) };
  }

  function marbleMaps(hex, size = S) {
    const c = canvas(size);
    const g = c.getContext('2d');
    g.fillStyle = hex;
    g.fillRect(0, 0, size, size);
    for (let i = 0; i < 34; i++) {
      let x = rand() * size, y = rand() * size, a = rand() * 6.2832;
      g.beginPath(); g.moveTo(x, y);
      for (let k = 0; k < 28; k++) {
        a += (rand() - 0.5) * 1.1; x += Math.cos(a) * size * 0.02; y += Math.sin(a) * size * 0.02;
        g.lineTo(((x % size) + size) % size, ((y % size) + size) % size);
      }
      g.globalAlpha = 0.3; g.strokeStyle = '#6a4a38'; g.lineWidth = 1 + rand() * 2; g.stroke();
    }
    g.globalAlpha = 1;
    return texture(c, true);
  }

  const ROUGH = { moist: 0.7, smooth: 1, scaly: 1, fibrous: 1, pruinose: 1 };

  return {
    /** [outer textured, inner flesh] for the two material groups of the cap. */
    cap(hex, surface) {
      const { map, bump } = surfaceMaps(hex, surface);
      const outer = track(new THREE.MeshStandardMaterial({ map, bumpMap: bump, bumpScale: surface === 'scaly' ? 1.6 : 0.9, roughnessMap: bump, roughness: ROUGH[surface] ?? 1, metalness: 0, side: THREE.DoubleSide }));
      const flesh = track(new THREE.MeshStandardMaterial({ color: new THREE.Color(hex).lerp(new THREE.Color('#f3ead8'), 0.7), roughness: 0.85, side: THREE.DoubleSide }));
      return [outer, flesh];
    },
    stipe(hex) {
      const { map, bump } = surfaceMaps(hex, 'fibrous', Math.min(S, 256), 2);
      return track(new THREE.MeshStandardMaterial({ map, bumpMap: bump, bumpScale: 1.2, roughnessMap: bump, roughness: 1, side: THREE.DoubleSide }));
    },
    stipeInner() {
      return track(new THREE.MeshStandardMaterial({ color: 0x4a3a2c, roughness: 1, side: THREE.DoubleSide }));
    },
    /** Vertex-coloured thin geometry (gills, pores, ridges, morel). */
    vertexColored(rough = 0.75, flat = false) {
      return track(new THREE.MeshStandardMaterial({ vertexColors: true, roughness: rough, side: THREE.DoubleSide, flatShading: flat }));
    },
    veil(hex) {
      return track(new THREE.MeshStandardMaterial({ color: hex, roughness: 0.62, side: THREE.DoubleSide }));
    },
    volva(hex) {
      const { map, bump } = surfaceMaps(hex, 'pruinose', Math.min(S, 256));
      return track(new THREE.MeshStandardMaterial({ map, bumpMap: bump, bumpScale: 0.8, roughnessMap: bump, roughness: 1, side: THREE.DoubleSide }));
    },
    peridium(hex) {
      const { map, bump } = surfaceMaps(hex, 'warty');
      return track(new THREE.MeshStandardMaterial({ map, bumpMap: bump, bumpScale: 2.2, roughnessMap: bump, roughness: 1, side: THREE.DoubleSide }));
    },
    gleba(hex) {
      return track(new THREE.MeshStandardMaterial({ map: marbleMaps(hex), roughness: 0.8, side: THREE.DoubleSide }));
    },
    dispose() {
      textures.forEach((t) => t.dispose());
      materials.forEach((m) => m.dispose());
    },
  };
}
