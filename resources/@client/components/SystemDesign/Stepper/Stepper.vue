<template>
  <ol v-if="direction === 'vertical'" class="m-0 p-0 list-none">
    <li
      v-for="(step, index) in steps"
      :key="index"
      class="relative flex"
      :class="[sz.gap, index < steps.length - 1 && sz.stepGap]"
      :aria-current="step.status === 'active' ? 'step' : undefined"
    >
      <span
        v-if="index < steps.length - 1"
        class="bottom-1 absolute w-0.5 rounded-full transition-colors duration-motion-normal ease-motion-out motion-reduce:transition-none"
        :class="[sz.lineTop, sz.lineLeft, isConnectorFilled(step) ? 'bg-success' : 'bg-line']"
        aria-hidden="true"
      />

      <span :class="twMerge(markerClass(step.status, sz.marker), step.milestone && 'ring-4 ring-success/20')">
        <Lucide v-if="step.icon" :icon="step.icon" :class="sz.iconInner" />
        <Lucide v-else-if="step.status === 'completed'" icon="Check" :class="sz.iconInner" />
        <Lucide v-else-if="step.status === 'rejected'" icon="X" :class="sz.iconInner" />
        <template v-else>{{ index + 1 }}</template>
      </span>

      <div :class="verticalContentClass(step.status)">
        <div
          v-if="showLabel || (showStatusBadge && !showLabel && !step.title)"
          class="flex items-center justify-between gap-2"
        >
          <p v-if="showLabel" class="text-overline">{{ getStepLabel(step, index) }}</p>
          <span v-if="showStatusBadge" :class="badgeClass(step.status)">{{ getStatusText(step) }}</span>
        </div>

        <div class="flex flex-wrap items-center justify-between gap-2">
          <p :class="twMerge(titleClass(step.status), step.milestone && '!text-success-text')">{{ step.title }}</p>
          <span v-if="showStatusBadge && !showLabel" :class="badgeClass(step.status)">{{ getStatusText(step) }}</span>
        </div>

        <p v-if="captionOf(step)" :class="sz.descText">{{ captionOf(step) }}</p>

        <p
          v-if="step.note"
          :class="
            step.noteTone
              ? twMerge(
                  'mt-1.5 px-2.5 py-1.5 rounded-md break-words whitespace-pre-line',
                  sz.noteText,
                  noteToneClass(step.noteTone),
                )
              : twMerge(
                  'bg-subtle mt-1.5 px-2.5 py-1.5 border-line-strong border-l-[3px] rounded-r-md break-words whitespace-pre-line',
                  sz.noteText,
                  step.milestone && 'border-success bg-success-subtle font-semibold',
                )
          "
        >
          {{ step.note }}
        </p>
      </div>
    </li>
  </ol>

  <div v-else-if="compactOnPhone && isPhone" class="flex flex-col gap-1" aria-live="polite">
    <p v-if="activeIndex !== -1" class="text-body-strong" aria-current="step">
      Langkah {{ activeIndex + 1 }} dari {{ steps.length }}
    </p>
    <p v-if="activeIndex !== -1 && steps[activeIndex].title" class="text-caption">{{ steps[activeIndex].title }}</p>
  </div>

  <div v-else class="flex items-start w-full">
    <div
      v-for="(step, index) in steps"
      :key="index"
      class="flex flex-col flex-1 items-center min-w-0"
      :aria-current="step.status === 'active' ? 'step' : undefined"
    >
      <div class="flex items-center w-full">
        <div
          v-if="index > 0"
          class="flex-1 h-0.5 rounded-full transition-colors duration-motion-normal ease-motion-out motion-reduce:transition-none"
          :class="isConnectorFilled(steps[index - 1]) ? 'bg-success' : 'bg-line'"
        />
        <div v-else class="flex-1" />

        <span
          class="flex shrink-0"
          :class="hasPopover(step) ? 'cursor-help' : ''"
          :data-tooltip="hasPopover(step) ? popoverKey(index) : undefined"
          :tabindex="hasPopover(step) ? 0 : undefined"
        >
          <component
            :is="step.tooltip ? Tippy : 'div'"
            :key="step.tooltip ?? 'plain'"
            v-bind="step.tooltip ? { content: step.tooltip, as: 'div' } : {}"
            class="flex shrink-0"
          >
            <span :class="markerClass(step.status, sz.marker)">
              <Lucide v-if="step.icon" :icon="step.icon" :class="sz.iconInner" />
              <Lucide v-else-if="step.status === 'completed'" icon="Check" :class="sz.iconInner" />
              <Lucide v-else-if="step.status === 'rejected'" icon="X" :class="sz.iconInner" />
              <template v-else>{{ index + 1 }}</template>
            </span>
          </component>
        </span>
        <div v-if="hasPopover(step)" class="tooltip-content">
          <TippyContent :to="popoverKey(index)" :options="POPOVER_OPTIONS">
            <slot name="popover" :step="step" :index="index" />
          </TippyContent>
        </div>

        <div
          v-if="index < steps.length - 1"
          class="flex-1 h-0.5 rounded-full transition-colors duration-motion-normal ease-motion-out motion-reduce:transition-none"
          :class="isConnectorFilled(step) ? 'bg-success' : 'bg-line'"
        />
        <div v-else class="flex-1" />
      </div>

      <div class="space-y-0.5 mt-2 px-1 text-center">
        <p v-if="showLabel" class="text-overline">{{ getStepLabel(step, index) }}</p>
        <p :class="titleClass(step.status)">{{ step.title }}</p>
        <p v-if="step.description" :class="sz.descText">{{ step.description }}</p>
        <p v-if="step.timestamp" :class="sz.descText">{{ step.timestamp }}</p>
        <span v-if="showStatusBadge" :class="twMerge('mt-1', badgeClass(step.status))">{{ getStatusText(step) }}</span>
      </div>
    </div>
  </div>
</template>

<script setup lang="ts">
import { computed, useSlots } from "vue";
import { twMerge } from "@/utils/tw-merge";
import Lucide, { type Icon } from "@/components/Base/Lucide/Lucide.vue";
import Tippy from "@/components/Base/Tippy";
import TippyContent from "@/components/Base/TippyContent";
import { useViewport } from "@/composables/useViewport";

export interface StepItem {
  title: string;
  description?: string;
  note?: string;
  noteTone?: "success" | "danger" | "warning";
  milestone?: boolean;
  status: "completed" | "active" | "pending" | "rejected";
  icon?: Icon;
  label?: string;
  statusText?: string;
  timestamp?: string;
  tooltip?: string;
}

interface StepperProps {
  steps: StepItem[];
  direction?: "vertical" | "horizontal";
  size?: "sm" | "md" | "lg";
  showStatusBadge?: boolean;
  showLabel?: boolean;
  compactOnPhone?: boolean;
}

const props = withDefaults(defineProps<StepperProps>(), {
  direction: "vertical",
  size: "md",
  showStatusBadge: false,
  showLabel: false,
  compactOnPhone: false,
});

const { isPhone } = useViewport();

const activeIndex = computed(() => props.steps.findIndex((step) => step.status === "active"));

const sz = computed(() => {
  const configs = {
    sm: {
      marker: "h-5 w-5 num-micro",
      iconInner: "h-3 w-3",
      gap: "gap-2.5",
      stepGap: "pb-3.5",
      lineTop: "top-[24px]",
      lineLeft: "left-[9px]",
      activeCard: "-mt-1 px-3 py-2",
      titleText: "text-body-strong",
      descText: "text-caption",
      noteText: "text-xs",
    },
    md: {
      marker: "h-6 w-6 text-xs font-medium",
      iconInner: "h-3.5 w-3.5",
      gap: "gap-3",
      stepGap: "pb-4",
      lineTop: "top-[28px]",
      lineLeft: "left-[11px]",
      activeCard: "-mt-1.5 px-3.5 py-2.5",
      titleText: "text-body-strong",
      descText: "text-caption",
      noteText: "text-body",
    },
    lg: {
      marker: "h-7 w-7 text-sm font-medium",
      iconInner: "h-4 w-4",
      gap: "gap-4",
      stepGap: "pb-5",
      lineTop: "top-[32px]",
      lineLeft: "left-[13px]",
      activeCard: "-mt-1.5 px-4 py-3",
      titleText: "text-base font-semibold",
      descText: "text-sm text-ink-tertiary",
      noteText: "text-body",
    },
  } as const;

  return configs[props.size];
});

const slots = useSlots();
const popoverId = `stepper-${Math.random().toString(36).slice(2, 9)}`;
const POPOVER_OPTIONS = {
  placement: "bottom",
  interactive: true,
  trigger: "mouseenter focus",
  maxWidth: "none",
} as const;

function hasPopover(step: StepItem): boolean {
  return !!slots.popover && !!step.note?.trim();
}

function popoverKey(index: number): string {
  return `${popoverId}-${index}`;
}

function getStepLabel(step: StepItem, index: number): string {
  return step.label ?? `STEP ${index + 1}`;
}

function getStatusText(step: StepItem): string {
  if (step.statusText) return step.statusText;
  if (step.status === "completed") return "DONE";
  if (step.status === "active") return "MENUNGGU";
  if (step.status === "rejected") return "DITOLAK";
  return "PENDING";
}

function markerClass(status: StepItem["status"], markerSize: string): string {
  return twMerge(
    "z-[1] relative flex justify-center items-center rounded-full shrink-0 transition-[background-color,border-color,color,box-shadow] duration-motion-normal ease-motion-out motion-reduce:transition-none",
    markerSize,
    status === "completed" && "bg-success text-ink-on-solid shadow-xs",
    status === "active" && "border-2 border-success bg-surface text-success-text ring-4 ring-success/15 shadow-xs",
    status === "pending" && "border border-line-strong bg-surface text-ink-tertiary",
    status === "rejected" && "border border-danger-border bg-danger-subtle text-danger-text ring-4 ring-danger/10",
  );
}

function verticalContentClass(status: StepItem["status"]): string {
  return twMerge(
    "flex-1 min-w-0 space-y-0.5 transition-[background-color,border-color,box-shadow] duration-motion-normal ease-motion-out motion-reduce:transition-none",
    status === "active" && [
      "rounded-lg border border-primary-border/70 bg-primary-subtle/50 shadow-xs",
      sz.value.activeCard,
    ],
  );
}

function titleClass(status: StepItem["status"]): string {
  return twMerge(
    "transition-colors duration-motion-fast ease-motion-out motion-reduce:transition-none",
    sz.value.titleText,
    status === "pending" && "!text-ink-tertiary",
    status === "rejected" && "!text-danger-text",
  );
}

function captionOf(step: StepItem): string {
  return [step.description, step.timestamp].filter(Boolean).join(" · ");
}

function noteToneClass(tone: NonNullable<StepItem["noteTone"]>): string {
  if (tone === "success") return "bg-success-subtle border border-success-border text-success-text";
  if (tone === "danger") return "bg-danger-subtle border border-danger-border text-danger-text";
  return "bg-warning-subtle border border-warning-border text-warning-text";
}

function badgeClass(status: StepItem["status"]): string {
  return twMerge(
    "inline-flex items-center px-2 py-0.5 rounded-full text-overline",
    status === "completed" && "bg-success-subtle text-success-text",
    status === "active" && "bg-surface text-primary-text border border-primary-border",
    status === "pending" && "bg-muted text-ink-tertiary",
    status === "rejected" && "bg-danger-subtle text-danger-text",
  );
}

function isConnectorFilled(step: StepItem): boolean {
  return step.status === "completed";
}
</script>
