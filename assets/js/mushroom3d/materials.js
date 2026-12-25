// PBR materials with procedural 512x512 canvas textures (colour + normal/roughness). Everything seeded, everything disposable.
import * as THREE from 'three';
import { normalPixels } from './normal-map.js';

/**
 * Cheap stand-in for light scattering in thin flesh: direct light wraps past the terminator. No colour tint:
 * white gills and rings are identification traits and must keep their stored colour.
 * Not copied by material.clone(), so whoever clones has to carry onBeforeCompile over.
 */
const DIFFUSE = 'reflectedLight.directDiffuse += irradiance * BRDF_Lambert( material.diffuseColor );';
function wrapLight(shader) {
  const chunk = THREE.ShaderChunk.lights_physical_pars_fragment;
  if (!chunk.includes(DIFFUSE)) return; // other three.js version: plain lighting
  shader.fragmentShader = shader.fragmentShader.replace('#include <lights_physical_pars_fragment>', chunk.replace(DIFFUSE,
    `float wrapNL = saturate( ( dot( geometryNormal, directLight.direction ) + 0.5 ) / 1.5 );
\treflectedLight.directDiffuse += ( irradiance + ( wrapNL - dotNL ) * 0.6 * directLight.color ) * BRDF_Lambert( material.diffuseColor );`));
}
const soften = (m) => { m.onBeforeCompile = wrapLight; return m; };

export function createMaterials(rand, q, noise) {
  const S = q.tex;
  const textures = [];
  const materials = [];
  const track = (m) => { m.envMapIntensity = 0.32; materials.push(m); return m; }; // IBL strength for procedural skins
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
  /**
   * Macro layer: large soft patches of darker colour and uneven gloss, painted over a finished pair of maps. Sampled on
   * a small canvas and upscaled. disc: texture v is the radius (cap), otherwise the height of a cylinder (stalk).
   */
  function mottle(maps, disc, strength = 1) {
    const n = 64;
    const c = canvas(n);
    const g = c.getContext('2d');
    const img = g.createImageData(n, n);
    for (let y = 0; y < n; y++) {
      const v = 1 - (y + 0.5) / n;
      for (let x = 0; x < n; x++) {
        const a = ((x + 0.5) / n) * 6.2832;
        const r = disc ? v : 0.6;
        const f = noise.fbm(Math.cos(a) * r * 3.1, disc ? 0.5 : v * 3.1, Math.sin(a) * r * 3.1, 3);
        const i = (y * n + x) * 4;
        img.data[i] = 70; img.data[i + 1] = 40; img.data[i + 2] = 20;
        img.data[i + 3] = Math.max(0, Math.min(1, (f + 0.1) * 2.4)) * 255;
      }
    }
    g.putImageData(img, 0, 0);
    [[maps.map.image, disc ? 0.28 : 0.1], [maps.bump.image, disc ? 0.2 : 0.1]].forEach(([target, alpha], layer) => {
      const t = target.getContext('2d');
      t.globalAlpha = layer ? alpha : alpha * strength; // gloss stays uneven, colour patches fade on pale skins
      t.drawImage(c, 0, 0, target.width, target.height);
      t.globalAlpha = 1;
    });
  }

  /** Normal map from a finished height canvas. strength is in the same range as the former bumpScale. */
  function normalMap(height, strength, opts, repeatU = 1, repeatV = 1) {
    const size = height.width;
    const c = canvas(size);
    const k = (strength * 2 / 255) * (size / 512); // smaller textures have steeper steps per texel
    const data = normalPixels(height.getContext('2d').getImageData(0, 0, size, size).data, size, k, opts);
    c.getContext('2d').putImageData(new ImageData(data, size, size), 0, 0);
    const t = texture(c, false);
    t.repeat.set(repeatU, repeatV);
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

  /** Pattern layer painted over surfaceMaps. Canvas bottom = cap centre, top = rim, so horizontal bands are concentric. */
  function capDetail(maps, hex, pattern, veil, toast) {
    const g = maps.map.image.getContext('2d'), hg = maps.bump.image.getContext('2d');
    const size = maps.map.image.width;
    /** Blob of world radius r at distance s from the centre, widened in u so it stays round on the cap. */
    const blob = (u, s, r, color, alpha, height) => {
      const x = u * size, y = size * (1 - s), rx = r * size / (6.2832 * Math.max(s, 0.12)), ry = r * size / 1.15;
      const k = Array.from({ length: 7 }, () => 0.7 + 0.5 * rand());
      wrapped(x, rx * 1.3, size, (xx) => {
        [[g, color, alpha], [hg, height, 1]].forEach(([ctx, col, a]) => {
          if (!col) return;
          ctx.globalAlpha = a; ctx.fillStyle = col; ctx.beginPath();
          k.forEach((q2, i) => ctx.lineTo(xx + Math.cos(i * 0.898) * rx * q2, y + Math.sin(i * 0.898) * ry * q2));
          ctx.fill();
        });
      });
    };
    // darkening per pattern: coarse already sits on a pale ground, light must stay faint
    const dark = css(new THREE.Color(hex).offsetHSL(0, 0, -({ central: 0.22, scales: 0.15, zonate: 0.12 }[pattern] ?? 0.07)));
    if (toast) { // baked-crust gradient: deep centre, pale rim
      const grad = g.createLinearGradient(0, size, 0, 0);
      [[0, 'rgba(70,32,8,0.7)'], [0.55, 'rgba(160,90,30,0.25)'], [0.86, 'rgba(215,160,85,0.35)'], [1, 'rgba(245,228,190,0.85)']].forEach((s) => grad.addColorStop(...s));
      g.globalAlpha = 1; g.fillStyle = grad; g.fillRect(0, 0, size, size);
    }
    if (pattern === 'zonate') {
      for (let i = 1; i < 8; i++) {
        g.globalAlpha = 0.45; g.fillStyle = dark;
        g.fillRect(0, size * (1 - i / 8), size, size * (0.025 + 0.02 * rand()));
      }
    }
    const rings = { coarse: [0.3, 0.92, 9, 0.052], scales: [0.15, 0.9, 8, 0.032], central: [0.03, 0.45, 6, 0.028], light: [0.2, 0.85, 5, 0.022] }[pattern];
    if (rings) {
      const [from, to, count, r] = rings;
      for (let i = 0; i < count; i++) {
        const s = from + (to - from) * (i / (count - 1));
        const n = Math.max(5, Math.round(6.2832 * s / (r * 3.2)));
        for (let j = 0; j < n; j++) blob((j + rand() * 0.6) / n, s + (rand() - 0.5) * 0.03, r * (0.7 + 0.6 * rand()), dark, pattern === 'light' ? 0.45 : 0.92, '#ffffff');
      }
      if (pattern === 'coarse') { g.globalAlpha = 0.95; g.fillStyle = dark; g.fillRect(0, size * 0.8, size, size * 0.2); }
    }
    if (veil) {
      for (let i = 0; i < 190; i++) {
        const s = 0.06 + 0.91 * Math.sqrt(rand());
        blob(rand(), s, 0.026 + 0.036 * rand() * (1.15 - s), veil, 1, '#ffffff');
      }
    }
    g.globalAlpha = hg.globalAlpha = 1;
  }

  function stipeDetail(maps, pattern) {
    const g = maps.map.image.getContext('2d'), hg = maps.bump.image.getContext('2d');
    const size = maps.map.image.width;
    const line = (pts, color, width, alpha) => [[g, color], [hg, '#ffffff']].forEach(([ctx, col]) => {
      ctx.globalAlpha = alpha; ctx.strokeStyle = col; ctx.lineWidth = width; ctx.beginPath();
      pts.forEach(([x, y]) => ctx.lineTo(x, y)); ctx.stroke();
    });
    if (pattern === 'reticulate') { // raised pale net on the upper part (canvas top = under the cap)
      const step = size / 12, low = size * 0.76; // the top of the stalk is buried in the cap, so reach well down
      for (let i = -12; i < 24; i++) {
        [1, -1].forEach((dir) => line([[i * step, 0], [i * step + dir * low * 0.6, low]], '#fffdf4', size / 80, 0.95));
      }
    } else if (pattern === 'snakeskin') {
      for (let y = size * 0.05; y < size; y += size / 14) {
        const pts = [];
        for (let i = 0; i <= 16; i++) pts.push([(i / 16) * size, y + (i % 2 ? 1 : -1) * size / 60 + (i % 16 ? (rand() - 0.5) * 6 : 0)]);
        line(pts, '#6b4a30', size / 55, 0.8);
      }
    } else if (pattern === 'pitted') {
      for (let i = 0; i < 45; i++) {
        const x = rand() * size, y = rand() * size;
        g.globalAlpha = 0.5; g.fillStyle = '#7a3c10'; g.beginPath(); g.ellipse(x, y, size / 45, size / 30, 0, 0, 6.2832); g.fill();
        hg.globalAlpha = 0.8; hg.fillStyle = '#505050'; hg.beginPath(); hg.ellipse(x, y, size / 45, size / 30, 0, 0, 6.2832); hg.fill();
      }
    }
    g.globalAlpha = hg.globalAlpha = 1;
  }

  /**
   * Refined skins: one pixel pass. fn(x, y, px) gets texture coordinates in 0..1 (y up) and fills px with
   * [r, g, b, height, roughness], all 0..255. Returns ready texture slots.
   */
  function paint(size, strength, fn, draw = null) { // draw(g, hg): shapes on top of the finished pixels
    const c = canvas(size), h = canvas(size);
    const g = c.getContext('2d'), hg = h.getContext('2d');
    const img = g.createImageData(size, size), relief = hg.createImageData(size, size);
    const px = [0, 0, 0, 128, 200];
    for (let j = 0, k = 0; j < size; j++) {
      for (let i = 0; i < size; i++, k += 4) {
        fn((i + 0.5) / size, 1 - (j + 0.5) / size, px);
        img.data[k] = px[0]; img.data[k + 1] = px[1]; img.data[k + 2] = px[2]; img.data[k + 3] = 255;
        relief.data[k] = px[3]; relief.data[k + 1] = px[4]; relief.data[k + 3] = 255; // red: height, green: roughness (three.js reads green)
      }
    }
    g.putImageData(img, 0, 0);
    hg.putImageData(relief, 0, 0);
    if (draw) draw(g, hg);
    const slots = { map: texture(c, true), roughnessMap: texture(h, false), normalMap: normalMap(h, strength, {}) };
    Object.values(slots).forEach((t) => { t.wrapT = THREE.ClampToEdgeWrapping; }); // the pale top must not bleed into the foot
    return { ...slots, roughness: 1 };
  }
  /** fn(u, v) sampled on a coarse grid and read back smoothly: noise per pixel would take a second. */
  function grid(nu, nv, fn) {
    const cols = nu + 1, a = new Float32Array(cols * (nv + 1));
    for (let j = 0; j <= nv; j++) for (let i = 0; i <= nu; i++) a[j * cols + i] = fn(i / nu, j / nv);
    return (u, v) => {
      const x = u * nu, y = v * nv, i = Math.min(nu - 1, x | 0), j = Math.min(nv - 1, y | 0), fx = x - i, fy = y - j, k = j * cols + i;
      return (a[k] * (1 - fx) + a[k + 1] * fx) * (1 - fy) + (a[k + cols] * (1 - fx) + a[k + cols + 1] * fx) * fy;
    };
  }
  const bytes = (hex) => { const n = new THREE.Color(hex).getHex(THREE.SRGBColorSpace); return [n >> 16, (n >> 8) & 255, n & 255]; };
  const ramp = (a, b, x) => { const t = Math.min(1, Math.max(0, (x - a) / (b - a))); return t * t * (3 - 2 * t); };
  const mix = (px, to, t) => { for (let n = 0; n < 3; n++) px[n] += (to[n] - px[n]) * t; };
  const speck = (x, y) => (Math.imul((x * 4096 | 0) * 73856093 ^ (y * 4096 | 0) * 19349663, 0x27d4eb2d) >>> 24) / 255 - 0.5;

  /** One irregular scale: colour on g, height and roughness on hg. stretch > 1: longer across the angle a. */
  function fleck([g, hg], x, y, r, a, stretch, color, alpha, height, jag = 0.65) {
    const n = 13, k = Array.from({ length: n }, () => 1 + jag * (rand() - 0.6));
    [[g, color, alpha], [hg, `rgb(${height},205,0)`, Math.min(1, alpha + 0.1)]].forEach(([ctx, fill, al]) => {
      ctx.globalAlpha = al; ctx.fillStyle = fill; ctx.beginPath();
      k.forEach((q2, i) => {
        const b = (i / n) * 6.2832, p = Math.cos(b) * r * q2, t = Math.sin(b) * r * q2 * stretch;
        ctx.lineTo(x + p * Math.cos(a) - t * Math.sin(a), y + p * Math.sin(a) + t * Math.cos(a));
      });
      ctx.fill();
      ctx.globalAlpha = 1;
    });
  }
  // recorded scale patterns: [count, from s, to s, size, crowding towards the centre, opacity]
  const SCALES = { coarse: [900, 0.14, 0.97, 0.02, 1.45, 0.8], scales: [3200, 0.08, 1, 0.0105, 1.15, 0.6], central: [420, 0, 0.62, 0.0085, 1.3, 0.8], light: [420, 0.1, 0.95, 0.017, 0.9, 0.16] };
  function capScales(ctxs, size, pattern, hex) {
    const [count, from, to, r, crowd, alpha] = SCALES[pattern];
    const dark = new THREE.Color(hex), tone = new THREE.Color();
    for (let i = 0; i < count; i++) {
      const s = from + (to - from) * Math.pow(rand(), crowd), a = rand() * 6.2832, near = 1 - s;
      tone.copy(dark).offsetHSL(0, 0, 0.07 * (rand() - 0.4));
      fleck(ctxs, size / 2 * (1 + s * Math.cos(a)), size / 2 * (1 + s * Math.sin(a)), size / 2 * r * (0.55 + 0.9 * rand()) * (pattern === 'coarse' ? 0.8 + 0.5 * s : 1),
        a, 1 + 0.9 * rand(), css(tone), alpha * (0.65 + 0.35 * near), 168);
    }
  }

  /** Skin of a refined cap, on the disc map of buildCap: colour runs from the centre to the edge. */
  function capSkin({ colors, surface, pattern, groove: grooveHex = '#F4DC94', scale = '#6E4527', disc = 0, rough }, margin, moist) {
    const fibrous = surface === 'fibrous', dark = scale && bytes(scale);
    const [inner, middle, edge] = colors.map(bytes);
    const pale = bytes(grooveHex);
    const patches = grid(48, 48, (u, v) => noise.fbm(u * 3.6, 3.3, v * 3.6, 3));
    const dents = grid(160, 160, (u, v) => noise.fbm(u * 18, 1.7, v * 18, 2));
    // polar fields: first coordinate = angle, second = distance from the centre
    const fibres = grid(720, 8, (a, s) => noise.noise(Math.cos(a * 6.2832) * 34, s * 3, Math.sin(a * 6.2832) * 34));
    const drift = grid(180, 1, (a) => noise.noise(Math.cos(a * 6.2832) * 6, 8.1, Math.sin(a * 6.2832) * 6));
    return paint(S * 2, 0.9, (u, v, px) => {
      const x = u * 2 - 1, y = v * 2 - 1, s = Math.min(1, Math.sqrt(x * x + y * y)), turn = Math.atan2(y, x) / 6.2832 + 0.5;
      const patch = patches(u, v), dent = dents(u, v);
      const fibre = (moist ? 0.4 : 1) * fibres(turn, s) * ramp(fibrous ? 0.02 : 0.35, fibrous ? 0.4 : 0.95, s); // fine lines in the skin, only near the edge
      const grain = speck(u, v);
      const at = s + 0.16 * patch + 0.03 * fibre;
      px[0] = inner[0]; px[1] = inner[1]; px[2] = inner[2];
      mix(px, middle, ramp(0.1, 0.62, at));
      mix(px, edge, ramp(moist ? 0.68 : 0.62, moist ? 0.94 : 1.02, at));
      if (fibrous) mix(px, inner, Math.max(0, fibre) * 0.75); // dark threads grown into the skin
      if (pattern === 'zonate') mix(px, inner, 0.6 * ramp(0.1, 0.8, Math.sin(s * 40 + 2.5 * patch + 1.2 * drift(turn, 0))) * ramp(0.1, 0.3, s));
      if (disc) mix(px, dark, 0.92 * (1 - ramp(disc * 0.7, disc * 1.25, s + 0.05 * dent + 0.03 * drift(turn, 0)))); // unbroken dark centre
      px[3] = 128 + 12 * fibre + 3 * grain + (moist ? 26 : 9) * dent;
      px[4] = (rough ?? (moist ? 122 : 112)) + 50 * patch + 22 * dent;
      if (margin === 'striate') { // fine grooves on the outermost skin; the pale flesh shows through them
        const groove = Math.pow(0.5 + 0.5 * Math.cos(turn * 6.2832 * 104 + 6 * drift(turn, 0)), 2);
        const reach = ramp(0.86 + 0.06 * drift(turn, 0), 1, s);
        mix(px, pale, 0.75 * groove * reach);
        px[3] -= 90 * groove * reach;
      }
      const tone = 1 + 0.04 * fibre + 0.035 * grain + 0.1 * patch + 0.06 * dent;
      px[0] *= tone; px[1] *= tone; px[2] *= tone;
    }, SCALES[pattern] && ((...ctxs) => capScales(ctxs, S * 2, pattern, scale)));
  }

  /** Distance to the border between the two nearest cells of a jittered nx * ny grid that wraps in x and y. */
  function cellEdge(gx, gy, nx, ny, jitter) {
    let d1 = 9, d2 = 9;
    for (let j = -1; j <= 1; j++) {
      for (let i = -1; i <= 1; i++) {
        const cx = Math.floor(gx) + i, cy = Math.floor(gy) + j, id = ((cy + ny) % ny) * nx + ((cx + nx) % nx);
        const dx = gx - cx - jitter[id * 2], dy = gy - cy - jitter[id * 2 + 1], d = dx * dx + dy * dy;
        if (d < d1) { d2 = d1; d1 = d; } else if (d < d2) d2 = d;
      }
    }
    return Math.sqrt(d2) - Math.sqrt(d1);
  }

  /** Refined stalk or sac: fibres along the height, paler top, soil on the foot, optional recorded pattern. */
  function stalkSkin(hex, { height = 1, soil = 0.35, fibres = 1, shade: shadeHex, mark = '#7A5232', pale = 0.3, foot: footHex }, pattern) {
    const net = pattern === 'reticulate', snake = pattern === 'snakeskin', dark = mark && bytes(mark);
    const base = bytes(hex), dirt = bytes('#7A6248'), white = bytes('#FBF5E6');
    const foot = footHex && bytes(footHex); // a stalk recorded as darkening downwards
    const shade = shadeHex ? bytes(shadeHex) : base.map((b, i) => b * [0.8, 0.72, 0.6][i]);
    const around = (f) => (u, v) => f(Math.cos(u * 6.2832), v * height, Math.sin(u * 6.2832));
    const lines = grid(320, 64, around((c, y, n) => noise.fbm(c * 9, y * 2.6, n * 9, 3)));
    const patches = grid(48, 48, around((c, y, n) => noise.fbm(c * 1.6, y * 1.9 + 5, n * 1.6, 2)));
    const bumps = grid(160, 128, around((c, y, n) => noise.fbm(c * 5, y * 14, n * 5, 2)));
    const NX = q.low ? 42 : 62, NY = q.low ? 15 : 22, // enough texels per cell on the small phone texture
       jitter = net && Float32Array.from({ length: NX * NY * 2 }, () => 0.15 + 0.7 * rand());
    // snakeskin: the brown skin of the young stalk, torn into ragged cross bands as it grew
    const tears = snake && grid(160, 200, around((c, y, n) => 1.1 * noise.fbm(c * 2.6, y * 5, n * 2.6, 3)));
    return paint(S, 1.1, (u, v, px) => {
      const fibre = lines(u, v), patch = patches(u, v), bump = bumps(u, v), grain = speck(u, v);
      px[0] = base[0]; px[1] = base[1]; px[2] = base[2];
      mix(px, shade, Math.min(0.8, Math.max(0, 0.22 + 0.55 * fibre * fibres + 0.5 * patch)));
      mix(px, white, pale * ramp(0.7, 1, v));
      if (foot) mix(px, foot, 0.95 * ramp(0.95, 0.3, v + 0.12 * fibre));
      px[3] = 128 + 60 * fibre * fibres + 16 * grain + 80 * bump * (1.2 - fibres);
      px[4] = 205 + 30 * patch;
      if (net) { // pale raised mesh with tall cells, strongest under the cap
        const wall = 1 - ramp(0.02, 0.26, cellEdge(u * NX, v * NY + 0.5 * patch, NX, NY, jitter));
        const reach = ramp(0.22, 0.75, v + 0.12 * patch);
        mix(px, shade, 0.2 * (1 - wall) * reach);
        mix(px, white, 0.7 * wall * reach);
        px[3] += 80 * wall * reach;
      }
      if (snake) {
        const band = ramp(-0.15, 0.3, Math.sin(6.2832 * (v * height * 12 + tears(u, v))) + 1.3 * bump);
        mix(px, dark, 0.62 * band);
        px[3] += 45 * band;
      }
      mix(px, dirt, soil * ramp(0.24, 0, v - 0.14 * fibre - 0.1 * patch));
      const tone = 1 + 0.05 * grain;
      px[0] *= tone; px[1] *= tone; px[2] *= tone;
    }, pattern === 'pitted' && ((...ctxs) => {
      for (let i = 0; i < 60; i++) fleck(ctxs, S * (0.04 + 0.92 * rand()), S * (0.12 + 0.8 * rand()), S * (0.014 + 0.016 * rand()), 0, 1.35, mark, 0.75, 60, 0.2);
    }));
  }

  /** Tileable Voronoi pores: dark openings, pale walls. Fixed hash, so it takes nothing from the seeded stream. */
  function poreMaps(hex, size = 256, cells = 32) {
    const c = canvas(size), h = canvas(size);
    const g = c.getContext('2d'), hg = h.getContext('2d');
    const img = g.createImageData(size, size), bump = hg.createImageData(size, size);
    const rgb = new THREE.Color(hex).getHex(THREE.SRGBColorSpace);
    const base = [(rgb >> 16) & 255, (rgb >> 8) & 255, rgb & 255];
    const hash = (n) => { const v = Math.sin(n * 127.1) * 43758.5453; return v - Math.floor(v); };
    const pts = Array.from({ length: cells * cells }, (_, i) => [0.15 + 0.7 * hash(i + 1), 0.15 + 0.7 * hash(i + 7919)]);
    for (let y = 0; y < size; y++) {
      for (let x = 0; x < size; x++) {
        const gx = (x / size) * cells, gy = (y / size) * cells;
        let d1 = 9, d2 = 9;
        for (let j = -1; j <= 1; j++) {
          for (let i = -1; i <= 1; i++) {
            const cx = Math.floor(gx) + i, cy = Math.floor(gy) + j;
            const p = pts[((cy + cells) % cells) * cells + ((cx + cells) % cells)];
            const dx = gx - cx - p[0], dy = gy - cy - p[1], d = dx * dx + dy * dy; // squared: Math.hypot is slow here
            if (d < d1) { d2 = d1; d1 = d; } else if (d < d2) d2 = d;
          }
        }
        const wall = 1 - Math.min(1, (Math.sqrt(d2) - Math.sqrt(d1)) / 0.4); // 1 on the border between two pores
        const k = (y * size + x) * 4;
        for (let n = 0; n < 3; n++) img.data[k + n] = base[n] * (0.74 + 0.26 * wall);
        bump.data.fill(60 + 180 * wall, k, k + 3);
        img.data[k + 3] = bump.data[k + 3] = 255;
      }
    }
    g.putImageData(img, 0, 0);
    hg.putImageData(bump, 0, 0);
    const maps = { map: texture(c, true), bump: texture(h, false) };
    for (const t of Object.values(maps)) t.repeat.set(2, 2); // small tile, repeated: a quarter of the pixel work
    return maps;
  }

  /** Cut face of the inner tissue: thin winding veins, the zero line of warped 3D noise. span: width it covers. */
  function marbleMaps(hex, span, size = 256) {
    const c = canvas(size);
    const g = c.getContext('2d');
    const img = g.createImageData(size, size);
    const rgb = new THREE.Color(hex).getHex(THREE.SRGBColorSpace);
    const base = [(rgb >> 16) & 255, (rgb >> 8) & 255, rgb & 255];
    const vein = [122, 86, 62];
    for (let py = 0; py < size; py++) {
      const y = (0.5 - (py + 0.5) / size) * span * 7;
      for (let px = 0; px < size; px++) {
        const x = ((px + 0.5) / size - 0.5) * span * 7;
        const warp = noise.fbm(x * 0.8 + 9, y * 0.8, 1.7, 1) * 1.6;
        const f = Math.abs(noise.fbm(x + warp, y - warp, 4.2, 1));
        const t = Math.max(0, 1 - f / 0.05) * 0.7;
        const k = (py * size + px) * 4;
        for (let n = 0; n < 3; n++) img.data[k + n] = base[n] + (vein[n] - base[n]) * t;
        img.data[k + 3] = 255;
      }
    }
    g.putImageData(img, 0, 0);
    return texture(c, true);
  }

  const ROUGH = { moist: 0.7, smooth: 1, scaly: 1, fibrous: 1, pruinose: 1 };

  return {
    /** [outer textured, inner flesh] for the two material groups of the cap. */
    cap(hex, surface, { pattern = 'none', veil = null, toast = false, build = null, margin } = {}) {
      if (build) {
        const moist = surface === 'moist';
        const slots = { ...capSkin(build, margin, moist), side: THREE.DoubleSide, vertexColors: true };
        const skin = track(moist ? new THREE.MeshPhysicalMaterial({ ...slots, clearcoat: 0.12, clearcoatRoughness: 0.4 }) : new THREE.MeshStandardMaterial(slots));
        const under = soften(track(new THREE.MeshStandardMaterial({ color: build.flesh, roughness: 0.8, side: THREE.DoubleSide, vertexColors: true })));
        return [soften(skin), under];
      }
      const decorated = veil || pattern !== 'none';
      // coarse scales sit on a pale ground, otherwise they vanish into their own colour
      const ground = pattern === 'coarse' ? css(new THREE.Color(hex).lerp(new THREE.Color('#e6d6b8'), 0.65)) : hex;
      // near-white skins are toned down a step so they do not dissolve into the pale stage
      const shade = new THREE.Color(ground);
      if (shade.getHSL({}).l > 0.85) shade.offsetHSL(0, 0.04, -0.09);
      const maps = surfaceMaps(css(shade), decorated && surface === 'scaly' ? 'smooth' : surface);
      mottle(maps, true, shade.getHSL({}).l > 0.75 ? 0.15 : 1); // on a white cap the patches would read as stains
      capDetail(maps, hex, pattern, veil, toast);
      const { map, bump } = maps;
      const silky = surface === 'fibrous'; // satin sheen on radially fibrous skins
      const normal = normalMap(bump.image, veil ? 3 : decorated || surface === 'scaly' ? 1.8 : 0.9, { flatBottom: true });
      const skin = { map, normalMap: normal, roughnessMap: silky ? null : bump, roughness: silky ? 0.52 : ROUGH[surface] ?? 1, metalness: silky ? 0.08 : 0, side: THREE.DoubleSide, vertexColors: true };
      // wet skins (from the stored text only) get a thin glossy coat over the bumpy surface
      const outer = track(surface === 'moist' ? new THREE.MeshPhysicalMaterial({ ...skin, clearcoat: 0.35, clearcoatRoughness: 0.28 }) : new THREE.MeshStandardMaterial(skin));
      const flesh = soften(track(new THREE.MeshStandardMaterial({ color: new THREE.Color(hex).lerp(new THREE.Color('#f3ead8'), 0.7), roughness: 0.85, side: THREE.DoubleSide, vertexColors: true })));
      return [outer, flesh];
    },
    stipe(hex, pattern = 'none', build = null) {
      if (build) return soften(track(new THREE.MeshStandardMaterial({ ...stalkSkin(build.color, build, pattern), side: THREE.DoubleSide, vertexColors: true })));
      // a pale net needs a darker ground to be readable; patterned stalks must not repeat along the height
      const ground = pattern === 'reticulate' ? css(new THREE.Color(hex).lerp(new THREE.Color('#a87a48'), 0.55)) : hex;
      const maps = surfaceMaps(ground, 'fibrous', Math.min(S, 256), pattern === 'none' ? 2 : 1);
      mottle(maps, false);
      stipeDetail(maps, pattern);
      const { map, bump } = maps;
      const repeatV = pattern === 'none' ? 2 : 1;
      const normal = normalMap(bump.image, 1.2, { grain: 14, wrapV: repeatV > 1 }, 1, repeatV);
      return track(new THREE.MeshStandardMaterial({ map, normalMap: normal, roughnessMap: bump, roughness: 1, side: THREE.DoubleSide, vertexColors: true }));
    },
    stipeInner() {
      return track(new THREE.MeshStandardMaterial({ color: 0x4a3a2c, roughness: 1, side: THREE.DoubleSide }));
    },
    /** Vertex-coloured thin geometry (gills, ridges, morel). */
    vertexColored(rough = 0.75, flat = false) {
      return soften(track(new THREE.MeshStandardMaterial({ vertexColors: true, roughness: rough, side: THREE.DoubleSide, flatShading: flat })));
    },
    pores(hex, bright = false) {
      const { map, bump } = poreMaps(hex);
      const normal = normalMap(bump.image, 1.4, { wrapV: true }, 2, 2);
      const m = track(new THREE.MeshStandardMaterial({ map, normalMap: normal, roughness: 0.85, side: THREE.DoubleSide, vertexColors: true }));
      if (bright) m.color.setScalar(1.3); // the stage is dim from below: recorded white pores must not read as grey
      return bright ? soften(m) : m;
    },
    veil(hex) {
      return soften(track(new THREE.MeshStandardMaterial({ color: hex, roughness: 0.62, side: THREE.DoubleSide, vertexColors: true })));
    },
    volva(hex, build = null) {
      if (build) return soften(track(new THREE.MeshStandardMaterial({ ...stalkSkin(hex, { soil: 0.6, fibres: 0.5, ...build }), side: THREE.DoubleSide, vertexColors: true })));
      const maps = surfaceMaps(hex, 'pruinose', Math.min(S, 256));
      mottle(maps, false);
      const { map, bump } = maps;
      const normal = normalMap(bump.image, 0.8, { grain: 14 });
      return track(new THREE.MeshStandardMaterial({ map, normalMap: normal, roughnessMap: bump, roughness: 1, side: THREE.DoubleSide, vertexColors: true }));
    },
    peridium(hex, surface, build = null) {
      if (build) { // sampled on the globe itself: no pinched poles
        const [low, high] = build.colors.map(bytes), soil = bytes('#8A6B4A');
        const globe = (f) => (u, v) => { const a = u * 6.2832, b = v * Math.PI, r = Math.sin(b); return f(Math.cos(a) * r, Math.cos(b), Math.sin(a) * r); };
        const patches = grid(96, 48, globe((x, y, z) => noise.fbm(x * 2.2, y * 2.2, z * 2.2, 3)));
        const grit = grid(320, 200, globe((x, y, z) => noise.fbm(x * 15, y * 15, z * 15, 3)));
        const cracks = grid(320, 200, globe((x, y, z) => Math.abs(noise.fbm(x * 3.4 + 7, y * 3.4, z * 3.4, 2))));
        return soften(track(new THREE.MeshStandardMaterial({ ...paint(S, 1.6, (u, v, px) => {
          const p = patches(u, v), g = grit(u, v), crack = 1 - ramp(0, 0.035, cracks(u, v));
          for (let n = 0; n < 3; n++) px[n] = low[n];
          mix(px, high, ramp(-0.5, 0.5, p + 0.5 * g));
          mix(px, soil, 0.5 * ramp(0.1, 0.5, g - 0.6 * p) + 0.45 * crack);
          px[3] = 128 + 70 * g - 60 * crack;
          px[4] = 225;
        }), side: THREE.DoubleSide })));
      }
      const maps = surfaceMaps(hex, surface);
      mottle(maps, false);
      const { map, bump } = maps;
      const normal = normalMap(bump.image, 1.2, { grain: 14 });
      return track(new THREE.MeshStandardMaterial({ map, normalMap: normal, roughnessMap: bump, roughness: 1, side: THREE.DoubleSide }));
    },
    gleba(hex, span, build = null) {
      if (build) { // fleshy pockets between thin pale veins
        const [flesh, pocket, vein] = build.gleba.map(bytes), n = 13;
        const jitter = Float32Array.from({ length: n * n * 2 }, () => 0.15 + 0.7 * rand());
        const warp = grid(96, 96, (u, v) => noise.fbm(u * 7, v * 7, 4.2, 3)), warp2 = grid(96, 96, (u, v) => noise.fbm(u * 7 + 30, v * 7, 4.2, 3));
        return track(new THREE.MeshStandardMaterial({ ...paint(S, 0.8, (u, v, px) => {
          const a = warp(u, v), b = warp2(u, v), e = cellEdge(1 + (u * 0.84 + 0.1 * a) * n, 1 + (v * 0.84 + 0.1 * b) * n, n, n, jitter);
          for (let k = 0; k < 3; k++) px[k] = flesh[k];
          mix(px, pocket, ramp(0.12, 0.5, e + 0.7 * a) * 0.6);
          mix(px, vein, 0.85 * (1 - ramp(0.01, 0.12, e)));
          px[3] = 128 + 20 * b;
          px[4] = 190;
        }), side: THREE.DoubleSide }));
      }
      return track(new THREE.MeshStandardMaterial({ map: marbleMaps(hex, span), roughness: 0.8, side: THREE.DoubleSide }));
    },
    dispose() {
      textures.forEach((t) => t.dispose());
      materials.forEach((m) => m.dispose());
    },
  };
}
