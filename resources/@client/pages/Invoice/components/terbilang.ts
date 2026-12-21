const UNITS = [
  "",
  "satu",
  "dua",
  "tiga",
  "empat",
  "lima",
  "enam",
  "tujuh",
  "delapan",
  "sembilan",
  "sepuluh",
  "sebelas",
] as const;

const SCALES: ReadonlyArray<readonly [number, string]> = [
  [1_000_000_000_000, "triliun"],
  [1_000_000_000, "miliar"],
  [1_000_000, "juta"],
  [1_000, "ribu"],
];

function chunk(value: number): string {
  if (value < 12) return UNITS[value];
  if (value < 20) return `${UNITS[value - 10]} belas`;
  if (value < 100) return `${UNITS[Math.floor(value / 10)]} puluh ${UNITS[value % 10]}`;
  if (value < 200) return `seratus ${chunk(value - 100)}`;
  if (value < 1000) return `${UNITS[Math.floor(value / 100)]} ratus ${chunk(value % 100)}`;

  for (const [divisor, label] of SCALES) {
    if (value >= divisor) {
      const quotient = Math.floor(value / divisor);
      const head = divisor === 1_000 && value < 2_000 ? "seribu" : `${chunk(quotient)} ${label}`;

      return `${head} ${chunk(value % divisor)}`;
    }
  }

  return "";
}

function spell(value: number): string {
  if (value <= 0) return "nol";

  return chunk(value).trim().replace(/\s+/g, " ");
}

export function terbilangRupiah(amount: number): string {
  if (!Number.isFinite(amount) || amount < 0) return "-";

  const [wholePart, fractionPart] = amount.toFixed(2).split(".");
  const words = `${spell(Number(wholePart))} rupiah`;
  const cents = Number(fractionPart);

  return cents > 0 ? `${words} ${spell(cents)} sen` : words;
}
