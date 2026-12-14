<template>
  <dl
    class="gap-px grid bg-muted overflow-hidden"
    :class="[
      direction === 'vertical' ? 'grid-cols-1' : 'grid-cols-1 md:[grid-template-columns:var(--info-grid-cols)]',
      flush ? 'border-t border-line' : 'shadow-sm border border-line rounded-xl max-md:border-0 max-md:shadow-none max-md:rounded-md',
    ]"
    :style="{ '--info-grid-cols': template }">
    <div v-for="item in items" :key="item.key" class="bg-surface px-5 py-3 min-w-0">
      <dt class="text-overline">{{ item.label }}</dt>
      <dd class="mt-0.5 min-w-0">
        <slot :name="`cell-${item.key}`" :item="item">
          <span class="block text-body-strong" :class="[item.nowrap ? 'whitespace-nowrap' : 'break-words', { 'font-mono': item.mono }]">
            {{ item.value || '-' }}
          </span>
        </slot>
      </dd>
      <dd v-if="item.caption" class="text-caption" :class="{ 'font-mono': item.captionMono }">{{ item.caption }}</dd>
    </div>
  </dl>
</template>

<script setup lang="ts">
import { computed } from 'vue'

interface InfoGridItem {
  key: string;
  label: string;
  value?: string | number | null;
  caption?: string | null;
  nowrap?: boolean;
  mono?: boolean;
  captionMono?: boolean;
}

const props = withDefaults(
  defineProps<{
    items: InfoGridItem[];
    direction?: 'horizontal' | 'vertical';
    columns?: string;
    flush?: boolean;
  }>(),
  {
    direction: 'horizontal',
    columns: undefined,
    flush: false,
  },
)

const template = computed<string>(
  () => props.columns ?? `repeat(${props.items.length}, minmax(0, 1fr))`,
)
</script>
