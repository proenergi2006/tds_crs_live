<script lang="ts">
export default { inheritAttrs: false };

type Variant =
  | "primary"
  | "secondary"
  | "success"
  | "warning"
  | "pending"
  | "danger"
  | "dark"
  | "white"
  | "info"
  | "outline-primary"
  | "outline-secondary"
  | "outline-success"
  | "outline-warning"
  | "outline-pending"
  | "outline-danger"
  | "outline-dark"
  | "outline-white"
  | "outline-info"
  | "soft-primary"
  | "soft-secondary"
  | "soft-success"
  | "soft-warning"
  | "soft-pending"
  | "soft-danger"
  | "soft-dark"
  | "soft-white"
  | "soft-info";

type Elevated = boolean;
type Size = "sm" | "lg";
type Rounded = boolean;

interface ButtonProps extends /* @vue-ignore */ ButtonHTMLAttributes {
  as?: string | object;
  variant?: Variant;
  elevated?: Elevated;
  size?: Size;
  rounded?: Rounded;
}
</script>

<script setup lang="ts">
import _ from "lodash";
import { twMerge } from "@/utils/tw-merge";
import { computed, type ButtonHTMLAttributes, useAttrs } from "vue";

const { as = "button", size, variant, elevated, rounded } = defineProps<ButtonProps>();

const attrs = useAttrs();

const generalStyles = [
  "transition duration-200 border shadow-sm inline-flex items-center justify-center py-2 px-3 rounded-md font-medium cursor-pointer",
  "focus:ring-4 focus:ring-opacity-40",
  "focus-visible:outline-none",
  "[&:hover:not(:disabled)]:bg-opacity-90 [&:hover:not(:disabled)]:border-opacity-90",
  "[&:not(button)]:text-center",
  "disabled:opacity-70 disabled:cursor-not-allowed",
];

const small = ["text-xs py-1.5 px-2"];
const large = ["text-lg py-1.5 px-4"];

const primary = "bg-primary border-primary text-ink-on-solid";
const secondary =
  "bg-muted border-muted text-ink-tertiary [&:hover:not(:disabled)]:bg-muted [&:hover:not(:disabled)]:border-line";
const success = "bg-success border-success text-ink-on-solid";
const warning = "bg-warning border-warning text-ink-on-warning";
const pending = "bg-pending border-pending text-ink-on-solid";
const danger = "bg-danger border-danger text-ink-on-solid";
const dark = "bg-inverse border-inverse text-ink-inverse";
const white = "bg-surface border-surface text-ink [&:hover:not(:disabled)]:bg-muted";
const info = "bg-info border-info text-ink-on-solid";

const outlinePrimary = "border-primary text-primary-text [&:hover:not(:disabled)]:bg-primary-subtle";
const outlineSecondary = "border-line text-ink-tertiary [&:hover:not(:disabled)]:bg-muted";
const outlineSuccess = "border-success text-success-text [&:hover:not(:disabled)]:bg-success-subtle";
const outlineWarning = "border-warning text-warning-text [&:hover:not(:disabled)]:bg-warning-subtle";
const outlinePending = "border-pending text-pending-text [&:hover:not(:disabled)]:bg-pending-subtle";
const outlineDanger = "border-danger text-danger-text [&:hover:not(:disabled)]:bg-danger-subtle";
const outlineInfo = "border-info text-info-text [&:hover:not(:disabled)]:bg-info-subtle";
const outlineDark = "border-inverse text-ink [&:hover:not(:disabled)]:bg-muted";
const outlineWhite = "border-ink-on-solid text-ink-on-solid [&:hover:not(:disabled)]:bg-ink-on-solid/10";

const softPrimary =
  "bg-primary-subtle border-primary-border text-primary-text [&:hover:not(:disabled)]:bg-primary-border";
const softSuccess =
  "bg-success-subtle border-success-border text-success-text [&:hover:not(:disabled)]:bg-success-border";
const softWarning =
  "bg-warning-subtle border-warning-border text-warning-text [&:hover:not(:disabled)]:bg-warning-border";
const softPending =
  "bg-pending-subtle border-pending-border text-pending-text [&:hover:not(:disabled)]:bg-pending-border";
const softDanger = "bg-danger-subtle border-danger-border text-danger-text [&:hover:not(:disabled)]:bg-danger-border";
const softInfo = "bg-info-subtle border-info-border text-info-text [&:hover:not(:disabled)]:bg-info-border";
const softSecondary = "bg-muted border-line-strong text-ink-tertiary [&:hover:not(:disabled)]:bg-muted";
const softDark = "bg-muted border-line-strong text-ink-secondary [&:hover:not(:disabled)]:bg-muted";
const softWhite =
  "bg-ink-on-solid/10 border-ink-on-solid/20 text-ink-on-solid [&:hover:not(:disabled)]:bg-ink-on-solid/25";

const focusRing: Record<string, string> = {
  primary: "focus:ring-primary",
  secondary: "focus:ring-line-input",
  success: "focus:ring-success",
  warning: "focus:ring-warning",
  pending: "focus:ring-pending",
  danger: "focus:ring-danger",
  dark: "focus:ring-inverse",
  white: "focus:ring-ink-on-solid",
  info: "focus:ring-info",
};

const computedClass = computed(() =>
  twMerge([
    generalStyles,
    focusRing[String(variant).split("-").pop() ?? "primary"] ?? focusRing.primary,
    size == "sm" && small,
    size == "lg" && large,
    variant == "primary" && primary,
    variant == "secondary" && secondary,
    variant == "success" && success,
    variant == "warning" && warning,
    variant == "pending" && pending,
    variant == "danger" && danger,
    variant == "dark" && dark,
    variant == "white" && white,
    variant == "info" && info,
    variant == "outline-primary" && outlinePrimary,
    variant == "outline-secondary" && outlineSecondary,
    variant == "outline-success" && outlineSuccess,
    variant == "outline-warning" && outlineWarning,
    variant == "outline-pending" && outlinePending,
    variant == "outline-danger" && outlineDanger,
    variant == "outline-dark" && outlineDark,
    variant == "outline-white" && outlineWhite,
    variant == "outline-info" && outlineInfo,
    variant == "soft-primary" && softPrimary,
    variant == "soft-secondary" && softSecondary,
    variant == "soft-success" && softSuccess,
    variant == "soft-warning" && softWarning,
    variant == "soft-pending" && softPending,
    variant == "soft-danger" && softDanger,
    variant == "soft-dark" && softDark,
    variant == "soft-white" && softWhite,
    variant == "soft-info" && softInfo,
    rounded && "rounded-full",
    elevated && "shadow-md",
    typeof attrs.class === "string" && attrs.class,
  ]),
);
</script>

<template>
  <component :is="as" :class="computedClass" v-bind="_.omit(attrs, 'class')">
    <slot></slot>
  </component>
</template>
