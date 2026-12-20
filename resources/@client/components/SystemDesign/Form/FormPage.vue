<template>
  <div class="page-content-wrapper">
    <form
      class="intro-x flex flex-col gap-4"
      @submit.prevent="handleSubmit"
      @keydown="handleKeydown"
      @input="markDirty"
      @change="markDirty"
    >
      <div class="flex flex-col gap-4 lg:flex-row lg:items-start lg:justify-between">
        <div>
          <h2 class="text-screen-title">
            {{ title }}
          </h2>

          <p v-if="description" class="text-body-lg mt-1">
            {{ description }}
          </p>
        </div>

        <div v-if="$slots.action">
          <slot name="action" />
        </div>
      </div>

      <div
        v-if="!useSidebarLayout"
        :class="[useBoxedSurface ? 'box overflow-hidden p-0 max-md:!overflow-visible' : '', sizeClass]"
      >
        <template v-if="useBoxedSurface">
          <div v-if="$slots.header" class="border-b border-line px-6 py-5">
            <slot name="header" />
          </div>

          <div class="px-6 py-5">
            <Transition name="field-error">
              <div
                v-if="error"
                class="mb-4 whitespace-pre-line rounded-lg border border-danger-border bg-danger-subtle px-4 py-3 text-body !text-danger-text"
              >
                {{ error }}
              </div>
            </Transition>

            <slot />
          </div>

          <div
            v-if="showFooter && useBottomFooter"
            :class="[
              'flex flex-col-reverse gap-2 border-t border-line px-6 py-4 sm:flex-row sm:justify-end',
              phoneStickyFooterClass,
            ]"
          >
            <slot name="footer">
              <Button
                type="button"
                variant="outline-secondary"
                class="inline-flex items-center justify-center gap-2 max-md:min-h-10"
                :disabled="loading || disableCancel"
                @click="handleCancel"
              >
                <Lucide :icon="cancelIcon" class="h-4 w-4" />
                {{ cancelText }}
              </Button>

              <Button
                type="submit"
                variant="primary"
                class="inline-flex items-center justify-center gap-2 max-md:min-h-10"
                :disabled="loading || disableSubmit"
              >
                <Lucide v-if="loading" icon="Loader2" class="h-4 w-4 animate-spin" />
                <Lucide v-else :icon="submitIcon" class="h-4 w-4" />
                {{ submitText }}
              </Button>
            </slot>
          </div>
        </template>

        <template v-else>
          <div v-if="$slots.header" class="mb-5">
            <slot name="header" />
          </div>

          <Transition name="field-error">
            <div
              v-if="error"
              class="mb-4 whitespace-pre-line rounded-lg border border-danger-border bg-danger-subtle px-4 py-3 text-body !text-danger-text"
            >
              {{ error }}
            </div>
          </Transition>

          <slot />

          <div
            v-if="showFooter && useBottomFooter"
            :class="[
              'mt-6 flex flex-col-reverse gap-2 rounded-lg bg-surface p-4 shadow-sm sm:flex-row sm:justify-end',
              phoneStickyFooterClass,
            ]"
          >
            <slot name="footer">
              <Button
                type="button"
                variant="outline-secondary"
                class="inline-flex items-center justify-center gap-2 max-md:min-h-10"
                :disabled="loading || disableCancel"
                @click="handleCancel"
              >
                <Lucide :icon="cancelIcon" class="h-4 w-4" />
                {{ cancelText }}
              </Button>

              <Button
                type="submit"
                variant="primary"
                class="inline-flex items-center justify-center gap-2 max-md:min-h-10"
                :disabled="loading || disableSubmit"
              >
                <Lucide v-if="loading" icon="Loader2" class="h-4 w-4 animate-spin" />
                <Lucide v-else :icon="submitIcon" class="h-4 w-4" />
                {{ submitText }}
              </Button>
            </slot>
          </div>
        </template>
      </div>

      <SidebarLayout v-else :class="sizeClass" :width="sidebarWidth" :show-sidebar="showSidebar">
        <template #default>
          <template v-if="useBoxedSurface">
            <div class="box overflow-hidden p-0 max-md:!overflow-visible">
              <div v-if="$slots.header" class="border-b border-line px-6 py-5">
                <slot name="header" />
              </div>

              <div class="px-6 py-5">
                <Transition name="field-error">
                  <div
                    v-if="error"
                    class="mb-4 whitespace-pre-line rounded-lg border border-danger-border bg-danger-subtle px-4 py-3 text-body !text-danger-text"
                  >
                    {{ error }}
                  </div>
                </Transition>

                <slot />
              </div>

              <div
                v-if="showFooter && useBottomFooter"
                :class="[
                  'flex flex-col-reverse gap-2 border-t border-line px-6 py-4 sm:flex-row sm:justify-end',
                  phoneStickyFooterClass,
                ]"
              >
                <slot name="footer">
                  <Button
                    type="button"
                    variant="outline-secondary"
                    class="inline-flex items-center justify-center gap-2 max-md:min-h-10"
                    :disabled="loading || disableCancel"
                    @click="handleCancel"
                  >
                    <Lucide :icon="cancelIcon" class="h-4 w-4" />
                    {{ cancelText }}
                  </Button>

                  <Button
                    type="submit"
                    variant="primary"
                    class="inline-flex items-center justify-center gap-2 max-md:min-h-10"
                    :disabled="loading || disableSubmit"
                  >
                    <Lucide v-if="loading" icon="Loader2" class="h-4 w-4 animate-spin" />
                    <Lucide v-else :icon="submitIcon" class="h-4 w-4" />
                    {{ submitText }}
                  </Button>
                </slot>
              </div>
            </div>
          </template>

          <template v-else>
            <div v-if="$slots.header">
              <slot name="header" />
            </div>

            <Transition name="field-error">
              <div
                v-if="error"
                class="whitespace-pre-line rounded-lg border border-danger-border bg-danger-subtle px-4 py-3 text-body !text-danger-text"
              >
                {{ error }}
              </div>
            </Transition>

            <slot />

            <div
              v-if="showFooter && useBottomFooter"
              :class="[
                'flex flex-col-reverse gap-2 rounded-lg bg-surface p-4 shadow-sm sm:flex-row sm:justify-end',
                phoneStickyFooterClass,
              ]"
            >
              <slot name="footer">
                <Button
                  type="button"
                  variant="outline-secondary"
                  class="inline-flex items-center justify-center gap-2 max-md:min-h-10"
                  :disabled="loading || disableCancel"
                  @click="handleCancel"
                >
                  <Lucide :icon="cancelIcon" class="h-4 w-4" />
                  {{ cancelText }}
                </Button>

                <Button
                  type="submit"
                  variant="primary"
                  class="inline-flex items-center justify-center gap-2 max-md:min-h-10"
                  :disabled="loading || disableSubmit"
                >
                  <Lucide v-if="loading" icon="Loader2" class="h-4 w-4 animate-spin" />
                  <Lucide v-else :icon="submitIcon" class="h-4 w-4" />
                  {{ submitText }}
                </Button>
              </slot>
            </div>
          </template>
        </template>

        <template #sidebar>
          <slot name="sidebar" />

          <div v-if="showFooter && useSidebarFooter" class="flex flex-col gap-3 rounded-xl bg-surface p-4 shadow-sm">
            <slot name="footer">
              <Button
                type="submit"
                variant="primary"
                class="inline-flex items-center justify-center gap-2 max-md:min-h-10"
                :disabled="loading || disableSubmit"
              >
                <Lucide v-if="loading" icon="Loader2" class="h-4 w-4 animate-spin" />
                <Lucide v-else :icon="submitIcon" class="h-4 w-4" />
                {{ submitText }}
              </Button>

              <Button
                type="button"
                variant="outline-secondary"
                class="inline-flex items-center justify-center gap-2 max-md:min-h-10"
                :disabled="loading || disableCancel"
                @click="handleCancel"
              >
                <Lucide :icon="cancelIcon" class="h-4 w-4" />
                {{ cancelText }}
              </Button>
            </slot>
          </div>
        </template>
      </SidebarLayout>
    </form>

    <ConfirmDialog
      :open="isDiscardOpen"
      title="Perubahan belum disimpan"
      description="Perubahan yang belum disimpan akan hilang jika Anda meninggalkan halaman ini."
      confirm-text="Keluar tanpa menyimpan"
      cancel-text="Tetap di halaman"
      variant="warning"
      icon="AlertTriangle"
      icon-class="bg-warning-subtle text-warning-text"
      @close="settleDiscard(false)"
      @confirm="settleDiscard(true)"
    />
  </div>
</template>

<script setup lang="ts">
import { computed, nextTick, ref, watch } from "vue";
import { onBeforeRouteLeave } from "vue-router";

import Button from "@/components/Base/Button";
import Lucide from "@/components/Base/Lucide";
import { Icon } from "@/components/Base/Lucide/Lucide.vue";
import ConfirmDialog from "@/components/SystemDesign/Dialog/ConfirmDialog.vue";
import SidebarLayout from "@/components/SystemDesign/Page/SidebarLayout.vue";
import { useHideBottomBar } from "@/stores/mobileNav";

useHideBottomBar();

const phoneStickyFooterClass =
  "max-md:sticky max-md:bottom-0 max-md:z-sticky max-md:bg-surface max-md:pb-[calc(1rem+env(safe-area-inset-bottom))] max-md:shadow-md";

type PageSize = "md" | "lg" | "xl" | "full";
type PageSurface = "boxed" | "plain";
type PageLayout = "default" | "sidebar";
type FooterPlacement = "bottom" | "sidebar";
type SidebarWidth = "narrow" | "default" | "wide";

const props = withDefaults(
  defineProps<{
    title: string;
    description?: string;
    loading?: boolean;
    error?: string | null;
    size?: PageSize;
    submitText?: string;
    cancelText?: string;
    submitIcon?: Icon;
    cancelIcon?: Icon;
    disableSubmit?: boolean;
    disableCancel?: boolean;
    disableEnterSubmit?: boolean;
    showFooter?: boolean;
    surface?: PageSurface;
    layout?: PageLayout;
    footerPlacement?: FooterPlacement;
    sidebarWidth?: SidebarWidth;
    showSidebar?: boolean;
    guardUnsaved?: boolean;
  }>(),
  {
    loading: false,
    error: null,
    size: "lg",
    submitText: "Simpan",
    cancelText: "Batal",
    submitIcon: "Save",
    cancelIcon: "X",
    disableSubmit: false,
    disableCancel: false,
    disableEnterSubmit: true,
    showFooter: true,
    surface: "boxed",
    layout: "default",
    footerPlacement: "bottom",
    sidebarWidth: "default",
    showSidebar: true,
    guardUnsaved: true,
  },
);

const emit = defineEmits<{ (e: "cancel"): void; (e: "submit"): void }>();

const sizeClass = computed(() => {
  return { md: "max-w-2xl", lg: "max-w-4xl", xl: "max-w-6xl", full: "max-w-none" }[props.size];
});

const useBoxedSurface = computed(() => props.surface === "boxed");
const useSidebarLayout = computed(() => props.layout === "sidebar");
const useBottomFooter = computed(() => props.footerPlacement === "bottom");
const useSidebarFooter = computed(() => props.footerPlacement === "sidebar");

const isDirty = ref(false);
const isDiscardOpen = ref(false);
let discardResolve: ((accepted: boolean) => void) | null = null;

function markDirty() {
  isDirty.value = true;
}

function confirmDiscard(): Promise<boolean> {
  discardResolve?.(false);

  return new Promise<boolean>((resolve) => {
    discardResolve = resolve;
    isDiscardOpen.value = true;
  });
}

function settleDiscard(accepted: boolean) {
  const resolve = discardResolve;

  isDiscardOpen.value = false;
  discardResolve = null;
  resolve?.(accepted);
}

onBeforeRouteLeave(async (to) =>
  props.guardUnsaved && isDirty.value && to.name !== "login" ? await confirmDiscard() : true,
);

function handleCancel() {
  if (props.loading || props.disableCancel) return;

  emit("cancel");
}

function handleSubmit() {
  if (props.loading || props.disableSubmit) return;

  isDirty.value = false;
  emit("submit");

  nextTick(() => {
    if (!props.loading) restoreDirty();
  });
}

function restoreDirty() {
  setTimeout(() => {
    isDirty.value = true;
  }, 0);
}

watch(
  () => props.loading,
  (now, was) => {
    if (was && !now) restoreDirty();
  },
);

// contenteditable sengaja lolos, preventDefault di sini matiin beforeinput dan Enter di Quill jadi mati
function handleKeydown(event: KeyboardEvent) {
  if (!props.disableEnterSubmit) return;
  if (event.key !== "Enter") return;

  const target = event.target as HTMLElement | null;
  const tag = target?.tagName;

  if (tag === "TEXTAREA" || tag === "BUTTON") return;
  if (target?.isContentEditable) return;

  event.preventDefault();
}
</script>
