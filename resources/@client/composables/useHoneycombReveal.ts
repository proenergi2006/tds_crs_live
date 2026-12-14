import { onBeforeUnmount } from "vue";

export interface HoneycombFill {
  colors: string[];
}

export interface HoneycombStartOptions {
  host: HTMLElement;
  origin: { x: number; y: number };
  fill: HoneycombFill;
  glint: string;
  onFirstFrame?: () => void;
}

interface Cell {
  x: number;
  y: number;
  q: number;
  r: number;
  d: number;
  jitter: number;
  t0: number;
}

const TARGET_CELLS = 1000;
const MIN_RADIUS = 16;
const MAX_DPR = 2;
const START_DELAY_MS = 120;
const SWEEP_MS = 620;
const CELL_FADE_MS = 420;
const JITTER_MS = 40;
const HEX_AREA_FACTOR = 2.598;

const HEX_CORNERS = Array.from({ length: 6 }, (_, index) => [
  Math.cos((index * Math.PI) / 3),
  Math.sin((index * Math.PI) / 3),
]);

const easeInOut = (x: number) => (x < 0.5 ? 4 * x * x * x : 1 - Math.pow(-2 * x + 2, 3) / 2);

const tracePath = (ctx: CanvasRenderingContext2D, x: number, y: number, radius: number) => {
  ctx.moveTo(x + radius * HEX_CORNERS[0][0], y + radius * HEX_CORNERS[0][1]);

  for (let index = 1; index < 6; index++) {
    ctx.lineTo(x + radius * HEX_CORNERS[index][0], y + radius * HEX_CORNERS[index][1]);
  }

  ctx.closePath();
};

// Warna isian diambil dari panel overlay yang sedang tampil, supaya frame pertama identik
// dengan latar yang dilepas (gradien terang/gelap ikut token, tanpa hex di sini).
export const readPanelFill = (panel: HTMLElement): HoneycombFill => {
  const style = getComputedStyle(panel);
  const gradientColors = style.backgroundImage.match(/(?:rgba?|color|hsla?)\([^)]*\)/g);

  if (gradientColors && gradientColors.length >= 2) {
    return { colors: [gradientColors[0], gradientColors[gradientColors.length - 1]] };
  }

  return { colors: [style.backgroundColor] };
};

export const useHoneycombReveal = () => {
  let frame = 0;
  let canvas: HTMLCanvasElement | null = null;
  let settle: (() => void) | null = null;

  const cancel = () => {
    cancelAnimationFrame(frame);
    frame = 0;
    canvas?.remove();
    canvas = null;

    const resolve = settle;
    settle = null;
    resolve?.();
  };

  const start = ({ host, origin, fill, glint, onFirstFrame }: HoneycombStartOptions) => {
    cancel();

    const width = window.innerWidth;
    const height = window.innerHeight;
    const dpr = Math.min(window.devicePixelRatio || 1, MAX_DPR);
    const radius = Math.max(MIN_RADIUS, Math.sqrt((width * height) / (HEX_AREA_FACTOR * TARGET_CELLS)));
    const colWidth = 1.5 * radius;
    const rowHeight = Math.sqrt(3) * radius;

    const element = document.createElement("canvas");
    element.setAttribute("aria-hidden", "true");
    element.style.cssText = "position:absolute;inset:0;width:100%;height:100%;display:block";
    element.width = Math.round(width * dpr);
    element.height = Math.round(height * dpr);

    const ctx = element.getContext("2d");
    if (!ctx) return Promise.resolve();
    ctx.setTransform(dpr, 0, 0, dpr, 0, 0);

    const gradient = ctx.createLinearGradient(0, 0, 0, height);
    const lastIndex = Math.max(1, fill.colors.length - 1);
    fill.colors.forEach((color, index) => gradient.addColorStop(index / lastIndex, color));
    const paint: CanvasGradient | string = fill.colors.length > 1 ? gradient : fill.colors[0];

    const cells: Cell[] = [];
    let origin0: Cell | null = null;
    let nearest = Infinity;

    for (let col = -1; col <= Math.ceil(width / colWidth) + 1; col++) {
      for (let row = -1; row <= Math.ceil(height / rowHeight) + 1; row++) {
        const x = col * colWidth;
        const y = row * rowHeight + (col & 1 ? rowHeight / 2 : 0);
        const cell: Cell = {
          x,
          y,
          q: col,
          r: row - (col - (col & 1)) / 2,
          d: 0,
          jitter: Math.random() * JITTER_MS,
          t0: 0,
        };
        cells.push(cell);

        const distance = (x - origin.x) ** 2 + (y - origin.y) ** 2;
        if (distance < nearest) {
          nearest = distance;
          origin0 = cell;
        }
      }
    }

    if (!origin0) return Promise.resolve();

    let maxRing = 0;
    for (const cell of cells) {
      const dq = cell.q - origin0.q;
      const dr = cell.r - origin0.r;
      cell.d = (Math.abs(dq) + Math.abs(dr) + Math.abs(dq + dr)) / 2;
      if (cell.d > maxRing) maxRing = cell.d;
    }

    const step = SWEEP_MS / Math.max(1, maxRing);
    let lastStart = 0;
    for (const cell of cells) {
      cell.t0 = START_DELAY_MS + cell.d * step + cell.jitter;
      if (cell.t0 > lastStart) lastStart = cell.t0;
    }
    const endAt = lastStart + CELL_FADE_MS;

    const draw = (time: number) => {
      ctx.clearRect(0, 0, width, height);
      ctx.globalAlpha = 1;
      ctx.fillStyle = paint;
      ctx.beginPath();

      const active: Array<[Cell, number]> = [];
      for (const cell of cells) {
        const progress = time < 0 ? 0 : (time - cell.t0) / CELL_FADE_MS;

        if (progress <= 0) tracePath(ctx, cell.x, cell.y, radius + 1);
        else if (progress < 1) active.push([cell, progress]);
      }
      ctx.fill();

      ctx.lineWidth = 1;
      ctx.strokeStyle = glint;
      for (const [cell, progress] of active) {
        const eased = easeInOut(progress);
        let opacity: number;
        let scale: number;
        let strokeOpacity: number;

        if (eased < 0.3) {
          const u = eased / 0.3;
          opacity = 1 - 0.04 * u;
          scale = 1 - 0.1 * u;
          strokeOpacity = 0.6 * u;
        } else {
          const u = (eased - 0.3) / 0.7;
          opacity = 0.96 * (1 - u);
          scale = 0.9 - 0.45 * u;
          strokeOpacity = 0.6 * (1 - u);
        }

        ctx.beginPath();
        tracePath(ctx, cell.x, cell.y, (radius + 1) * scale);
        ctx.globalAlpha = opacity;
        ctx.fill();

        if (strokeOpacity > 0.01) {
          ctx.globalAlpha = opacity * strokeOpacity;
          ctx.stroke();
        }
      }
      ctx.globalAlpha = 1;
    };

    // Serah terima: frame pertama penuh dan identik dengan latar overlay, lalu latar dilepas
    // dalam tugas yang sama sehingga tidak ada frame di antaranya.
    draw(-1);
    host.appendChild(element);
    canvas = element;
    onFirstFrame?.();

    return new Promise<void>((resolve) => {
      settle = resolve;
      const startedAt = performance.now();

      const tick = (now: number) => {
        const elapsed = now - startedAt;
        draw(elapsed);

        if (elapsed < endAt) {
          frame = requestAnimationFrame(tick);
          return;
        }

        cancel();
      };

      frame = requestAnimationFrame(tick);
    });
  };

  onBeforeUnmount(cancel);

  return { start, cancel };
};
