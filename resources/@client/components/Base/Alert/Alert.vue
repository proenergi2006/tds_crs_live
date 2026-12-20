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

const { as = "div", dismissible, variant, ...props } = defineProps<AlertProps>();

const attrs = useAttrs();
const show = ref<boolean>(true);

const primary = "bg-primary border-primary text-ink-on-solid";
const secondary = "bg-muted border-muted text-ink-tertiary";
const success = "bg-success border-success text-ink-on-solid";
const warning = "bg-warning border-warning text-ink-on-warning";
const pending = "bg-pending border-pending text-ink-on-solid";
const danger = "bg-danger border-danger text-ink-on-solid";
const dark = "bg-inverse border-inverse text-ink-inverse";

const outlinePrimary = "border-primary text-primary-text";
const outlineSecondary = "border-line text-ink-tertiary";
const outlineSuccess = "border-success text-success-text";
const outlineWarning = "border-warning text-warning-text";
const outlinePending = "border-pending text-pending-text";
const outlineDanger = "border-danger text-danger-text";
const outlineDark = "border-inverse text-ink";

const softPrimary = "bg-primary-subtle border-primary-border text-primary-text border-l-4 border-l-primary";
const softSecondary = "bg-muted border-line-strong text-ink-tertiary border-l-4 border-l-line-input";
const softSuccess = "bg-success-subtle border-success-border text-success-text border-l-4 border-l-success";
const softWarning = "bg-warning-subtle border-warning-border text-warning-text border-l-4 border-l-warning";
const softPending = "bg-pending-subtle border-pending-border text-pending-text border-l-4 border-l-pending";
const softDanger = "bg-danger-subtle border-danger-border text-danger-text border-l-4 border-l-danger";
const softDark = "bg-muted border-line-strong text-ink-secondary border-l-4 border-l-ink-secondary";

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
  ]),
);
</script>

<template>
  <TransitionRoot
    :is="as"
    :show="show"
    enter="transition-[opacity,transform] ease-motion-out duration-motion-normal motion-reduce:transition-none motion-reduce:duration-0"
    enterFrom="invisible opacity-0 translate-y-1"
    enterTo="visible opacity-100 translate-y-0"
    leave="transition-[opacity,transform] ease-motion-in duration-motion-fast motion-reduce:transition-none motion-reduce:duration-0"
    leaveFrom="visible opacity-100 translate-y-0"
    leaveTo="invisible opacity-0 -translate-y-1"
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
