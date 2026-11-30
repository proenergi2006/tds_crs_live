export const NEEDS_ACTION_ROW_CLASS = "bg-amber-50/60";

export const NEEDS_ACTION_STICKY_CELL_CLASS = "bg-amber-50 group-hover:bg-amber-100/70";

export function isMixedNeedsAction(rows: ReadonlyArray<{ needs_action?: boolean }>): boolean {
  const flagged = rows.filter((row) => row.needs_action).length;

  return flagged > 0 && flagged < rows.length;
}
