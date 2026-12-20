import { ref } from "vue";

export const routeLoading = ref(false);

const SHOW_DELAY_MS = 120;

let showTimer: ReturnType<typeof setTimeout> | null = null;
let hideTimer: ReturnType<typeof setTimeout> | null = null;
let visibleSince = 0;

function clearTimers() {
  if (showTimer) {
    clearTimeout(showTimer);
    showTimer = null;
  }
  if (hideTimer) {
    clearTimeout(hideTimer);
    hideTimer = null;
  }
}

/**
 * Jadwalkan progress bar setelah jeda singkat agar perpindahan route yang cepat
 * dan sudah ter-cache tidak memunculkan indikator loading sama sekali.
 */
export function startRouteLoading() {
  clearTimers();
  if (routeLoading.value) return;

  showTimer = setTimeout(() => {
    showTimer = null;
    routeLoading.value = true;
    visibleSince = Date.now();
  }, SHOW_DELAY_MS);
}

/**
 * Hentikan progress bar. Jika belum sempat tampil, batalkan saja.
 */
export function stopRouteLoading(minVisibleMs = 180) {
  if (showTimer) {
    clearTimeout(showTimer);
    showTimer = null;
  }

  if (!routeLoading.value) return;

  const elapsed = Date.now() - visibleSince;
  const wait = Math.max(0, minVisibleMs - elapsed);

  if (hideTimer) clearTimeout(hideTimer);
  hideTimer = setTimeout(() => {
    routeLoading.value = false;
    hideTimer = null;
  }, wait);
}
