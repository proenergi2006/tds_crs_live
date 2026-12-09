<template>
  <div class="border border-slate-200 rounded-md overflow-x-auto">
    <table
      class="[&_td]:px-3 [&_th]:px-3 [&_td]:py-2.5 [&_th]:py-2 divide-y divide-slate-200 w-full [&_th]:font-semibold [&_th]:text-form-label"
      :style="tableStyle">
      <thead class="bg-slate-50">
        <slot name="head" />
      </thead>

      <tbody class="bg-white divide-y divide-slate-200" :class="hover ? HOVER_CLASS : ''">
        <slot />
      </tbody>

      <tfoot v-if="$slots.foot" class="bg-slate-50 border-slate-200 border-t">
        <slot name="foot" />
      </tfoot>
    </table>
  </div>
</template>

<script setup lang="ts">
import { computed } from 'vue'

const HOVER_CLASS =
  '[&>tr:not(:has(>td[colspan])):hover>td]:[background-image:linear-gradient(rgb(var(--color-primary)/0.012),rgb(var(--color-primary)/0.012))]'

const props = withDefaults(
  defineProps<{
    minWidth?: string;
    hover?: boolean;
  }>(),
  {
    minWidth: '',
    hover: true,
  },
)

const tableStyle = computed(() => (props.minWidth ? { minWidth: props.minWidth } : undefined))
</script>
