/** "YYYY-MM-DD", tanpa jam. Kosong → "". */
export function toDateKey(value?: string | null): string {
  return value ? String(value).slice(0, 10) : "";
}

/** Hari ini sebagai "YYYY-MM-DD". */
export function todayDateKey(): string {
  const d = new Date();
  const pad = (n: number) => String(n).padStart(2, "0");
  return `${d.getFullYear()}-${pad(d.getMonth() + 1)}-${pad(d.getDate())}`;
}

/** "dd/mm/YYYY – dd/mm/YYYY". Sisi kosong → "-". */
export function formatDateRangeShort(from?: string | null, to?: string | null): string {
  const fmt = (v?: string | null) => {
    const k = toDateKey(v);
    return k ? `${k.slice(8, 10)}/${k.slice(5, 7)}/${k.slice(0, 4)}` : "-";
  };
  return `${fmt(from)} – ${fmt(to)}`;
}

/** Contoh: "22 Juni 2026". Kosong → "-". */
export function formatDate(value?: string | null): string {
  return value
    ? new Date(value).toLocaleDateString("id-ID", {
        day: "2-digit",
        month: "long",
        year: "numeric",
      })
    : "-";
}

export function formatDateShort(value?: string | null): string {
  return value
    ? new Date(value).toLocaleDateString("id-ID", {
        day: "numeric",
        month: "short",
        year: "numeric",
      })
    : "-";
}

/** Contoh: "22 Jun 2026, 14.30". Kosong → undefined (bukan "-"), supaya elemen bisa disembunyikan. */
export function formatDateTime(value?: string | null): string | undefined {
  if (!value) return undefined;
  return new Date(value).toLocaleString("id-ID", {
    day: "2-digit",
    month: "short",
    year: "numeric",
    hour: "2-digit",
    minute: "2-digit",
  });
}

export interface FormatCurrencyOptions {
  /** "long" → "Rp 1,500,000" (default). "short" → "Rp 1.5 juta". */
  format?: "long" | "short";
  /** long: jumlah desimal tetap. short: maksimum desimal. Default long 0–2, short 0–1. */
  decimals?: number;
  /** Teks untuk nilai kosong/tidak valid. Default "-". */
  empty?: string;
  /** short: nilai di bawah batas ini tetap tampil long. Default 1.000.000. */
  shortFrom?: number;
  /** Tampilkan "+" untuk nilai positif (mis. selisih). Default false. */
  showPlus?: boolean;
}

const CURRENCY_SHORT_UNITS = [
  { divisor: 1_000_000, label: "juta" },
  { divisor: 1_000_000_000, label: "miliar" },
  { divisor: 1_000_000_000_000, label: "triliun" },
] as const;

const currencyNumber = (n: number, min: number, max: number) =>
  n.toLocaleString("en-GB", { minimumFractionDigits: min, maximumFractionDigits: max });

/**
 * Format UK (pemisah ribuan "," dan desimal "."), awalan "Rp" tanpa titik.
 * Contoh: "Rp 1,500,000" · "Rp 1,500.50" · "-Rp 2,000" · short: "Rp 12.5 juta", "Rp 1.2 miliar".
 */
export function formatCurrency(value?: number | string | null, options: FormatCurrencyOptions = {}): string {
  const { format = "long", decimals, empty = "-", shortFrom = 1_000_000, showPlus = false } = options;
  if (value === null || value === undefined || value === "") return empty;
  const n = typeof value === "string" ? parseFloat(value) : value;
  if (!Number.isFinite(n)) return empty;

  const sign = n < 0 ? "-" : showPlus && n > 0 ? "+" : "";
  const abs = Math.abs(n);

  if (format === "short" && abs >= shortFrom && abs >= CURRENCY_SHORT_UNITS[0].divisor) {
    const maxDecimals = decimals ?? 1;
    const factor = 10 ** maxDecimals;
    const last = CURRENCY_SHORT_UNITS.length - 1;
    let idx = 0;
    while (idx < last && Math.round((abs / CURRENCY_SHORT_UNITS[idx].divisor) * factor) / factor >= 1000) idx++;
    const unit = CURRENCY_SHORT_UNITS[idx];
    return `${sign}Rp ${currencyNumber(abs / unit.divisor, 0, maxDecimals)} ${unit.label}`;
  }

  const min = decimals ?? 0;
  const max = decimals ?? 2;
  return `${sign}Rp ${currencyNumber(abs, min, max)}`;
}

export function formatNumber(v: number | string = 0) {
  const n = typeof v === "string" ? parseFloat(v) : (v ?? 0);
  return !isNaN(n) ? n.toLocaleString("id-ID") : "-";
}

export const DEFAULT_PPN_RATE = 0.11;

export const VOLUME_UNIT = "m³";

/** Contoh: 1500.5 → "1.500,5 m³" (dibulatkan 2 desimal). */
export function formatVolume(volume: number): string {
  const rounded = Math.round((volume + Number.EPSILON) * 100) / 100;
  return `${formatNumber(rounded)} ${VOLUME_UNIT}`;
}

/** Contoh: 12.345 → 1235 (sen, dibulatkan). */
export function toCents(value: number): number {
  return Math.round((value + Number.EPSILON) * 100);
}

/** 0.11 → "11%", 0.115 → "11,5%". Kosong → "-". */
export function formatPercentRate(rate?: number | string | null): string {
  const n = Number(rate);
  if (rate === null || rate === undefined || rate === "" || isNaN(n)) return "-";
  return `${(Math.round(n * 10000) / 100).toLocaleString("id-ID")}%`;
}
