<template>
  <div
    class="my-[9px] flex h-[38px] w-fit min-w-0 max-w-full items-center gap-1 overflow-x-auto rounded-full border border-slate-200 bg-slate-100 p-[3px] scrollbar-hidden [scrollbar-width:none]">
    <button v-for="tab in tabs" :key="tab.value" type="button" :aria-pressed="tab.value === modelValue"
      :class="tabClass(tab.value === modelValue)" @click="$emit('update:modelValue', tab.value)">
      <span :data-label="tab.label"
        class="inline-flex flex-col items-center after:invisible after:h-0 after:overflow-hidden after:font-semibold after:content-[attr(data-label)]">{{ tab.label }}</span>
      <span v-if="tab.count !== undefined" :class="badgeClass(tab.value === modelValue)">{{ tab.count }}</span>
    </button>
  </div>
</template>

<script setup lang="ts" generic="T extends string">
import { twMerge } from "@/utils/tw-merge";

defineProps<{
  modelValue: T;
  tabs: { value: T; label: string; count?: number }[];
}>();

defineEmits<{
  (e: "update:modelValue", value: T): void;
}>();

function tabClass(isActive: boolean): string {
  return twMerge(
    "inline-flex h-[30px] shrink-0 items-center gap-2 whitespace-nowrap rounded-full px-4 normal-case transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-primary/30",
    isActive
      ? "bg-theme-1 text-caption font-semibold !text-white"
      : "text-caption text-slate-500 hover:bg-white/70 hover:text-slate-700",
  );
}

function badgeClass(isActive: boolean): string {
  return twMerge(
    "num-micro inline-flex h-5 min-w-5 items-center justify-center rounded-full px-1.5",
    isActive ? "bg-white/20 !text-white" : "bg-slate-200/70 !text-slate-500",
  );
}
</script>
