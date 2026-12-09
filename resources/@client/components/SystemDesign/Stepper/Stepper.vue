<template>
  <ol v-if="direction === 'vertical'" class="m-0 p-0 list-none">
    <li v-for="(step, index) in steps" :key="index" class="relative flex"
      :class="[sz.gap, index < steps.length - 1 && sz.stepGap]"
      :aria-current="step.status === 'active' ? 'step' : undefined">
      <span v-if="index < steps.length - 1" class="bottom-0.5 absolute bg-slate-200 w-px"
        :class="[sz.lineTop, sz.lineLeft]" aria-hidden="true" />

      <span :class="twMerge(markerClass(step.status, sz.marker), step.milestone && 'ring-4 ring-success/20')">
        <Lucide v-if="step.icon" :icon="step.icon" :class="sz.iconInner" />
        <Lucide v-else-if="step.status === 'completed'" icon="Check" :class="sz.iconInner" />
        <Lucide v-else-if="step.status === 'rejected'" icon="X" :class="sz.iconInner" />
        <template v-else>{{ index + 1 }}</template>
      </span>

      <div class="space-y-0.5 min-w-0">
        <p v-if="showLabel" class="text-overline">{{ getStepLabel(step, index) }}</p>

        <div class="flex flex-wrap items-center gap-2">
          <p :class="twMerge(titleClass(step.status), step.milestone && '!text-success')">{{ step.title }}</p>
          <span v-if="showStatusBadge" :class="badgeClass(step.status)">{{ getStatusText(step) }}</span>
        </div>

        <p v-if="captionOf(step)" :class="sz.descText">{{ captionOf(step) }}</p>

        <p v-if="step.note"
          :class="step.noteTone
            ? twMerge('mt-1 px-2.5 py-1.5 rounded-md break-words whitespace-pre-line', sz.noteText, noteToneClass(step.noteTone))
            : twMerge('bg-slate-50 mt-1 px-2.5 py-1.5 border-slate-300 border-l-[3px] rounded-r-md break-words whitespace-pre-line', sz.noteText, step.milestone && 'border-success bg-success/10 font-semibold')">
          {{ step.note }}
        </p>
      </div>
    </li>
  </ol>

  <div v-else class="flex items-start w-full">
    <div v-for="(step, index) in steps" :key="index" class="flex flex-col flex-1 items-center min-w-0"
      :aria-current="step.status === 'active' ? 'step' : undefined">
      <div class="flex items-center w-full">
        <div v-if="index > 0" class="flex-1 h-px"
          :class="isConnectorFilled(steps[index - 1]) ? 'bg-success' : 'bg-slate-200'" />
        <div v-else class="flex-1" />

        <span class="flex shrink-0" :class="hasPopover(step) ? 'cursor-help' : ''"
          :data-tooltip="hasPopover(step) ? popoverKey(index) : undefined" :tabindex="hasPopover(step) ? 0 : undefined">
        <component :is="step.tooltip ? Tippy : 'div'" :key="step.tooltip ?? 'plain'"
          v-bind="step.tooltip ? { content: step.tooltip, as: 'div' } : {}" class="flex shrink-0">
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

        <div v-if="index < steps.length - 1" class="flex-1 h-px"
          :class="isConnectorFilled(step) ? 'bg-success' : 'bg-slate-200'" />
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
import { computed, useSlots } from 'vue';
import { twMerge } from "@/utils/tw-merge";
import Lucide, { type Icon } from '@/components/Base/Lucide/Lucide.vue';
import Tippy from '@/components/Base/Tippy';
import TippyContent from '@/components/Base/TippyContent';

export interface StepItem {
  title: string;
  description?: string;
  note?: string;
  noteTone?: 'success' | 'danger' | 'warning';
  milestone?: boolean;
  status: 'completed' | 'active' | 'pending' | 'rejected';
  icon?: Icon;
  label?: string;
  statusText?: string;
  timestamp?: string;
  tooltip?: string;
}

interface StepperProps {
  steps: StepItem[];
  direction?: 'vertical' | 'horizontal';
  size?: 'sm' | 'md' | 'lg';
  showStatusBadge?: boolean;
  showLabel?: boolean;
}

const props = withDefaults(defineProps<StepperProps>(), {
  direction: 'vertical',
  size: 'md',
  showStatusBadge: false,
  showLabel: false,
});

const sz = computed(() => {
  const configs = {
    sm: {
      marker: 'h-5 w-5 text-[10px]',
      iconInner: 'h-3 w-3',
      gap: 'gap-2.5',
      stepGap: 'pb-3',
      lineTop: 'top-[22px]',
      lineLeft: 'left-[9px]',
      titleText: 'text-[13px] font-semibold',
      descText: 'text-[11px] text-slate-500',
      noteText: 'text-xs',
    },
    md: {
      marker: 'h-[22px] w-[22px] text-xs',
      iconInner: 'h-3 w-3',
      gap: 'gap-3',
      stepGap: 'pb-3.5',
      lineTop: 'top-[26px]',
      lineLeft: 'left-[10px]',
      titleText: 'text-body-strong',
      descText: 'text-caption',
      noteText: 'text-body',
    },
    lg: {
      marker: 'h-7 w-7 text-sm',
      iconInner: 'h-4 w-4',
      gap: 'gap-4',
      stepGap: 'pb-5',
      lineTop: 'top-[32px]',
      lineLeft: 'left-[13px]',
      titleText: 'text-base font-semibold',
      descText: 'text-sm text-slate-500',
      noteText: 'text-body',
    },
  } as const;

  return configs[props.size];
});

const slots = useSlots();
const popoverId = `stepper-${Math.random().toString(36).slice(2, 9)}`;
const POPOVER_OPTIONS = { placement: 'bottom', interactive: true, trigger: 'mouseenter focus', maxWidth: 'none' } as const;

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
  if (step.status === 'completed') return 'DONE';
  if (step.status === 'active') return 'MENUNGGU';
  if (step.status === 'rejected') return 'DITOLAK';
  return 'PENDING';
}

function markerClass(status: StepItem['status'], markerSize: string): string {
  return twMerge(
    'z-[1] relative flex justify-center items-center rounded-full shrink-0',
    markerSize,
    status === 'completed' && 'bg-success text-white',
    status === 'active' && 'border-2 border-success bg-white text-success',
    status === 'pending' && 'bg-slate-100 text-slate-500',
    status === 'rejected' && 'bg-danger/10 text-danger',
  );
}

function titleClass(status: StepItem['status']): string {
  return twMerge(
    sz.value.titleText,
    status === 'pending' && '!text-slate-500',
    status === 'rejected' && '!text-danger',
  );
}

function captionOf(step: StepItem): string {
  return [step.description, step.timestamp].filter(Boolean).join(' · ');
}

function noteToneClass(tone: NonNullable<StepItem['noteTone']>): string {
  if (tone === 'success') return 'bg-emerald-50 border border-emerald-200 text-emerald-800';
  if (tone === 'danger') return 'bg-rose-50 border border-rose-200 text-rose-800';
  return 'bg-amber-50 border border-amber-200 text-amber-800';
}

function badgeClass(status: StepItem['status']): string {
  return twMerge(
    'inline-flex items-center px-2 py-0.5 rounded font-semibold text-[10px] uppercase tracking-wide',
    status === 'completed' && 'bg-success/10 text-success',
    status === 'active' && 'bg-pending/10 text-pending',
    status === 'pending' && 'bg-slate-100 text-slate-500',
    status === 'rejected' && 'bg-danger/10 text-danger',
  );
}

function isConnectorFilled(step: StepItem): boolean {
  return step.status === 'completed';
}
</script>
