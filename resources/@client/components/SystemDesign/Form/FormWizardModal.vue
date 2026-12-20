<script setup lang="ts">
import { computed } from "vue";

import Button from "@/components/Base/Button";
import Lucide from "@/components/Base/Lucide";
import { Dialog } from "@/components/Base/Headless";
import {
  PHONE_CLOSE_BUTTON,
  PHONE_CLOSE_OFFSET,
  PHONE_FULL_BODY,
  PHONE_FULL_FOOTER,
  PHONE_FULL_HEADER,
  PHONE_FULL_PANEL,
  PHONE_TOUCH_BUTTON,
} from "@/components/SystemDesign/Dialog/phoneFullScreen";
import Stepper, { type StepItem } from "@/components/SystemDesign/Stepper/Stepper.vue";

type ModalSize = "sm" | "md" | "lg" | "xl";

const props = withDefaults(
  defineProps<{
    open: boolean;
    title: string;
    description?: string;
    steps: { title: string; description?: string }[];
    currentStep: number;
    loading?: boolean;
    error?: string | null;
    size?: ModalSize;
    submitText?: string;
    staticBackdrop?: boolean;
    hideSubmit?: boolean;
    cancelText?: string;
  }>(),
  {
    loading: false,
    error: null,
    size: "lg",
    submitText: "Simpan",
    staticBackdrop: false,
    hideSubmit: false,
    cancelText: "Batal",
  },
);

const emit = defineEmits<{ (e: "close"): void; (e: "back"): void; (e: "next"): void; (e: "submit"): void }>();

const sizeClass = computed(() => {
  return { sm: "sm:w-[420px]", md: "sm:w-[560px]", lg: "sm:w-[90%] lg:w-[760px]", xl: "sm:w-[90%] lg:w-[960px]" }[
    props.size
  ];
});

const derivedSteps = computed<StepItem[]>(() =>
  props.steps.map((step, index) => ({
    title: step.title,
    description: step.description,
    status: index < props.currentStep ? "completed" : index === props.currentStep ? "active" : "pending",
  })),
);

function handleClose() {
  if (props.loading) return;

  emit("close");
}
</script>

<template>
  <Dialog :open="open" :size="size" :static-backdrop="staticBackdrop" @close="handleClose">
    <Dialog.Panel :class="['overflow-hidden p-0', sizeClass, PHONE_FULL_PANEL]">
      <Dialog.Title
        class="flex-col items-stretch gap-4 px-6 py-5 max-md:pr-14 border-line border-b"
        :class="PHONE_FULL_HEADER"
      >
        <div>
          <h2 class="text-section-title">
            {{ title }}
          </h2>

          <p v-if="description" class="mt-1 text-body">
            {{ description }}
          </p>
        </div>
        <div class="top-0 right-0 absolute mt-5 mr-6" :class="PHONE_CLOSE_OFFSET">
          <button
            type="button"
            aria-label="Tutup"
            class="hover:bg-muted p-1 rounded-lg text-ink-tertiary hover:text-ink-secondary transition-colors duration-motion-fast ease-motion-out motion-reduce:transition-none"
            :class="PHONE_CLOSE_BUTTON"
            @click="handleClose"
          >
            <Lucide icon="X" class="w-5 h-5" />
          </button>
        </div>

        <Stepper :steps="derivedSteps" direction="horizontal" size="sm" :show-status-badge="false" compact-on-phone />
      </Dialog.Title>

      <Dialog.Description class="px-6 py-5 h-[calc(70vh-88px)] overflow-y-auto" :class="PHONE_FULL_BODY">
        <Transition name="field-error">
          <div
            v-if="error"
            class="bg-danger-subtle mb-4 px-4 py-3 border border-danger-border rounded-lg text-body !text-danger-text"
          >
            {{ error }}
          </div>
        </Transition>

        <slot />
      </Dialog.Description>

      <Dialog.Footer
        class="flex justify-between items-center max-md:flex-col max-md:items-stretch max-md:gap-3 px-6 py-4 border-line border-t"
        :class="PHONE_FULL_FOOTER"
      >
        <div class="flex items-center gap-2 max-md:empty:hidden">
          <slot name="footer-start" />
        </div>

        <div class="flex items-center gap-2 max-md:w-full">
          <Button
            type="button"
            variant="outline-secondary"
            class="inline-flex items-center max-md:justify-center gap-2 max-md:flex-1"
            :class="PHONE_TOUCH_BUTTON"
            :disabled="loading"
            @click="handleClose"
          >
            <Lucide icon="X" class="w-4 h-4" />
            {{ cancelText }}
          </Button>

          <Button
            v-if="currentStep > 0"
            type="button"
            variant="outline-secondary"
            class="inline-flex items-center max-md:justify-center gap-2 max-md:flex-1"
            :class="PHONE_TOUCH_BUTTON"
            :disabled="loading"
            @click="$emit('back')"
          >
            <Lucide icon="ChevronLeft" class="w-4 h-4" />
            Kembali
          </Button>

          <Button
            v-if="currentStep < steps.length - 1"
            type="button"
            variant="primary"
            class="inline-flex items-center max-md:justify-center gap-2 max-md:flex-1"
            :class="PHONE_TOUCH_BUTTON"
            @click="$emit('next')"
          >
            Lanjut
            <Lucide icon="ChevronRight" class="w-4 h-4" />
          </Button>

          <Button
            v-if="currentStep === steps.length - 1 && !hideSubmit"
            type="button"
            variant="primary"
            class="inline-flex items-center max-md:justify-center gap-2 max-md:flex-1"
            :class="PHONE_TOUCH_BUTTON"
            :disabled="loading"
            @click="$emit('submit')"
          >
            <Lucide v-if="loading" icon="Loader2" class="w-4 h-4 animate-spin" />
            <Lucide v-else icon="Save" class="w-4 h-4" />
            {{ submitText }}
          </Button>
        </div>
      </Dialog.Footer>
    </Dialog.Panel>
  </Dialog>
</template>
