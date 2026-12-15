export const CHART_PALETTE = [
  "rgb(var(--color-success))",
  "rgb(var(--color-info))",
  "rgb(var(--color-warning))",
  "rgb(var(--color-pending))",
  "rgb(var(--color-danger))",
] as const;

export const CHART_OTHERS_COLOR = "rgb(var(--c-ink-disabled))";

export function formatRelativeTime(value: string, now: Date = new Date()): string {
  const date = new Date(value);
  const diffMinutes = Math.floor((now.getTime() - date.getTime()) / 60000);

  if (Number.isNaN(diffMinutes)) return "-";
  if (diffMinutes < 1) return "Baru saja";
  if (diffMinutes < 60) return `${diffMinutes} mnt`;

  const startOfToday = new Date(now.getFullYear(), now.getMonth(), now.getDate());
  const startOfYesterday = new Date(startOfToday);
  startOfYesterday.setDate(startOfToday.getDate() - 1);

  if (date >= startOfToday) return `${Math.floor(diffMinutes / 60)} jam`;
  if (date >= startOfYesterday) return "Kemarin";

  return date.toLocaleDateString("id-ID", { day: "2-digit", month: "short", year: "numeric" });
}
