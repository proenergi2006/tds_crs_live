<template>
  <Teleport to="body">
    <div v-if="identitySwitch.isSwitching" class="fixed inset-0 z-[100000]" aria-hidden="true"></div>

    <div
      v-show="flyingAvatar"
      ref="flyingAvatarRef"
      class="pointer-events-none fixed z-[100000] flex origin-top-left items-center justify-center rounded-full bg-amber-500 text-body-strong !text-white shadow-lg"
      :style="flyingAvatar?.style"
      aria-hidden="true"
    >
      {{ flyingAvatar?.initials }}
    </div>

    <div
      v-show="rippleStyle"
      ref="rippleRef"
      class="pointer-events-none fixed z-[100000] rounded-full border-2 border-amber-500"
      :style="rippleStyle ?? undefined"
      aria-hidden="true"
    ></div>
  </Teleport>
</template>

<script setup lang="ts">
import { nextTick, onBeforeUnmount, onMounted, ref } from "vue";
import {
  identityInitials,
  useIdentitySwitchStore,
  type IdentitySwitchMotion,
  type IdentitySwitchTarget,
} from "@/stores/identitySwitch";

const identitySwitch = useIdentitySwitchStore();

const DESKTOP_MIN_WIDTH = 768;
const FLIGHT_MS = 620;
const DEPART_DELAY_MS = 260;
const BASE_EASING = "cubic-bezier(.65,0,.2,1)";
const FLIGHT_EASING = "cubic-bezier(.5,0,.2,1)";
const ENTRANCE_EASING = "cubic-bezier(.2,.8,.2,1)";
const FRAME_EASING = "cubic-bezier(.6,0,.3,1)";
const NAV_ITEM_STAGGER_MS = 30;
const NAV_MAX_STEPS = 10;
const NAV_ITEM_SELECTOR =
  "[data-identity-nav] .side-nav__body > .side-nav__tree > ul > li, [data-identity-nav] .side-nav__body > .side-nav__rail-wrap > ul > li";
const NAV_BODY_SELECTOR = "[data-identity-nav] .side-nav__body";
const CONTENT_SELECTOR = "[data-identity-content]";
const BANNER_SELECTOR = "[data-identity-banner]";
const FRAME_PATH_SELECTOR = "[data-identity-frame-path]";
const NAME_SELECTOR = "[data-identity-name]";
const AVATAR_SELECTOR = "[data-identity-avatar]";

const flyingAvatar = ref<{ initials: string; style: Record<string, string> } | null>(null);
const rippleStyle = ref<Record<string, string> | null>(null);
const flyingAvatarRef = ref<HTMLElement | null>(null);
const rippleRef = ref<HTMLElement | null>(null);

let animations: Animation[] = [];
let generation = 0;
let flight: Promise<void> = Promise.resolve();

onMounted(() => {
  identitySwitch.registerStage({ depart, arrive, reset });
});

onBeforeUnmount(() => {
  identitySwitch.registerStage(null);
  reset();
});

const isDesktop = () => window.innerWidth >= DESKTOP_MIN_WIDTH;

const find = (selector: string) => document.querySelector<HTMLElement>(selector);

const animate = (element: Element | null, keyframes: Keyframe[], options: KeyframeAnimationOptions) => {
  if (!element) return Promise.resolve();

  const animation = element.animate(keyframes, { easing: BASE_EASING, fill: "both", ...options });
  animations.push(animation);

  return animation.finished.then(
    () => undefined,
    () => undefined,
  );
};

const hold = (element: Element | null, keyframe: Keyframe) => animate(element, [keyframe, keyframe], { duration: 1 });

const release = (element: Element | null) => {
  animations = animations.filter((animation) => {
    const isOnElement = (animation.effect as KeyframeEffect | null)?.target === element;
    if (isOnElement) animation.cancel();

    return !isOnElement;
  });
};

const isOnScreen = (element: Element) => {
  const rect = element.getBoundingClientRect();
  if (rect.width === 0 || rect.height === 0) return false;

  const centerX = rect.left + rect.width / 2;
  const centerY = rect.top + rect.height / 2;
  const isCenterInside = (bounds: { left: number; right: number; top: number; bottom: number }) =>
    centerX >= bounds.left && centerX <= bounds.right && centerY >= bounds.top && centerY <= bounds.bottom;

  if (!isCenterInside({ left: 0, top: 0, right: window.innerWidth, bottom: window.innerHeight })) return false;

  for (let parent = element.parentElement; parent && parent !== document.body; parent = parent.parentElement) {
    if (getComputedStyle(parent).overflow !== "visible" && !isCenterInside(parent.getBoundingClientRect())) return false;
  }

  return true;
};

const toBoxStyle = (rect: DOMRect) => ({
  left: `${rect.left}px`,
  top: `${rect.top}px`,
  width: `${rect.width}px`,
  height: `${rect.height}px`,
});

const startFlight = async (target: IdentitySwitchTarget, currentGeneration: number) => {
  const source = find(`[data-identity-row-avatar="${target.id}"]`);
  const destination = find(AVATAR_SELECTOR);
  if (!source || !destination || !isOnScreen(source) || !isOnScreen(destination)) return;

  const from = source.getBoundingClientRect();
  const to = destination.getBoundingClientRect();

  flyingAvatar.value = { initials: identityInitials(target.name), style: toBoxStyle(from) };
  await nextTick();
  if (currentGeneration !== generation) return;

  const offsetX = to.left - from.left;
  const offsetY = to.top - from.top;
  const scale = to.width / from.width;

  hold(source, { opacity: 0 });
  flight = animate(
    flyingAvatarRef.value,
    [
      { transform: "none" },
      { transform: `translate(${offsetX * 0.55}px, ${offsetY * 0.55 - 50}px) scale(${(1 + scale) / 2})`, offset: 0.55 },
      { transform: `translate(${offsetX}px, ${offsetY}px) scale(${scale})` },
    ],
    { duration: FLIGHT_MS, easing: FLIGHT_EASING },
  );
  animate(
    destination,
    [
      { transform: "scale(1)", opacity: 1 },
      { transform: "scale(.4)", opacity: 0 },
    ],
    { duration: 260, delay: 300 },
  );
};

const fadeOutShell = (delay: number, duration: number) =>
  Promise.all([
    animate(
      find(NAV_BODY_SELECTOR),
      [
        { opacity: 1, transform: "none" },
        { opacity: 0, transform: "translateX(-8px)" },
      ],
      { duration, delay },
    ),
    animate(
      find(CONTENT_SELECTOR),
      [
        { opacity: 1, transform: "none" },
        { opacity: 0, transform: "translateY(-6px)" },
      ],
      { duration, delay },
    ),
    animate(
      find(NAME_SELECTOR),
      [
        { opacity: 1, transform: "none" },
        { opacity: 0, transform: "translateY(-100%)" },
      ],
      { duration, delay },
    ),
  ]);

const revealShell = () =>
  Promise.all([
    ...Array.from(document.querySelectorAll(NAV_ITEM_SELECTOR), (item, index) =>
      animate(
        item,
        [
          { opacity: 0, transform: "translateX(-10px)" },
          { opacity: 1, transform: "none" },
        ],
        { duration: 320, delay: Math.min(index, NAV_MAX_STEPS - 1) * NAV_ITEM_STAGGER_MS, easing: "ease-out" },
      ),
    ),
    animate(
      find(NAME_SELECTOR),
      [
        { opacity: 0, transform: "translateY(100%)" },
        { opacity: 1, transform: "none" },
      ],
      { duration: 320, easing: ENTRANCE_EASING },
    ),
    animate(
      find(CONTENT_SELECTOR),
      [
        { opacity: 0, transform: "translateY(12px)" },
        { opacity: 1, transform: "none" },
      ],
      { duration: 420, delay: 80, easing: ENTRANCE_EASING },
    ),
  ]);

const playRipple = async (avatar: Element | null) => {
  if (!avatar || !isOnScreen(avatar)) return;

  const currentGeneration = generation;
  rippleStyle.value = toBoxStyle(avatar.getBoundingClientRect());
  await nextTick();
  if (currentGeneration !== generation) return;

  await Promise.all([
    animate(
      rippleRef.value,
      [
        { transform: "scale(1)", opacity: 0.9 },
        { transform: "scale(2.4)", opacity: 0 },
      ],
      { duration: 600, easing: "ease-out" },
    ),
    animate(avatar, [{ transform: "scale(.85)" }, { transform: "scale(1.08)" }, { transform: "scale(1)" }], {
      duration: 380,
      easing: "ease-out",
    }),
  ]);
};

const departToUser = async (target: IdentitySwitchTarget) => {
  const currentGeneration = generation;

  await Promise.all([startFlight(target, currentGeneration), fadeOutShell(DEPART_DELAY_MS, 240)]);
};

const departToAdmin = async () => {
  const banner = find(BANNER_SELECTOR);

  await Promise.all([
    banner
      ? animate(banner, [{ height: `${banner.offsetHeight}px` }, { height: "0px" }], { duration: 280 })
      : Promise.resolve(),
    ...Array.from(document.querySelectorAll(FRAME_PATH_SELECTOR), (path) =>
      animate(
        path,
        [
          { strokeDasharray: "1", strokeDashoffset: 0, opacity: 1 },
          { opacity: 1, offset: 0.95 },
          { strokeDasharray: "1", strokeDashoffset: 1, opacity: 0 },
        ],
        { duration: 500, easing: FRAME_EASING },
      ),
    ),
    animate(find(AVATAR_SELECTOR), [{ transform: "rotateY(0deg)" }, { transform: "rotateY(90deg)" }], {
      duration: 180,
      delay: 200,
      easing: "ease-in",
    }),
    fadeOutShell(200, 180),
  ]);
};

const arriveAsUser = async () => {
  const currentGeneration = generation;
  const avatar = find(AVATAR_SELECTOR);
  const banner = find(BANNER_SELECTOR);
  const framePaths = Array.from(document.querySelectorAll(FRAME_PATH_SELECTOR));
  const bannerHeight = banner?.offsetHeight ?? 0;
  const hiddenPath = { strokeDasharray: "1", strokeDashoffset: 1, opacity: 0 };

  if (flyingAvatar.value) hold(avatar, { opacity: 0 });
  hold(banner, { height: "0px" });
  framePaths.forEach((path) => hold(path, hiddenPath));

  release(find(CONTENT_SELECTOR));
  const shellRevealed = revealShell();

  await flight;
  if (currentGeneration !== generation) return;

  flyingAvatar.value = null;
  release(avatar);

  await Promise.all([
    shellRevealed,
    playRipple(avatar),
    ...framePaths.map((path) =>
      animate(
        path,
        [
          { strokeDasharray: "1", strokeDashoffset: 1, opacity: 1 },
          { strokeDasharray: "1", strokeDashoffset: 0, opacity: 1 },
        ],
        { duration: 700, delay: 80, easing: FRAME_EASING },
      ),
    ),
    animate(banner, [{ height: "0px" }, { height: `${bannerHeight}px` }], {
      duration: 360,
      delay: 300,
      easing: ENTRANCE_EASING,
    }),
  ]);
};

const arriveAsAdmin = async () => {
  release(find(CONTENT_SELECTOR));

  await Promise.all([
    animate(find(AVATAR_SELECTOR), [{ transform: "rotateY(-90deg)" }, { transform: "rotateY(0deg)" }], {
      duration: 220,
      easing: "ease-out",
    }),
    revealShell(),
  ]);
};

const depart = async (motion: IdentitySwitchMotion) => {
  if (!isDesktop()) {
    await animate(find(CONTENT_SELECTOR), [{ opacity: 1 }, { opacity: 0 }], { duration: 180 });
    return;
  }

  if (motion.direction === "enter") {
    await departToUser(motion.target);
    return;
  }

  await departToAdmin();
};

const arrive = async (motion: IdentitySwitchMotion) => {
  if (!isDesktop()) {
    release(find(CONTENT_SELECTOR));
    await animate(find(CONTENT_SELECTOR), [{ opacity: 0 }, { opacity: 1 }], { duration: 240 });
    return;
  }

  if (motion.direction === "enter") {
    await arriveAsUser();
    return;
  }

  await arriveAsAdmin();
};

const reset = () => {
  generation += 1;
  animations.forEach((animation) => animation.cancel());
  animations = [];
  flight = Promise.resolve();
  flyingAvatar.value = null;
  rippleStyle.value = null;
};
</script>
