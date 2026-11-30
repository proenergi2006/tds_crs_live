<script lang="ts">
export default {
  inheritAttrs: false,
};

type Variant =
  | "primary"
  | "secondary"
  | "success"
  | "warning"
  | "pending"
  | "danger"
  | "dark"
  | "outline-primary"
  | "outline-secondary"
  | "outline-success"
  | "outline-warning"
  | "outline-pending"
  | "outline-danger"
  | "outline-dark"
  | "soft-primary"
  | "soft-secondary"
  | "soft-success"
  | "soft-warning"
  | "soft-pending"
  | "soft-danger"
  | "soft-dark";

export interface AlertProps extends /* @vue-ignore */ HTMLAttributes {
  as?: string | object;
  dismissible?: boolean;
  variant?: Variant;
  onShow?: () => {};
  onShown?: () => {};
  onHide?: () => {};
  onHidden?: () => {};
}
</script>

<script setup lang="ts">
import _ from "lodash";
import { twMerge } from "@/utils/tw-merge";
import { TransitionRoot } from "@headlessui/vue";
import { computed, ref, type HTMLAttributes, useAttrs } from "vue";

const {
  as = "div",
  dismissible,
  variant,
  ...props
} = defineProps<AlertProps>();

const attrs = useAttrs();
const show = ref<boolean>(true);

// Main Colors
const primary = [
  "bg-primary border-primary text-white", // Default
  "dark:border-primary", // Dark
];
const secondary = [
  "bg-secondary/70 border-secondary/70 text-slate-500", // Default
  "dark:border-darkmode-400 dark:bg-darkmode-400 dark:text-slate-300", // Dark mode
];
const success = [
  "bg-success border-success text-slate-900", // Default
  "dark:border-success", // Dark mode
];
const warning = [
  "bg-warning border-warning text-slate-900", // Default
  "dark:border-warning", // Dark mode
];
const pending = [
  "bg-pending border-pending text-white", // Default
  "dark:border-pending", // Dark mode
];
const danger = [
  "bg-danger border-danger text-white", // Default
  "dark:border-danger", // Dark mode
];
const dark = [
  "bg-dark border-dark text-white", // Default
  "dark:bg-darkmode-800 dark:border-transparent dark:text-slate-300", // Dark mode
];

// Outline
const outlinePrimary = [
  "border-primary text-primary", // Default
  "dark:border-primary", // Dark mode
];
const outlineSecondary = [
  "border-secondary text-slate-500", // Default
  "dark:border-darkmode-100/40 dark:text-slate-300", // Dark mode
];
const outlineSuccess = [
  "border-success text-success dark:border-success", // Default
  "dark:border-success", // Dark mode
];
const outlineWarning = [
  "border-warning text-warning", // Default
  "dark:border-warning", // Dark mode
];
const outlinePending = [
  "border-pending text-pending", // Default
  "dark:border-pending", // Dark mode
];
const outlineDanger = [
  "border-danger text-danger", // Default
  "dark:border-danger", // Dark mode
];
const outlineDark = [
  "border-dark text-dark", // Default
  "dark:border-darkmode-800 dark:text-slate-300", // Dark mode
];

// Soft Color
const softPrimary = [
  "bg-primary/10 border-primary/20 text-primary border-l-4 border-l-primary", // Default
  "dark:bg-primary/10 dark:border-primary/30 dark:border-l-primary", // Dark mode
];
const softSecondary = [
  "bg-slate-100 border-slate-300 text-slate-500 border-l-4 border-l-slate-400", // Default
  "dark:bg-darkmode-100/20 dark:border-darkmode-100/30 dark:text-slate-300", // Dark mode
];
const softSuccess = [
  "bg-success/10 border-success/20 text-success border-l-4 border-l-success", // Default
  "dark:bg-success/10 dark:border-success/30 dark:border-l-success", // Dark mode
];
const softWarning = [
  "bg-warning/10 border-warning/20 text-warning border-l-4 border-l-warning", // Default
  "dark:bg-warning/10 dark:border-warning/30 dark:border-l-warning", // Dark mode
];
const softPending = [
  "bg-pending/10 border-pending/20 text-pending border-l-4 border-l-pending", // Default
  "dark:bg-pending/10 dark:border-pending/30 dark:border-l-pending", // Dark mode
];
const softDanger = [
  "bg-danger/10 border-danger/20 text-danger border-l-4 border-l-danger", // Default
  "dark:bg-danger/10 dark:border-danger/30 dark:border-l-danger", // Dark mode
];
const softDark = [
  "bg-slate-100 border-slate-300 text-slate-700 border-l-4 border-l-slate-600", // Default
  "dark:bg-darkmode-800/30 dark:border-darkmode-800/60 dark:text-slate-300", // Dark mode
];

const computedClass = computed(() =>
  twMerge([
    "relative border rounded-md px-5 py-4",
    variant == "primary" && primary,
    variant == "secondary" && secondary,
    variant == "success" && success,
    variant == "warning" && warning,
    variant == "pending" && pending,
    variant == "danger" && danger,
    variant == "dark" && dark,
    variant == "outline-primary" && outlinePrimary,
    variant == "outline-secondary" && outlineSecondary,
    variant == "outline-success" && outlineSuccess,
    variant == "outline-warning" && outlineWarning,
    variant == "outline-pending" && outlinePending,
    variant == "outline-danger" && outlineDanger,
    variant == "outline-dark" && outlineDark,
    variant == "soft-primary" && softPrimary,
    variant == "soft-secondary" && softSecondary,
    variant == "soft-success" && softSuccess,
    variant == "soft-warning" && softWarning,
    variant == "soft-pending" && softPending,
    variant == "soft-danger" && softDanger,
    variant == "soft-dark" && softDark,
    dismissible && "pl-5 pr-16",
    typeof attrs.class === "string" && attrs.class,
  ])
);
</script>

<template>
  <TransitionRoot
    :is="as"
    :show="show"
    enter="transition-all ease-linear duration-150"
    enterFrom="invisible opacity-0 translate-y-1"
    enterTo="visible opacity-100 translate-y-0"
    leave="transition-all ease-linear duration-150"
    leaveFrom="visible opacity-100 translate-y-0"
    leaveTo="invisible opacity-0 translate-y-1"
    role="alert"
    :class="computedClass"
    v-bind="_.omit(attrs, 'class')"
  >
    <slot
      :dismiss="
        () => {
          show = false;
        }
      "
    ></slot>
  </TransitionRoot>
</template>
