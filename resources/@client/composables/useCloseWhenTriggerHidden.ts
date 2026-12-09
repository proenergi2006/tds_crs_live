import { onBeforeUnmount, onMounted, type Ref } from "vue";

// panel di-teleport ke body: tetap terbuka dan loncat ke pojok kiri atas kalau trigger-nya disembunyikan breakpoint
export function useCloseWhenTriggerHidden(
  triggerEl: Ref<HTMLElement | null>,
  close: () => void,
) {
  const closeIfHidden = () => {
    if (triggerEl.value && triggerEl.value.getClientRects().length === 0) close();
  };

  onMounted(() => window.addEventListener("resize", closeIfHidden));
  onBeforeUnmount(() => window.removeEventListener("resize", closeIfHidden));
}
