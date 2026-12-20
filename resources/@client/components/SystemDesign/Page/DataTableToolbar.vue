<template>
  <div :class="embedded ? '' : 'mt-5 intro-y'">
    <div
      :class="
        embedded
          ? ''
          : [
              'relative mt-5 intro-y',
              'before:box before:absolute before:inset-x-3 before:mt-3 before:h-full before:bg-subtle before:content-[\'\']',
            ]
      "
    >
      <div :class="embedded ? '' : 'mb-6 rounded-lg box p-4'">
        <div
          class="flex flex-col"
          :class="$slots.tabs ? 'md:flex-row md:items-center' : 'gap-3 lg:flex-row lg:items-center'"
        >
          <div v-if="$slots.tabs" class="z-10 relative min-w-0">
            <slot name="tabs" />
          </div>

          <div
            class="flex flex-row flex-wrap items-center gap-3"
            :class="$slots.tabs ? 'shrink-0 my-[9px] md:ml-auto md:justify-end' : 'min-w-0 lg:flex-1 lg:justify-end'"
          >
            <div
              class="w-full max-md:!w-auto max-md:min-w-0 max-md:flex-1 max-md:basis-0"
              :class="
                $slots.tabs
                  ? compactSearch
                    ? 'sm:w-60'
                    : 'sm:w-80'
                  : compactSearch
                    ? 'sm:w-60 lg:mr-auto'
                    : 'sm:min-w-60 sm:flex-1'
              "
            >
              <FormInput
                :id="searchInputId"
                :model-value="search"
                :placeholder="searchPlaceholder"
                :aria-label="searchLabel"
                class="h-[38px] max-md:h-11 w-full py-0 pr-10 !shadow-none !rounded-md"
                @update:model-value="$emit('update:search', String($event))"
              >
                <template #icon>
                  <Lucide icon="Search" class="w-4 h-4" />
                </template>
              </FormInput>
            </div>

            <template v-if="showFilters && $slots.filters">
              <button
                v-if="isPhone"
                type="button"
                title="Filter"
                aria-label="Filter"
                :class="FILTER_BUTTON_CLASS"
                aria-haspopup="dialog"
                :aria-expanded="isSheetOpen"
                @click="isSheetOpen = true"
              >
                <Lucide icon="SlidersHorizontal" class="h-4 w-4" />
                <span v-if="activeFilterCount > 0" :class="FILTER_BADGE_CLASS">{{ activeFilterCount }}</span>
              </button>

              <Popover v-else class="inline-block" v-slot="{ close }">
                <Popover.Button
                  as="button"
                  type="button"
                  title="Filter"
                  aria-label="Filter"
                  :class="FILTER_BUTTON_CLASS"
                >
                  <Lucide icon="SlidersHorizontal" class="h-4 w-4" />
                  <span v-if="activeFilterCount > 0" :class="FILTER_BADGE_CLASS">{{ activeFilterCount }}</span>
                </Popover.Button>

                <Popover.Panel
                  placement="bottom-start"
                  class="z-50 mt-2 w-72 rounded-xl border border-line bg-raised p-2 shadow-lg"
                >
                  <p class="px-2 pt-1 pb-2 text-form-label text-ink-tertiary">Filter</p>
                  <slot name="filters" :close="close" />
                </Popover.Panel>
              </Popover>
            </template>

            <div v-if="$slots.actions" class="flex flex-wrap items-center gap-2 empty:hidden max-md:w-full">
              <slot name="actions" />
            </div>
          </div>
        </div>
      </div>
    </div>

    <Teleport to="body">
      <Transition
        enter-active-class="transition-opacity duration-300 motion-reduce:duration-75"
        leave-active-class="transition-opacity duration-200 motion-reduce:duration-75"
        enter-from-class="opacity-0"
        leave-to-class="opacity-0"
      >
        <div v-if="isPhone && isSheetOpen" class="fixed inset-0 z-modal bg-overlay" @click="closeSheet"></div>
      </Transition>

      <Transition
        enter-active-class="transition-transform duration-300 ease-out motion-reduce:duration-75"
        leave-active-class="transition-transform duration-200 ease-in motion-reduce:duration-75"
        enter-from-class="translate-y-full"
        leave-to-class="translate-y-full"
      >
        <section
          v-if="isPhone && isSheetOpen"
          ref="sheetRef"
          role="dialog"
          aria-modal="true"
          aria-label="Filter"
          class="fixed inset-x-0 bottom-0 z-modal flex max-h-[75dvh] flex-col rounded-t-xl border border-b-0 border-line-strong bg-surface pb-[env(safe-area-inset-bottom)] shadow-lg"
        >
          <div class="mx-auto mt-2 h-1 w-10 shrink-0 rounded-full bg-line-strong" aria-hidden="true"></div>
          <div class="flex shrink-0 items-center justify-between px-4 pt-3 pb-2">
            <p class="text-section-title">Filter</p>
            <button
              ref="closeButtonRef"
              type="button"
              aria-label="Tutup filter"
              class="inline-flex h-control-md max-md:h-10 items-center px-2.5 justify-center rounded-md text-ink-tertiary hover:bg-subtle focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-focus/20"
              @click="closeSheet"
            >
              <Lucide icon="X" class="h-5 w-5" />
            </button>
          </div>
          <div class="min-h-0 flex-1 overflow-y-auto px-4 pb-4">
            <slot name="filters" :close="closeSheet" />
          </div>
        </section>
      </Transition>
    </Teleport>
  </div>
</template>

<script setup lang="ts">
import { nextTick, onBeforeUnmount, ref, watch } from "vue";

import { FormInput } from "@/components/Base/Form";
import Popover from "@/components/Base/Headless/Popover";
import Lucide from "@/components/Base/Lucide";
import { useViewport } from "@/composables/useViewport";

const FILTER_BUTTON_CLASS =
  "text-body inline-flex h-[38px] max-md:h-11 items-center justify-center gap-2 rounded-md border border-line-input bg-surface px-3 transition hover:bg-subtle focus:outline-none focus-visible:border-focus/55 focus-visible:ring-2 focus-visible:ring-focus/20";

const FILTER_BADGE_CLASS =
  "num-micro inline-flex h-5 min-w-5 items-center justify-center rounded-full bg-primary px-1.5 !text-ink-on-solid";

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

defineEmits<{ (e: "update:search", value: string): void }>();

const searchInputId = "page-toolbar-search";

const { isPhone } = useViewport();

const FOCUSABLE_SELECTOR =
  'a[href], button:not([disabled]), input:not([disabled]), select:not([disabled]), textarea:not([disabled]), [tabindex]:not([tabindex="-1"])';

const isSheetOpen = ref(false);
const sheetRef = ref<HTMLElement | null>(null);
const closeButtonRef = ref<HTMLButtonElement | null>(null);

let triggerElement: HTMLElement | null = null;

function closeSheet() {
  isSheetOpen.value = false;
}

function trapFocus(event: KeyboardEvent) {
  const focusable = Array.from(sheetRef.value?.querySelectorAll<HTMLElement>(FOCUSABLE_SELECTOR) ?? []);
  if (focusable.length === 0) return;

  const first = focusable[0];
  const last = focusable[focusable.length - 1];
  const active = document.activeElement;

  if (event.shiftKey && (active === first || !sheetRef.value?.contains(active))) {
    event.preventDefault();
    last.focus();
  } else if (!event.shiftKey && (active === last || !sheetRef.value?.contains(active))) {
    event.preventDefault();
    first.focus();
  }
}

function onKeydown(event: KeyboardEvent) {
  if (event.key === "Escape") closeSheet();
  else if (event.key === "Tab") trapFocus(event);
}

watch(isSheetOpen, async (open) => {
  if (open) {
    triggerElement = document.activeElement instanceof HTMLElement ? document.activeElement : null;
    window.addEventListener("keydown", onKeydown);
    await nextTick();
    closeButtonRef.value?.focus();
  } else {
    window.removeEventListener("keydown", onKeydown);
    triggerElement?.focus();
    triggerElement = null;
  }
});

watch(isPhone, (phone) => {
  if (!phone) closeSheet();
});

onBeforeUnmount(() => window.removeEventListener("keydown", onKeydown));
</script>
