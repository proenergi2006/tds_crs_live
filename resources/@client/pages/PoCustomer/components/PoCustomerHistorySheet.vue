<template>
  <Dialog :open="open" @close="emit('close')">
    <Dialog.Panel
      class="flex flex-col fixed inset-x-0 bottom-0 mx-0 w-full max-h-[85dvh] border border-b-0 border-line-strong rounded-t-xl rounded-b-none"
    >
      <div class="flex justify-between items-center gap-3 px-4 pt-3 pb-2 shrink-0">
        <Dialog.Title class="px-0 py-0 border-b-0 text-card-title">Status Sales Confirmation</Dialog.Title>
        <Button variant="outline-secondary" class="!p-0 w-11 h-11 shrink-0" aria-label="Tutup" @click="emit('close')">
          <Lucide icon="X" class="w-4 h-4" />
        </Button>
      </div>

      <div class="px-4 pt-2 pb-[calc(1rem+env(safe-area-inset-bottom))] min-h-0 overflow-y-auto">
        <Stepper :steps="stepItems" direction="vertical" size="md" />
      </div>
    </Dialog.Panel>
  </Dialog>
</template>

<script setup lang="ts">
import { computed } from "vue";

import Button from "@/components/Base/Button";
import { Dialog } from "@/components/Base/Headless";
import Lucide from "@/components/Base/Lucide";
import Stepper, { type StepItem } from "@/components/SystemDesign/Stepper/Stepper.vue";
import type { PoCustomerScStepView } from "@/types";

import { toScStepperItems } from "../progress";

const props = defineProps<{ open: boolean; steps: PoCustomerScStepView[] }>();

const emit = defineEmits<{ (e: "close"): void }>();

const stepItems = computed<StepItem[]>(() => toScStepperItems(props.steps));
</script>
