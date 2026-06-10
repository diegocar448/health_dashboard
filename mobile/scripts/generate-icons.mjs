/**
 * Gerador dos assets de ícone/splash do app — em Node puro, sem dependências.
 *
 * Por que existir: o app precisa de PNGs (ícone iOS/Android, adaptive icon,
 * splash e favicon) com um coração que combine com a identidade visual (teal).
 * Em vez de versionar binários "mágicos" sem origem, desenhamos o coração a
 * partir da equação implícita clássica do coração e rasterizamos com
 * anti-aliasing por supersampling. Só usamos `zlib` (nativo) para comprimir o
 * PNG — nada de ImageMagick/sharp/rede.
 *
 * Regenerar:  node scripts/generate-icons.mjs
 */
import { deflateSync } from 'node:zlib';
import { writeFileSync, mkdirSync } from 'node:fs';
import { fileURLToPath } from 'node:url';
import { dirname, join } from 'node:path';

const HERE = dirname(fileURLToPath(import.meta.url));
const ASSETS = join(HERE, '..', 'assets');

// ── Equação do coração ───────────────────────────────────────────────────────
// (x² + y² − 1)³ − x²·y³ ≤ 0, com y para cima → lóbulos no topo, ponta embaixo.
// Bounding box aproximada: x ∈ [−1.13, 1.13], y ∈ [−1.0, 1.285] (centro y≈0.14).
function insideHeart(hx, hy) {
  const a = hx * hx + hy * hy - 1;
  return a * a * a - hx * hx * hy * hy * hy <= 0;
}

const HEART_H = 2.285; // altura da bbox do coração em unidades
const HEART_YC = 0.1425; // centro vertical da bbox (para centralizar no canvas)
const SS = 4; // supersampling 4×4 para bordas suaves

/** Converte "#RRGGBB" em [r, g, b]. */
function hexToRgb(hex) {
  const n = parseInt(hex.slice(1), 16);
  return [(n >> 16) & 255, (n >> 8) & 255, n & 255];
}

/**
 * Renderiza um coração centralizado.
 * @param {number} size        Lado do PNG (quadrado), em px.
 * @param {number} occupancy   Fração da altura ocupada pelo coração (0–1).
 * @param {string} heartColor  Cor do coração ("#RRGGBB").
 * @param {string|null} bgColor Cor de fundo opaca, ou null p/ fundo transparente.
 */
function renderHeart(size, occupancy, heartColor, bgColor) {
  const [hr, hg, hb] = hexToRgb(heartColor);
  const bg = bgColor ? hexToRgb(bgColor) : null;
  const ppu = (occupancy * size) / HEART_H; // pixels por unidade
  const cx = size / 2;
  const cy = size / 2;
  const rgba = Buffer.alloc(size * size * 4);

  for (let py = 0; py < size; py++) {
    for (let px = 0; px < size; px++) {
      // Cobertura do pixel via amostragem SS×SS.
      let hits = 0;
      for (let sy = 0; sy < SS; sy++) {
        for (let sx = 0; sx < SS; sx++) {
          const fx = px + (sx + 0.5) / SS;
          const fy = py + (sy + 0.5) / SS;
          const hx = (fx - cx) / ppu;
          const hy = -(fy - cy) / ppu + HEART_YC; // flip Y + centraliza bbox
          if (insideHeart(hx, hy)) hits++;
        }
      }
      const cov = hits / (SS * SS);
      const i = (py * size + px) * 4;

      if (bg) {
        // Fundo opaco: mistura coração sobre o fundo conforme a cobertura.
        rgba[i] = Math.round(bg[0] * (1 - cov) + hr * cov);
        rgba[i + 1] = Math.round(bg[1] * (1 - cov) + hg * cov);
        rgba[i + 2] = Math.round(bg[2] * (1 - cov) + hb * cov);
        rgba[i + 3] = 255;
      } else {
        // Fundo transparente: alfa = cobertura.
        rgba[i] = hr;
        rgba[i + 1] = hg;
        rgba[i + 2] = hb;
        rgba[i + 3] = Math.round(cov * 255);
      }
    }
  }
  return encodePNG(size, size, rgba);
}

// ── Codificador PNG mínimo (RGBA, filtro 0) ─────────────────────────────────
const CRC_TABLE = (() => {
  const t = new Uint32Array(256);
  for (let n = 0; n < 256; n++) {
    let c = n;
    for (let k = 0; k < 8; k++) c = c & 1 ? 0xedb88320 ^ (c >>> 1) : c >>> 1;
    t[n] = c >>> 0;
  }
  return t;
})();

function crc32(buf) {
  let c = 0xffffffff;
  for (let i = 0; i < buf.length; i++) c = CRC_TABLE[(c ^ buf[i]) & 0xff] ^ (c >>> 8);
  return (c ^ 0xffffffff) >>> 0;
}

function chunk(type, data) {
  const typeBuf = Buffer.from(type, 'ascii');
  const len = Buffer.alloc(4);
  len.writeUInt32BE(data.length, 0);
  const crc = Buffer.alloc(4);
  crc.writeUInt32BE(crc32(Buffer.concat([typeBuf, data])), 0);
  return Buffer.concat([len, typeBuf, data, crc]);
}

function encodePNG(width, height, rgba) {
  const sig = Buffer.from([137, 80, 78, 71, 13, 10, 26, 10]);

  const ihdr = Buffer.alloc(13);
  ihdr.writeUInt32BE(width, 0);
  ihdr.writeUInt32BE(height, 4);
  ihdr[8] = 8; // bit depth
  ihdr[9] = 6; // color type RGBA
  // 10–12: compression/filter/interlace = 0

  // Scanlines com byte de filtro 0 no início de cada linha.
  const stride = width * 4;
  const raw = Buffer.alloc(height * (stride + 1));
  for (let y = 0; y < height; y++) {
    raw[y * (stride + 1)] = 0;
    rgba.copy(raw, y * (stride + 1) + 1, y * stride, y * stride + stride);
  }
  const idat = deflateSync(raw, { level: 9 });

  return Buffer.concat([
    sig,
    chunk('IHDR', ihdr),
    chunk('IDAT', idat),
    chunk('IEND', Buffer.alloc(0)),
  ]);
}

// ── Geração dos assets ───────────────────────────────────────────────────────
const TEAL = '#0F766E'; // primary (light)
const WHITE = '#FFFFFF';

mkdirSync(ASSETS, { recursive: true });

const outputs = [
  // Ícone iOS/geral: coração branco sobre fundo teal cheio (ícones iOS não têm alfa).
  ['icon.png', renderHeart(1024, 0.62, WHITE, TEAL)],
  // Adaptive icon (Android): só o primeiro plano transparente; o fundo teal
  // vem do app.json. Ocupação menor respeita a "safe zone" (~66%).
  ['adaptive-icon.png', renderHeart(1024, 0.55, WHITE, null)],
  // Splash: coração branco transparente, exibido sobre o backgroundColor teal.
  ['splash-icon.png', renderHeart(1024, 0.5, WHITE, null)],
  // Favicon (web): coração branco sobre teal.
  ['favicon.png', renderHeart(48, 0.7, WHITE, TEAL)],
];

for (const [name, buf] of outputs) {
  writeFileSync(join(ASSETS, name), buf);
  console.log(`✓ ${name} (${buf.length} bytes)`);
}
console.log('Pronto. Assets em mobile/assets/.');
