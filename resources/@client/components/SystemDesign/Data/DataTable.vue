<template>
  <div class="bg-surface shadow-sm border border-line rounded-xl overflow-visible">
    <div v-if="showToolbar" class="bg-surface rounded-t-xl"
      :class="$slots.tabs ? tabsRowClass : 'p-4 border-line border-b'">
      <DataTableToolbar :search="search" :search-placeholder="searchPlaceholder" :search-label="searchLabel"
        :compact-search="compactSearch" :active-filter-count="activeFilterCount"
        :show-filters="$slots.filters ? true : false" embedded @update:search="$emit('update:search', $event)">
        <template v-if="$slots.tabs" #tabs>
          <slot name="tabs" />
        </template>

        <template #filters="{ close }">
          <slot name="filters" :close="close" />
        </template>

        <template v-if="$slots.actions || $slots.action || showSwitch()" #actions>
          <div v-if="showSwitch()" class="inline-flex bg-surface p-0.5 border border-line rounded-md" role="group"
            aria-label="Format tampilan">
            <button v-for="option in VIEW_OPTIONS" :key="option.value" type="button"
              :aria-pressed="resolvedView() === option.value" :aria-label="option.label" :title="option.label"
              class="inline-flex justify-center items-center aria-pressed:bg-primary rounded w-8 h-8 text-ink-tertiary aria-pressed:!text-ink-on-solid hover:text-ink-secondary transition"
              @click="selectView(option.value)">
              <Lucide :icon="option.icon" class="w-4 h-4" />
            </button>
          </div>
          <slot name="actions" />
          <slot name="action" />
        </template>
      </DataTableToolbar>
    </div>

    <div v-else-if="$slots.tabs" class="bg-surface rounded-t-xl" :class="tabsRowClass">
      <div class="z-10 relative min-w-0">
        <slot name="tabs" />
      </div>
    </div>

    <div v-if="!showToolbar && $slots.toolbar" class="bg-surface p-4 border-line border-b"
      :class="$slots.tabs ? '' : 'rounded-t-xl'">
      <slot name="toolbar" />
    </div>

    <div class="relative" :class="[showFooter && total > 0 ? '' : 'rounded-b-xl', isGrid() ? '' : 'overflow-x-auto']">
      <div v-if="refreshing" class="top-0 z-10 absolute inset-x-0 bg-primary-subtle h-0.5 overflow-hidden"
        role="progressbar" :aria-label="loadingText">
        <div class="data-table-progress bg-primary w-2/5 h-full" />
      </div>

      <div v-if="isGrid()" :aria-busy="loading">
        <div v-if="loading && empty" :class="gridClass" role="status" :aria-label="loadingText">
          <slot name="loading">
            <div v-for="n in skeletonCount" :key="n"
              class="flex flex-col gap-3 bg-surface shadow-xs p-4 border border-line rounded-lg motion-safe:animate-pulse"
              aria-hidden="true">
              <div class="bg-muted rounded-sm w-2/3 h-4" />
              <div class="gap-x-4 gap-y-3 grid grid-cols-2">
                <div class="bg-subtle rounded-sm h-8" />
                <div class="bg-subtle rounded-sm h-8" />
                <div class="bg-subtle rounded-sm h-8" />
                <div class="bg-subtle rounded-sm h-8" />
              </div>
              <div class="bg-subtle rounded-md h-10" />
            </div>
            <span class="sr-only">{{ loadingText }}</span>
          </slot>
        </div>

        <div v-else-if="empty" class="px-4 py-14 text-center">
          <slot name="empty">
            <div class="flex flex-col items-center gap-3">
              <div class="flex justify-center items-center bg-subtle rounded-full w-14 h-14 text-ink-tertiary">
                <Lucide icon="Inbox" class="w-7 h-7" />
              </div>
              <div class="text-body-strong">{{ emptyTitle }}</div>
              <div class="text-body">{{ emptyDescription }}</div>
            </div>
          </slot>
        </div>

        <div v-else :class="[gridClass, refreshing ? 'pointer-events-none opacity-50' : '']">
          <slot name="cards" />
        </div>
      </div>

      <Table v-else :bordered="borders === 'grid'" :aria-busy="loading" :style="{ minWidth }"
        :class="BORDER_CLASS[borders]"
        class="data-table-list w-full table-fixed border-collapse [&>tbody>tr>td]:break-words [&>tbody>tr:hover]:!bg-transparent [&>tbody>tr:not(:has(>td[colspan])):hover>td]:[background-image:linear-gradient(rgb(var(--color-primary)/0.012),rgb(var(--color-primary)/0.012))]">
        <Table.Thead class="bg-subtle [&_th]:font-semibold text-overline">
          <Table.Tr v-if="$slots['head-group']">
            <Table.Th v-if="numbered" rowspan="2" class="w-14 text-center align-middle whitespace-nowrap">No</Table.Th>
            <slot name="head-group" />
          </Table.Tr>

          <Table.Tr>
            <Table.Th v-if="numbered && !$slots['head-group']" class="w-14 text-center whitespace-nowrap">No</Table.Th>
            <slot name="head" />
          </Table.Tr>
        </Table.Thead>

        <Table.Tbody class="transition-opacity duration-150"
          :class="refreshing ? 'pointer-events-none opacity-50' : ''">
          <Table.Tr v-if="loading && empty">
            <Table.Td :colspan="colspan" class="py-14 text-center">
              <slot name="loading">
                <div class="flex flex-col items-center gap-3">
                  <LoadingIcon icon="three-dots" class="w-8 h-8" />
                  <span class="text-body">{{ loadingText }}</span>
                </div>
              </slot>
            </Table.Td>
          </Table.Tr>

          <Table.Tr v-else-if="empty">
            <Table.Td :colspan="colspan" class="py-14 text-center">
              <slot name="empty">
                <div class="flex flex-col items-center gap-3">
                  <div class="flex justify-center items-center rounded-full w-14 h-14">
                    <Lucide icon="Inbox" class="w-7 h-7" />
                  </div>

                  <div class="text-body-strong">
                    {{ emptyTitle }}
                  </div>

                  <div class="text-body">
                    {{ emptyDescription }}
                  </div>
                </div>
              </slot>
            </Table.Td>
          </Table.Tr>

          <slot v-else name="body" />
        </Table.Tbody>
      </Table>
    </div>

    <div v-if="showFooter && total > 0"
      class="flex sm:flex-row flex-col sm:justify-between sm:items-center gap-3 bg-subtle px-4 py-3 border-line border-t rounded-b-xl text-body">
      <div class="max-sm:text-center">
        <slot name="footer-summary" :start="startRecord" :end="endRecord" :total="total">
          <template v-if="!paginated">
            Total
            <span class="num-sm">
              {{ total }}
            </span>
            data
          </template>
          <template v-else>
            Menampilkan
            <span class="num-sm">
              {{ startRecord }}
            </span>
            -
            <span class="num-sm">
              {{ endRecord }}
            </span>
            dari total
            <span class="num-sm">
              {{ total }}
            </span>
            data
          </template>
        </slot>
      </div>

      <div v-if="paginated" class="flex flex-wrap justify-between sm:justify-end items-center gap-3">
        <div class="flex items-center gap-2">
          <label :for="perPageSelectId" class="text-caption">{{ perPageCaption }}</label>
          <FormSelect :id="perPageSelectId" :model-value="perPage" :aria-label="perPageLabel"
            class="py-0 w-16 h-[38px] max-md:!h-11 !box" @update:model-value="$emit('update:perPage', Number($event))">
            <option v-for="option in perPageOptions" :key="option" :value="option">{{ option }}</option>
          </FormSelect>
        </div>

        <div class="flex items-center gap-2 max-md:gap-3" role="group" :aria-labelledby="paginationLabelId">
          <span :id="paginationLabelId" class="sr-only">
            {{ paginationLabel }}
          </span>

          <button type="button" aria-label="Halaman sebelumnya" :disabled="currentPage <= 1"
            class="inline-flex justify-center items-center bg-surface hover:bg-subtle disabled:opacity-40 shadow-sm border border-line rounded-md w-[38px] max-md:w-11 h-[38px] max-md:h-11 text-ink-secondary transition disabled:cursor-not-allowed"
            @click="$emit('page-change', currentPage - 1)">
            <Lucide icon="ChevronLeft" class="w-4 h-4" />
          </button>

          <div class="min-w-[48px] text-center num-sm">
            <span class="!text-ink">
              {{ currentPage }}
            </span>
            /
            <span>{{ totalPages }}</span>
          </div>

          <button type="button" aria-label="Halaman berikutnya" :disabled="currentPage >= totalPages"
            class="inline-flex justify-center items-center bg-surface hover:bg-subtle disabled:opacity-40 shadow-sm border border-line rounded-md w-[38px] max-md:w-11 h-[38px] max-md:h-11 text-ink-secondary transition disabled:cursor-not-allowed"
            @click="$emit('page-change', currentPage + 1)">
            <Lucide icon="ChevronRight" class="w-4 h-4" />
          </button>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup lang="ts">
import { computed, provide, ref, useId, useSlots } from 'vue';
import { useRoute } from 'vue-router';

import Table from '@/components/Base/Table';
import { FormSelect } from '@/components/Base/Form';
import Lucide from '@/components/Base/Lucide';
import LoadingIcon from '@/components/Base/LoadingIcon';
import DataTableToolbar from '@/components/SystemDesign/Page/DataTableToolbar.vue';
import { useViewport } from '@/composables/useViewport';
import { DATA_TABLE_NUMBER_START } from './dataTableNumber';

export type DataTableView = 'list' | 'grid';

const VIEW_OPTIONS: { value: DataTableView; label: string; icon: 'List' | 'LayoutGrid' }[] = [
  { value: 'list', label: 'Tampilan daftar', icon: 'List' },
  { value: 'grid', label: 'Tampilan kartu', icon: 'LayoutGrid' },
];

export type DataTableBorders = 'grid' | 'rows' | 'columns' | 'header' | 'none';

const BORDER_CLASS: Record<DataTableBorders, string> = {
  grid: '',
  rows: '',
  columns: '[&_td]:border-b-0 [&_td]:border-x [&_th]:border-x',
  header: '[&_td]:border-b-0',
  none: '[&_td]:border-b-0 [&_th]:border-b-0',
};

const props = withDefaults(
  defineProps<{
    loading?: boolean;
    empty?: boolean;
    colspan: number;
    loadingText?: string;
    emptyTitle?: string;
    emptyDescription?: string;
    total?: number;
    currentPage?: number;
    perPage?: number;
    showFooter?: boolean;
    paginated?: boolean;
    showToolbar?: boolean;
    search?: string;
    totalPages?: number;
    searchPlaceholder?: string;
    searchLabel?: string;
    compactSearch?: boolean;
    perPageLabel?: string;
    perPageOptions?: number[];
    perPageCaption?: string;
    paginationLabel?: string;
    activeFilterCount?: number;
    minWidth?: string;
    view?: DataTableView;
    showViewSwitch?: boolean;
    numbered?: boolean;
    borders?: DataTableBorders;
  }>(),
  {
    loading: true,
    empty: false,
    loadingText: 'Memuat data...',
    emptyTitle: 'Data tidak ditemukan',
    emptyDescription: 'Belum ada data untuk ditampilkan.',
    total: 0,
    currentPage: 1,
    perPage: 10,
    paginated: true,
    showToolbar: false,
    search: '',
    totalPages: 1,
    searchPlaceholder: 'Search...',
    searchLabel: 'Cari',
    perPageLabel: 'Per Page',
    perPageOptions: () => [5, 10, 25, 50],
    perPageCaption: 'Baris',
    paginationLabel: 'Halaman',
    activeFilterCount: 0,
    minWidth: '720px',
    view: undefined,
    showViewSwitch: false,
    borders: 'grid',
  },
);

const emit = defineEmits<{
  (e: 'update:view', value: DataTableView): void;
  (e: 'update:search', value: string): void;
  (e: 'update:perPage', value: number): void;
  (e: 'page-change', page: number): void;
}>();

const tabsRowClass =
  "relative px-4 after:absolute after:inset-x-0 after:bottom-0 after:h-px after:bg-line after:content-['']";

const slots = useSlots();
const route = useRoute();
const { isPhone } = useViewport();

const hasCards = () => !!slots.cards;
const showSwitch = () => props.showViewSwitch && hasCards();
const storageKey = `data-table:view:${String(route?.name ?? 'default')}`;

const readStoredView = (): DataTableView | null => {
  if (!props.showViewSwitch) return null;

  const stored = localStorage.getItem(storageKey);

  return stored === 'list' || stored === 'grid' ? stored : null;
};

const chosenView = ref<DataTableView | null>(readStoredView());

const resolvedView = (): DataTableView => {
  if (!hasCards()) return 'list';

  return props.view ?? chosenView.value ?? (isPhone.value ? 'grid' : 'list');
};

const isGrid = () => resolvedView() === 'grid';

const gridClass = 'grid grid-cols-1 gap-3 p-3 transition-opacity duration-150 md:grid-cols-2 md:gap-4 md:p-4 xl:grid-cols-3';
const skeletonCount = computed(() => Math.min(Math.max(props.perPage, 1), 6));

const selectView = (value: DataTableView) => {
  chosenView.value = value;
  localStorage.setItem(storageKey, value);
  emit('update:view', value);
};

const perPageSelectId = useId();
const paginationLabelId = useId();

const refreshing = computed(() => props.loading && !props.empty);

provide(
  DATA_TABLE_NUMBER_START,
  computed(() => (props.paginated ? (props.currentPage - 1) * props.perPage : 0)),
);

const startRecord = computed(() => {
  if (!props.total) return 0;

  return (props.currentPage - 1) * props.perPage + 1;
});

const endRecord = computed(() => {
  if (!props.total) return 0;

  return Math.min(
    props.currentPage * props.perPage,
    props.total,
  );
});
</script>

<style scoped>
@keyframes data-table-progress {
  from {
    transform: translateX(-100%);
  }

  to {
    transform: translateX(250%);
  }
}

.data-table-progress {
  animation: data-table-progress 1s ease-in-out infinite;
}

.data-table-list :deep(.col-nomor) {
  position: sticky;
  left: 0;
  z-index: var(--z-sticky);
  background-color: rgb(var(--c-surface));
}

.data-table-list :deep(.col-action) {
  position: sticky;
  right: 0;
  z-index: var(--z-sticky);
  background-color: rgb(var(--c-surface));
}

.data-table-list :deep(thead .col-nomor),
.data-table-list :deep(thead .col-action) {
  background-color: rgb(var(--c-subtle));
}

@media (min-width: 768px) and (max-width: 1023.98px) {
  .data-table-list :deep(.col-secondary) {
    display: none;
  }
}

@media (prefers-reduced-motion: reduce) {
  .data-table-progress {
    animation: none;
    width: 100%;
  }
}
</style>
