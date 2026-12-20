<template>
  <Teleport to="body">
    <div
      v-if="rendered && !loginTransition.isActive"
      aria-hidden="true"
      class="pointer-events-none fixed inset-x-0 top-0 z-[99999] h-[3px] overflow-hidden"
    >
      <div class="h-full w-full origin-left motion-reduce:transition-none" :style="barStyle" />
    </div>
  </Teleport>
</template>

<script setup lang="ts">
import { computed, onBeforeUnmount, ref, watch, type CSSProperties } from "vue";
import { useLoginTransitionStore } from "@/stores/loginTransition";
import { routeLoading } from "@/utils/routeLoading";

const loginTransition = useLoginTransitionStore();

const rendered = ref(false);
const progress = ref(0);
const fadingOut = ref(false);

let rafOuter: number | null = null;
let rafInner: number | null = null;
let finishTimer: ReturnType<typeof setTimeout> | null = null;
let unmountTimer: ReturnType<typeof setTimeout> | null = null;

function clearTimers() {
  if (rafOuter !== null) {
    cancelAnimationFrame(rafOuter);
    rafOuter = null;
  }
  if (rafInner !== null) {
    cancelAnimationFrame(rafInner);
    rafInner = null;
  }
  if (finishTimer) {
    clearTimeout(finishTimer);
    finishTimer = null;
  }
  if (unmountTimer) {
    clearTimeout(unmountTimer);
    unmountTimer = null;
  }
}

watch(routeLoading, (loading) => {
  clearTimers();

  if (loading) {
    rendered.value = true;
    fadingOut.value = false;
    progress.value = 0.08;
    rafOuter = requestAnimationFrame(() => {
      rafOuter = null;
      rafInner = requestAnimationFrame(() => {
        rafInner = null;
        progress.value = 0.82;
      });
    });
    return;
  }

  if (!rendered.value) return;

  progress.value = 1;
  finishTimer = setTimeout(() => {
    fadingOut.value = true;
  }, 120);
  unmountTimer = setTimeout(() => {
    rendered.value = false;
    fadingOut.value = false;
    progress.value = 0;
  }, 280);
});

onBeforeUnmount(clearTimers);

const barStyle = computed<CSSProperties>(() => ({
  background: "linear-gradient(90deg, rgb(var(--brand-300)), rgb(var(--brand-100)))",
  boxShadow: "0 0 10px rgb(var(--brand-300) / 0.65)",
  transform: `scaleX(${progress.value})`,
  opacity: fadingOut.value ? 0 : 1,
  transitionProperty: "transform, opacity",
  transitionDuration: progress.value === 1 ? "160ms, 160ms" : "600ms, 160ms",
  transitionTimingFunction: "var(--motion-ease-out), var(--motion-ease-out)",
}));
</script>
