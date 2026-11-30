<template>
  <div :class="embedded ? '' : 'mt-5 intro-y'">
    <div :class="embedded
      ? ''
      : [
        'relative mt-5 intro-y',
        'before:box before:absolute before:inset-x-3 before:mt-3 before:h-full before:bg-slate-50 before:content-[\'\']',
      ]">
      <div :class="embedded ? '' : 'mb-6 rounded-lg box p-4'">
        <div class="flex flex-col"
          :class="$slots.tabs ? 'md:flex-row md:items-center' : 'gap-3 lg:flex-row lg:items-center'">
          <div v-if="$slots.tabs" class="z-10 relative min-w-0">
            <slot name="tabs" />
          </div>

          <div class="flex flex-col gap-3 sm:flex-row sm:flex-wrap sm:items-center"
            :class="$slots.tabs ? 'shrink-0 my-[9px] md:ml-auto md:justify-end' : 'min-w-0 lg:flex-1 lg:justify-end'">
            <div class="w-full"
              :class="$slots.tabs ? (compactSearch ? 'sm:w-60' : 'sm:w-80') : (compactSearch ? 'sm:w-60 lg:mr-auto' : 'sm:min-w-60 sm:flex-1')">
              <FormInput :id="searchInputId" :model-value="search" :placeholder="searchPlaceholder"
                :aria-label="searchLabel" class="h-[38px] w-full py-0 pr-10 !shadow-none !rounded-md"
                @update:model-value="$emit('update:search', String($event))">
                <template #icon>
                  <Lucide icon="Search" class="w-4 h-4" />
                </template>
              </FormInput>
            </div>

            <Popover v-if="showFilters && $slots.filters" class="inline-block" v-slot="{ close }">
              <Popover.Button as="button" type="button" title="Filter" aria-label="Filter"
                class="text-body inline-flex h-[38px] items-center justify-center gap-2 rounded-md border border-slate-200 bg-white px-3 transition hover:bg-slate-50 focus:ring-4 focus:ring-primary focus:ring-opacity-20 focus-visible:outline-none">
                <Lucide icon="SlidersHorizontal" class="h-4 w-4" />
                <span v-if="activeFilterCount > 0"
                  class="num-micro inline-flex h-5 min-w-5 items-center justify-center rounded-full bg-primary px-1.5 !text-white">
                  {{ activeFilterCount }}
                </span>
                <Lucide icon="ChevronDown" class="h-4 w-4" />
              </Popover.Button>

              <Popover.Panel placement="bottom-start"
                class="z-50 mt-2 w-72 rounded-xl border border-slate-200 bg-white p-2 shadow-lg">
                <p class="px-2 pt-1 pb-2 text-form-label text-slate-500">Filter</p>
                <slot name="filters" :close="close" />
              </Popover.Panel>
            </Popover>

            <div v-if="$slots.actions" class="flex flex-wrap items-center gap-2 empty:hidden">
              <slot name="actions" />
            </div>
          </div>
        </div>

      </div>
    </div>
  </div>
</template>

<script setup lang="ts">
import { FormInput } from "@/components/Base/Form";
import Popover from "@/components/Base/Headless/Popover";
import Lucide from "@/components/Base/Lucide";

withDefaults(
  defineProps<{
    search: string;
    searchPlaceholder?: string;
    searchLabel?: string;
    activeFilterCount?: number;
    embedded?: boolean;
    showFilters?: boolean;
    compactSearch?: boolean;
  }>(),
  {
    searchPlaceholder: "Search...",
    searchLabel: "Cari",
    activeFilterCount: 0,
    embedded: false,
    showFilters: true,
    compactSearch: false,
  },
);

defineEmits<{
  (e: "update:search", value: string): void;
}>();

const searchInputId = "page-toolbar-search";
</script>
