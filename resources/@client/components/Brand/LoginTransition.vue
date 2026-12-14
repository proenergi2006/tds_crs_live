<template>
  <Teleport to="body">
    <div v-show="isVisible" ref="rootRef" class="fixed inset-0 z-[100000]" aria-live="polite">
      <div
        ref="panelRef"
        class="absolute inset-0 bg-gradient-to-b from-primary/85 to-primary dark:from-darkmode-800 dark:to-darkmode-800"
      ></div>

      <template v-if="brand">
        <div
          ref="logoRef"
          class="pointer-events-none absolute left-[calc(50%-4rem)] top-[calc(50%-5.875rem)] flex h-32 w-32 origin-top-left items-center justify-center md:left-[calc(50%-5.25rem)] md:top-[calc(50%-7.125rem)] md:h-[10.5rem] md:w-[10.5rem]"
        >
          <img v-if="isProenergi" :src="agenLogoUrl" alt="" class="h-full w-full object-contain" />
          <template v-else>
            <div ref="tileRef" class="absolute inset-0 rounded-[28.2609%] bg-white"></div>
            <BrandMark class="relative h-[69.5652%] w-[69.5652%]" />
          </template>
        </div>

        <div ref="captionRef" class="absolute inset-x-0 top-[calc(50%+6.875rem)] px-4 text-center">
          <p class="text-section-title !text-white">{{ brandName }}</p>
          <p class="text-body !text-white/70">Menyiapkan dashboard…</p>
        </div>
      </template>
    </div>
  </Teleport>
</template>

<script setup lang="ts">
import { computed, nextTick, onBeforeUnmount, onMounted, ref } from "vue";
import BrandMark from "@/components/Brand/BrandMark.vue";
import { useAuthStore } from "@/stores/auth";
import { useLoginTransitionStore } from "@/stores/loginTransition";
import agenLogoUrl from "@/assets/images/logo-proenergi.png";

const auth = useAuthStore();
const loginTransition = useLoginTransitionStore();

const DESKTOP_MIN_WIDTH = 1280;
const COVER_MS = 700;
const LAND_MS = 850;
const SETTLE_MS = 380;
const FADE_OUT_MS = 250;
const CROSSFADE_MS = 250;
const STALL_GRACE_MS = 100;
const ASSEMBLE_MS = 520;
const ASSEMBLE_STAGGER_MS = 110;
const BREATHING_LEAD_MS = 440;
const SIDEBAR_STAGGER_MS = 35;
const SIDEBAR_MAX_STEPS = 10;
const BASE_EASING = "cubic-bezier(.65,0,.2,1)";
const LAND_EASING = "cubic-bezier(.7,0,.15,1)";
const ASSEMBLE_EASING = "cubic-bezier(.34,1.56,.64,1)";
const CONTENT_EASING = "cubic-bezier(.2,.8,.2,1)";
const SIDEBAR_ITEM_SELECTOR =
  ".side-nav__body > .side-nav__tree > ul > li, .side-nav__body > .side-nav__rail-wrap > ul > li";

const isVisible = ref(false);
const brand = ref<"tds" | "proenergi" | null>(null);
const rootRef = ref<HTMLElement | null>(null);
const panelRef = ref<HTMLElement | null>(null);
const logoRef = ref<HTMLElement | null>(null);
const tileRef = ref<HTMLElement | null>(null);
const captionRef = ref<HTMLElement | null>(null);

let animations: Animation[] = [];
let trailingAnimations: Promise<void>[] = [];

const isProenergi = computed(() => brand.value === "proenergi");
const brandName = computed(() => (isProenergi.value ? "Agen TDS" : "Tri Daya Selaras"));

onMounted(() => {
  loginTransition.registerStage({ cover, revealBrand, breathe, land, settle, crossfade, dismiss, reset });
});

onBeforeUnmount(() => {
  loginTransition.registerStage(null);
  reset();
});

const animate = (element: Element, keyframes: Keyframe[], options: KeyframeAnimationOptions) => {
  const animation = element.animate(keyframes, { easing: BASE_EASING, fill: "both", ...options });
  animations.push(animation);

  return animation.finished.then(
    () => undefined,
    () => undefined,
  );
};

const wait = (ms: number) => new Promise<void>((resolve) => setTimeout(resolve, ms));

const cover = async () => {
  isVisible.value = true;
  await nextTick();

  const panel = panelRef.value;
  if (!panel || !isVisible.value) return;

  if (window.innerWidth < DESKTOP_MIN_WIDTH) {
    await animate(panel, [{ opacity: 0 }, { opacity: 1 }], { duration: COVER_MS });
    return;
  }

  await animate(
    panel,
    [
      { clipPath: `ellipse(${window.innerWidth * 0.46}px 125% at 0% 50%)` },
      { clipPath: `ellipse(${window.innerWidth * 1.6}px 220% at 0% 50%)` },
    ],
    { duration: COVER_MS },
  );
};

const revealBrand = async () => {
  brand.value = auth.user?.brand === "proenergi" ? "proenergi" : "tds";
  await nextTick();

  const logo = logoRef.value;
  const caption = captionRef.value;
  if (!logo || !caption || !isVisible.value) return;

  if (isProenergi.value) {
    animate(logo, [{ opacity: 0 }, { opacity: 1 }], { duration: ASSEMBLE_MS });
  } else {
    if (tileRef.value) {
      animate(tileRef.value, [{ opacity: 0 }, { opacity: 1 }], { duration: ASSEMBLE_MS });
    }

    logo.querySelectorAll("polygon").forEach((polygon, index) => {
      animate(
        polygon,
        [
          { transform: "scale(0) rotate(-60deg)", opacity: 0 },
          { transform: "scale(1) rotate(0deg)", opacity: 1 },
        ],
        { duration: ASSEMBLE_MS, delay: index * ASSEMBLE_STAGGER_MS, easing: ASSEMBLE_EASING },
      );
    });
  }

  animate(
    caption,
    [
      { opacity: 0, transform: "translateY(8px)" },
      { opacity: 1, transform: "none" },
    ],
    { duration: 400, delay: 390 },
  );

  await wait(BREATHING_LEAD_MS);
};

const breathe = async () => {
  const targets = logoRef.value?.querySelectorAll("polygon, img") ?? [];

  await Promise.all(
    Array.from(targets, (target, index) =>
      // fill "none" sengaja: kalau "both", delay-nya nimpa animasi rakit yang masih jalan
      animate(target, [{ transform: "scale(1)" }, { transform: "scale(.86)" }, { transform: "scale(1)" }], {
        duration: 700,
        delay: index * 120,
        easing: "ease-in-out",
        fill: "none",
      }),
    ),
  );
};

const findVisiblePanel = () =>
  Array.from(document.querySelectorAll<HTMLElement>("[data-login-panel]")).find(
    (element) => element.getBoundingClientRect().width > 0,
  );

const land = async () => {
  const target = findVisiblePanel();
  const targetLogo = target?.querySelector("[data-login-logo]");
  const panel = panelRef.value;
  const logo = logoRef.value;
  if (!target || !targetLogo || !panel || !logo) return false;

  const targetLogoRect = targetLogo.getBoundingClientRect();
  if (targetLogoRect.width === 0) return false;

  const logoRect = logo.getBoundingClientRect();
  const panelRect = panel.getBoundingClientRect();
  const targetRect = target.getBoundingClientRect();
  const scale = targetLogoRect.width / logoRect.width;
  const offsetX = targetLogoRect.left - logoRect.left;
  const offsetY = targetLogoRect.top - logoRect.top;
  const shrunkClip =
    target.dataset.loginPanel === "topbar"
      ? `inset(0px 0px ${panelRect.bottom - targetRect.bottom}px 0px)`
      : `inset(0px ${panelRect.right - targetRect.right}px 0px 0px)`;

  if (captionRef.value) {
    animate(
      captionRef.value,
      [
        { opacity: 1, transform: "none" },
        { opacity: 0, transform: "translateY(-6px)" },
      ],
      { duration: 220 },
    );
  }

  trailingAnimations = [
    ...Array.from(target.querySelectorAll(SIDEBAR_ITEM_SELECTOR), (item, index) =>
      animate(
        item,
        [
          { opacity: 0, transform: "translateX(-10px)" },
          { opacity: 1, transform: "none" },
        ],
        {
          duration: 360,
          delay: LAND_MS * 0.75 + Math.min(index, SIDEBAR_MAX_STEPS - 1) * SIDEBAR_STAGGER_MS,
          easing: "ease-out",
        },
      ),
    ),
    ...Array.from(document.querySelectorAll("[data-login-content]"), (content) =>
      animate(
        content,
        [
          { opacity: 0, transform: "translateY(14px)" },
          { opacity: 1, transform: "none" },
        ],
        { duration: 480, delay: LAND_MS * 0.5, easing: CONTENT_EASING },
      ),
    ),
  ];

  await Promise.all([
    animate(logo, [{ transform: "none" }, { transform: `translate(${offsetX}px, ${offsetY}px) scale(${scale})` }], {
      duration: LAND_MS,
      easing: LAND_EASING,
    }),
    animate(panel, [{ clipPath: "inset(0px 0px 0px 0px)" }, { clipPath: shrunkClip }], {
      duration: LAND_MS,
      easing: LAND_EASING,
    }),
  ]);

  return true;
};

const settle = async () => {
  isVisible.value = false;

  const brandText = findVisiblePanel()?.querySelector("[data-login-brand-text]");

  if (brandText) {
    trailingAnimations.push(
      animate(
        brandText,
        [
          { opacity: 0, transform: "translateX(-8px)" },
          { opacity: 1, transform: "none" },
        ],
        { duration: SETTLE_MS, easing: "ease-out" },
      ),
    );
  }

  await Promise.all(trailingAnimations);
};

const fadeWithin = (element: Element, keyframes: Keyframe[], duration: number) =>
  Promise.race([animate(element, keyframes, { duration }), wait(duration + STALL_GRACE_MS)]);

const crossfade = async () => {
  const appRoot = document.getElementById("app");
  if (appRoot) await fadeWithin(appRoot, [{ opacity: 0 }, { opacity: 1 }], CROSSFADE_MS);
};

const dismiss = async () => {
  if (rootRef.value) await fadeWithin(rootRef.value, [{ opacity: 1 }, { opacity: 0 }], FADE_OUT_MS);
};

const reset = () => {
  animations.forEach((animation) => animation.cancel());
  animations = [];
  trailingAnimations = [];
  isVisible.value = false;
  brand.value = null;
};
</script>
