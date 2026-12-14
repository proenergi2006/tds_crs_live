<template>
  <div>
    <dl v-if="visibleRows.length" class="grid gap-x-6" :class="columns === 2 ? 'md:grid-cols-2' : ''">
      <div v-for="row in visibleRows" :key="row.index" class="grid grid-cols-1 items-baseline gap-x-3 gap-y-0.5 py-2 md:py-[5px] md:[grid-template-columns:var(--detail-label-width)_minmax(0,1fr)]"
        :style="{ '--detail-label-width': labelWidth }">
        <dt class="text-body !text-ink-tertiary">{{ row.item.label }}</dt>
        <dd class="text-body-strong min-w-0 break-words" :class="{ 'font-mono': row.item.mono }">
          <slot :name="`value-${row.item.key ?? row.index}`" :item="row.item" :index="row.index">
            <slot name="item" :item="row.item" :index="row.index">{{ row.item.value ?? '-' }}</slot>
          </slot>
        </dd>
      </div>
    </dl>

    <div v-if="emptyLabels.length" class="text-caption" :class="visibleRows.length ? 'mt-2 border-t border-dashed border-line pt-2' : ''">
      Belum diisi: {{ emptyLabels.join(', ') }}
    </div>
  </div>
</template>

<script setup lang="ts">
import { computed } from 'vue'

type DetailValue = string | number | null | undefined

interface DetailItem {
  key?: string;
  label: string;
  value?: DetailValue;
  empty?: boolean;
  mono?: boolean;
}

const props = withDefaults(
  defineProps<{
    items: DetailItem[];
    columns?: 1 | 2;
    labelWidth?: string;
    collapseEmpty?: boolean;
  }>(),
  {
    columns: 1,
    labelWidth: '132px',
    collapseEmpty: true,
  },
)

function isEmpty(item: DetailItem): boolean {
  if (item.empty !== undefined) return item.empty
  return item.value === null || item.value === undefined || item.value === '' || item.value === '-'
}

const rows = computed(() => props.items.map((item, index) => ({ item, index, empty: isEmpty(item) })))

const visibleRows = computed(() => (props.collapseEmpty ? rows.value.filter(row => !row.empty) : rows.value))

const emptyLabels = computed(() => (props.collapseEmpty ? rows.value.filter(row => row.empty).map(row => row.item.label) : []))
</script>
