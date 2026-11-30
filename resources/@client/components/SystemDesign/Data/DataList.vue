<template>
  <div class="bg-white shadow-sm border border-slate-200 rounded-xl overflow-visible">
    <div v-if="showToolbar"
      class="bg-white rounded-t-xl"
      :class="$slots.tabs ? tabsRowClass : 'p-4 border-slate-200 border-b'">
      <DataListToolbar :search="search" :search-placeholder="searchPlaceholder" :search-label="searchLabel"
        :compact-search="compactSearch" :active-filter-count="activeFilterCount" :show-filters="$slots.filters ? true : false" embedded
        @update:search="$emit('update:search', $event)">
        <template v-if="$slots.tabs" #tabs>
          <slot name="tabs" />
        </template>

        <template #filters="{ close }">
          <slot name="filters" :close="close" />
        </template>

        <template v-if="$slots.actions || $slots.action" #actions>
          <slot name="actions" />
          <slot name="action" />
        </template>
      </DataListToolbar>
    </div>

    <div v-else-if="$slots.tabs" class="bg-white rounded-t-xl" :class="tabsRowClass">
      <div class="z-10 relative min-w-0">
        <slot name="tabs" />
      </div>
    </div>

    <div v-if="!showToolbar && $slots.toolbar" class="bg-white p-4 border-slate-200 border-b"
      :class="$slots.tabs ? '' : 'rounded-t-xl'">
      <slot name="toolbar" />
    </div>

    <div class="relative overflow-x-auto" :class="showFooter && total > 0 ? '' : 'rounded-b-xl'">
      <div v-if="refreshing" class="top-0 z-10 absolute inset-x-0 bg-primary/15 h-0.5 overflow-hidden"
        role="progressbar" :aria-label="loadingText">
        <div class="bg-primary w-2/5 h-full data-list-progress" />
      </div>

      <Table bordered :aria-busy="loading" :style="{ minWidth }"
        class="w-full table-fixed border-collapse [&>tbody>tr>td]:break-words [&>tbody>tr:hover]:!bg-transparent [&>tbody>tr:not(:has(>td[colspan])):hover>td]:[background-image:linear-gradient(rgb(var(--color-primary)/0.012),rgb(var(--color-primary)/0.012))]">
        <Table.Thead class="bg-slate-50 text-form-label [&_th]:font-semibold">
          <Table.Tr v-if="$slots['head-group']">
            <slot name="head-group" />
          </Table.Tr>

          <Table.Tr>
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
      class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between bg-slate-50 px-4 py-3 border-slate-200 border-t rounded-b-xl text-body">
      <div>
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

      <div v-if="paginated" class="flex flex-wrap items-center gap-3">
        <div class="flex items-center gap-2">
          <label :for="perPageSelectId" class="text-caption">{{ perPageCaption }}</label>
          <FormSelect :id="perPageSelectId" :model-value="perPage" :aria-label="perPageLabel"
            class="h-[38px] w-16 py-0 !box"
            @update:model-value="$emit('update:perPage', Number($event))">
            <option v-for="option in perPageOptions" :key="option" :value="option">{{ option }}</option>
          </FormSelect>
        </div>

        <div class="flex items-center gap-2" role="group" :aria-labelledby="paginationLabelId">
          <span :id="paginationLabelId" class="sr-only">
            {{ paginationLabel }}
          </span>

          <button type="button" :disabled="currentPage <= 1"
            class="inline-flex h-[38px] w-[38px] items-center justify-center rounded-md border border-slate-200 bg-white text-slate-600 shadow-sm transition hover:bg-slate-50 disabled:cursor-not-allowed disabled:opacity-40"
            @click="$emit('page-change', currentPage - 1)">
            <Lucide icon="ChevronLeft" class="h-4 w-4" />
          </button>

          <div class="num-sm min-w-[48px] text-center">
            <span class="!text-slate-800">
              {{ currentPage }}
            </span>
            /
            <span>{{ totalPages }}</span>
          </div>

          <button type="button" :disabled="currentPage >= totalPages"
            class="inline-flex h-[38px] w-[38px] items-center justify-center rounded-md border border-slate-200 bg-white text-slate-600 shadow-sm transition hover:bg-slate-50 disabled:cursor-not-allowed disabled:opacity-40"
            @click="$emit('page-change', currentPage + 1)">
            <Lucide icon="ChevronRight" class="h-4 w-4" />
          </button>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup lang="ts">
import { computed, useId } from 'vue';

import Table from '@/components/Base/Table';
import { FormSelect } from '@/components/Base/Form';
import Lucide from '@/components/Base/Lucide';
import LoadingIcon from '@/components/Base/LoadingIcon';
import DataListToolbar from '@/components/SystemDesign/Page/DataListToolbar.vue';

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
  },
);

defineEmits<{
  (e: 'update:search', value: string): void;
  (e: 'update:perPage', value: number): void;
  (e: 'page-change', page: number): void;
}>();

const tabsRowClass =
  "relative px-4 after:absolute after:inset-x-0 after:bottom-0 after:h-px after:bg-slate-200 after:content-['']";

const perPageSelectId = useId();
const paginationLabelId = useId();

const refreshing = computed(() => props.loading && !props.empty);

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
@keyframes data-list-progress {
  from {
    transform: translateX(-100%);
  }

  to {
    transform: translateX(250%);
  }
}

.data-list-progress {
  animation: data-list-progress 1s ease-in-out infinite;
}

@media (prefers-reduced-motion: reduce) {
  .data-list-progress {
    animation: none;
    width: 100%;
  }
}
</style>
