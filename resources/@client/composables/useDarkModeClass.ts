import { watch } from "vue";
import { useDarkModeStore } from "@/stores/dark-mode";

export const useDarkModeClass = (): void => {
  const darkModeStore = useDarkModeStore();

  watch(
    () => darkModeStore.darkModeValue,
    (isDark) => document.documentElement.classList.toggle("dark", isDark),
    { immediate: true },
  );
};
