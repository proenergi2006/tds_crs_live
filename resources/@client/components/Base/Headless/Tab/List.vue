<script lang="ts">
export default { inheritAttrs: false };

type Variant = "tabs" | "pills" | "boxed-tabs" | "link-tabs";

export interface ListProps extends /* @vue-ignore */ ExtractProps<typeof HeadlessTabList> {
  variant?: Variant;
}
</script>

<script setup lang="ts">
import _ from "lodash";
import {
  computed,
  nextTick,
  onBeforeUnmount,
  onMounted,
  provide,
  ref,
  useAttrs,
  type ComponentPublicInstance,
  type ComputedRef,
} from "vue";
import { twMerge } from "@/utils/tw-merge";
import { TabList as HeadlessTabList } from "@headlessui/vue";

export type ProvideList = { variant?: Variant; hasSlidingIndicator: ComputedRef<boolean> };

const { variant = "tabs" } = defineProps<ListProps>();

const attrs = useAttrs();
const listRef = ref<HTMLElement | ComponentPublicInstance | null>(null);
const indicator = ref({ left: 0, top: 0, width: 0, height: 0, visible: false, animate: false });

let resizeObserver: ResizeObserver | null = null;
let mutationObserver: MutationObserver | null = null;

const supportsIndicator = computed(() => variant === "pills" || variant === "boxed-tabs" || variant === "link-tabs");
const hasSlidingIndicator = computed(() => supportsIndicator.value && indicator.value.visible);

const computedClass = computed(() =>
  twMerge([
    "relative w-full flex",
    variant == "tabs" && "border-b border-line",
    variant == "boxed-tabs" && "p-0.5 border bg-subtle/70 border-line/70 rounded-lg",
    typeof attrs.class === "string" && attrs.class,
  ]),
);

const indicatorClass = computed(() =>
  twMerge([
    "pointer-events-none absolute left-0 top-0",
    variant === "pills" && "rounded-md bg-primary",
    variant === "boxed-tabs" && "rounded-md border border-line bg-surface shadow-sm",
    variant === "link-tabs" && "rounded-full bg-primary",
    indicator.value.animate &&
      "transition-[transform,width,height] duration-motion-normal ease-motion-out motion-reduce:transition-none",
  ]),
);

const indicatorStyle = computed(() => ({
  width: `${indicator.value.width}px`,
  height: `${indicator.value.height}px`,
  transform: `translate(${indicator.value.left}px, ${indicator.value.top}px)`,
}));

function resolveListElement(): HTMLElement | null {
  const el = listRef.value;
  if (!el) return null;

  return (el as ComponentPublicInstance).$el ?? (el as HTMLElement);
}

function updateIndicator() {
  if (!supportsIndicator.value) {
    indicator.value = { ...indicator.value, visible: false };
    return;
  }

  const listEl = resolveListElement();
  const active = listEl?.querySelector<HTMLElement>('[aria-selected="true"]');
  if (!listEl || !active) {
    indicator.value = { ...indicator.value, visible: false };
    return;
  }

  if (variant === "link-tabs") {
    indicator.value = {
      ...indicator.value,
      left: active.offsetLeft,
      top: active.offsetTop + active.offsetHeight - 2,
      width: active.offsetWidth,
      height: 2,
      visible: true,
    };
    return;
  }

  indicator.value = {
    ...indicator.value,
    left: active.offsetLeft,
    top: active.offsetTop,
    width: active.offsetWidth,
    height: active.offsetHeight,
    visible: true,
  };
}

onMounted(async () => {
  await nextTick();
  updateIndicator();
  requestAnimationFrame(() => {
    indicator.value.animate = true;
  });

  const listEl = resolveListElement();
  if (!listEl) return;

  if (typeof ResizeObserver !== "undefined") {
    resizeObserver = new ResizeObserver(updateIndicator);
    resizeObserver.observe(listEl);
  }

  if (typeof MutationObserver !== "undefined") {
    mutationObserver = new MutationObserver(updateIndicator);
    mutationObserver.observe(listEl, {
      attributes: true,
      childList: true,
      subtree: true,
      attributeFilter: ["aria-selected"],
    });
  }
});

onBeforeUnmount(() => {
  resizeObserver?.disconnect();
  mutationObserver?.disconnect();
});

provide<ProvideList>("list", { variant, hasSlidingIndicator });
</script>

<template>
  <HeadlessTabList ref="listRef" as="ul" :class="computedClass" v-bind="_.omit(attrs, 'class')">
    <li
      v-if="hasSlidingIndicator"
      aria-hidden="true"
      role="presentation"
      :class="indicatorClass"
      :style="indicatorStyle"
    />
    <slot></slot>
  </HeadlessTabList>
</template>
