import type { DataCardField } from "@/components/SystemDesign/Data/DataCard.vue";
import { formatCurrency, formatDateShort, formatVolume, toDateKey, todayDateKey } from "@/utils/format";
import type { QuotationIndexRow } from "@/types";
import { QUOTATION_PERIOD_EXPIRED_LABEL, priceTierLabel } from "./status";

const PRODUCT_SUMMARY_VISIBLE_COUNT = 2;
const MS_PER_DAY = 86_400_000;
const SHORT_MONTHS = ["Jan", "Feb", "Mar", "Apr", "Mei", "Jun", "Jul", "Ags", "Sep", "Okt", "Nov", "Des"] as const;

function productNames(row: QuotationIndexRow): string[] {
  const names = row.items.map((item) => item.product?.nama_produk).filter((name): name is string => !!name);

  return [...new Set(names)];
}

export function productSummary(row: QuotationIndexRow): string {
  const names = productNames(row);
  if (names.length === 0) return "-";

  const shown = names.slice(0, PRODUCT_SUMMARY_VISIBLE_COUNT).join(", ");
  const hiddenCount = names.length - PRODUCT_SUMMARY_VISIBLE_COUNT;

  return hiddenCount > 0 ? `${shown} +${hiddenCount}` : shown;
}

export function productTitle(row: QuotationIndexRow): string {
  return productNames(row).join(", ");
}

export function volumeText(row: QuotationIndexRow): string {
  return formatVolume(Number(row.total_volume ?? 0));
}

function dayNumber(dateKey: string): number {
  return (
    Date.UTC(Number(dateKey.slice(0, 4)), Number(dateKey.slice(5, 7)) - 1, Number(dateKey.slice(8, 10))) / MS_PER_DAY
  );
}

export function remainingText(row: QuotationIndexRow): string {
  const endKey = toDateKey(row.sampai_dengan);
  if (!endKey) return "";

  const days = dayNumber(endKey) - dayNumber(todayDateKey());
  if (row.period_status === "expired") return `lewat ${Math.abs(days)} hari`;

  return days === 0 ? "berakhir hari ini" : `sisa ${days} hari`;
}

export function formatQuotationPeriod(sampaiDengan: string | null | undefined): string {
  const dateKey = toDateKey(sampaiDengan);
  if (!dateKey) return "-";

  const match = /^(\d{4})-(\d{2})/.exec(dateKey);
  if (!match) return "-";

  const year = match[1];
  const monthIndex = Number(match[2]) - 1;
  const monthLabel = SHORT_MONTHS[monthIndex];
  if (!monthLabel) return "-";

  return `${monthLabel} ${year}`;
}

export function buildQuotationCardFields(row: QuotationIndexRow, leadingFields: DataCardField[] = []): DataCardField[] {
  const validity = [
    formatDateShort(row.sampai_dengan),
    row.period_status === "expired" ? `${QUOTATION_PERIOD_EXPIRED_LABEL}, ${remainingText(row)}` : remainingText(row),
  ]
    .filter(Boolean)
    .join(" · ");
  const waitingVerifier = row.display_status === "waiting_verification" ? row.verifier_role : null;

  const fields: DataCardField[] = [
    ...leadingFields,
    { label: "Titik serah terima", value: row.keterangan || "Belum diisi", wide: true },
    { label: "DPP", value: formatCurrency(row.dpp) },
    { label: "Volume", value: volumeText(row) },
    { label: "Produk", value: productSummary(row), wide: true },
    { label: "Berlaku s/d", value: validity, wide: true },
  ];

  if (waitingVerifier) fields.push({ label: "Menunggu", value: waitingVerifier });
  if (row.price_tier) fields.push({ label: "Tier", value: priceTierLabel(row.price_tier) });

  return fields;
}
