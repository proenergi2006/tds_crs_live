import { nextTick } from "vue";
import { useDarkModeStore } from "@/stores/dark-mode";

const DURATION_MS = 450;
const EASING = "cubic-bezier(.65,0,.2,1)";

export const useThemeTransition = () => {
  const darkModeStore = useDarkModeStore();

  const apply = async () => {
    darkModeStore.setDarkMode(!darkModeStore.darkModeValue);
    await nextTick();
  };

  // Lingkaran membesar dari tombol; tanpa View Transitions API atau dengan reduced-motion, tema langsung berganti.
  const toggle = async (origin?: HTMLElement | null) => {
    const reduced = window.matchMedia("(prefers-reduced-motion: reduce)").matches;

    if (!document.startViewTransition || reduced) {
      await apply();
      return;
    }

    const rect = origin?.getBoundingClientRect();
    const x = rect ? rect.left + rect.width / 2 : window.innerWidth / 2;
    const y = rect ? rect.top + rect.height / 2 : 0;
    const radius = Math.hypot(Math.max(x, window.innerWidth - x), Math.max(y, window.innerHeight - y));

    const transition = document.startViewTransition(apply);

    try {
      await transition.ready;
    } catch {
      return;
    }

    document.documentElement.animate(
      { clipPath: [`circle(0px at ${x}px ${y}px)`, `circle(${radius}px at ${x}px ${y}px)`] },
      { duration: DURATION_MS, easing: EASING, pseudoElement: "::view-transition-new(root)" },
    );
  };

  return { toggle };
};
