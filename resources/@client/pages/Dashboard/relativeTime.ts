export function formatRelativeTime(iso: string | null | undefined): string {
  if (!iso) return "-";

  const normalizedIso = iso.replace(/\.(\d{3})\d+(?=[Z+-]|$)/, ".$1");
  const occurredAt = new Date(normalizedIso);
  if (Number.isNaN(occurredAt.getTime())) return "-";

  const diffMs = Math.max(0, Date.now() - occurredAt.getTime());
  const diffMinutes = Math.floor(diffMs / 60_000);

  if (diffMinutes < 1) return "Baru saja";
  if (diffMinutes < 60) return `${diffMinutes} menit lalu`;

  const diffHours = Math.floor(diffMinutes / 60);
  if (diffHours < 24) return `${diffHours} jam lalu`;

  const diffDays = Math.floor(diffHours / 24);
  if (diffDays === 1) return "Kemarin";
  if (diffDays < 30) return `${diffDays} hari lalu`;

  return occurredAt.toLocaleDateString("id-ID", { day: "numeric", month: "long", year: "numeric" });
}
