<template>
  <div class="flex h-full flex-col bg-surface text-ink">
    <div class="flex items-center justify-between gap-3 bg-primary px-4 py-3 md:px-5 md:py-4">
      <img :src="logoUrl" alt="TDS" class="h-10 w-auto md:h-14" />
      <img :src="logoUrl2" alt="CRS" class="h-10 w-auto md:h-14" />
    </div>

    <div class="border-t border-line bg-surface px-4 py-3 md:hidden" aria-live="polite">
      <div class="flex items-baseline justify-between gap-2">
        <p class="text-caption">Langkah {{ props.currentStep }} dari {{ props.steps.length }}</p>
        <span v-if="activeStep?.hasError" class="text-caption font-semibold !text-danger-text">
          Periksa kembali isian
        </span>
      </div>
      <p class="mt-0.5 text-body-strong text-ink" aria-current="step">
        {{ activeStep?.title ?? "" }}
      </p>
      <div class="mt-2 h-1.5 w-full overflow-hidden rounded-full bg-muted">
        <div
          class="h-full rounded-full bg-primary transition-all duration-300"
          :style="{ width: `${progressPercent}%` }"
        />
      </div>
    </div>

    <div class="hidden flex-1 flex-col md:flex">
      <div class="p-5">
        <div class="mb-6">
          <p class="text-section-title text-lg text-ink">Formulir Onboarding Customer</p>
          <p class="text-caption mt-1">Lengkapi data perusahaan Anda</p>
        </div>

        <ul class="flex-1 space-y-1">
          <li v-for="(step, idx) in props.steps" :key="step.title" class="flex gap-3">
            <div class="flex flex-col items-center">
              <span
                class="flex h-7 w-7 shrink-0 items-center justify-center rounded-full border-2 transition-colors duration-300"
                :class="[
                  step.hasError && 'border-danger-border bg-danger-subtle text-danger-text',
                  !step.hasError && stepStatus(idx) === 'completed' && 'border-success bg-success text-ink-on-solid',
                  !step.hasError &&
                    stepStatus(idx) === 'active' &&
                    'border-primary bg-primary-subtle text-primary-text',
                  !step.hasError && stepStatus(idx) === 'pending' && 'border-line-strong bg-surface text-ink-tertiary',
                ]"
              >
                <Lucide v-if="step.hasError" icon="AlertTriangle" class="h-3.5 w-3.5" />
                <Lucide v-else-if="stepStatus(idx) === 'completed'" icon="Check" class="h-3.5 w-3.5" />
                <span v-else class="text-xs font-bold">{{ idx + 1 }}</span>
              </span>
              <div
                v-if="idx < props.steps.length - 1"
                class="w-0.5 flex-1 py-1"
                :class="stepStatus(idx) === 'completed' ? 'bg-success' : 'bg-line'"
                style="min-height: 1.25rem"
              />
            </div>

            <div class="flex-1 pb-4 pt-0.5">
              <span
                class="text-body block"
                :class="[
                  step.hasError && '!text-danger-text font-semibold',
                  !step.hasError && stepStatus(idx) === 'pending' && '!text-ink-tertiary',
                  !step.hasError && stepStatus(idx) === 'active' && '!text-ink font-semibold',
                  !step.hasError && stepStatus(idx) === 'completed' && '!text-ink-secondary',
                ]"
              >
                {{ step.title }}
              </span>
              <span v-if="step.hasError" class="text-form-label mt-0.5 inline-block !text-danger-text">
                Periksa kembali isian
              </span>
            </div>
          </li>
        </ul>
      </div>

      <div class="mt-auto border-t border-line p-5">
        <div class="mb-4">
          <div class="mb-1.5 flex items-center justify-between">
            <p class="text-caption">Langkah {{ props.currentStep }} dari {{ props.steps.length }}</p>
          </div>
          <div class="h-1.5 w-full overflow-hidden rounded-full bg-muted">
            <div
              class="h-full rounded-full bg-primary transition-all duration-300"
              :style="{ width: `${progressPercent}%` }"
            />
          </div>
        </div>

        <div class="flex flex-col gap-2">
          <Button
            type="button"
            variant="outline-secondary"
            class="inline-flex items-center justify-center gap-2"
            :disabled="props.currentStep === 1"
            @click="$emit('back')"
          >
            <Lucide icon="ChevronLeft" class="h-4 w-4" />
            Kembali
          </Button>

          <Button
            v-if="!props.isLastStep"
            type="button"
            variant="primary"
            class="inline-flex items-center justify-center gap-2"
            @click="$emit('next')"
          >
            Lanjut
            <Lucide icon="ChevronRight" class="h-4 w-4" />
          </Button>

          <Button
            v-else
            type="button"
            variant="primary"
            class="inline-flex items-center justify-center gap-2"
            :disabled="props.submitting"
            @click="$emit('submit')"
          >
            <Lucide v-if="props.submitting" icon="Loader2" class="h-4 w-4 animate-spin" />
            <Lucide v-else icon="Check" class="h-4 w-4" />
            {{ props.submitting ? "Mengirim…" : "Kirim" }}
          </Button>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup lang="ts">
import { computed } from "vue";
import Button from "@/components/Base/Button";
import Lucide from "@/components/Base/Lucide";
import logoUrl from "@/assets/images/putih-tulisan-atas.png";
import logoUrl2 from "@/assets/images/tds-crs-new.png";

interface StepMeta {
  title: string;
  hasError?: boolean;
}

const props = withDefaults(
  defineProps<{ steps: StepMeta[]; currentStep: number; isLastStep: boolean; submitting?: boolean }>(),
  { submitting: false },
);

defineEmits<{ (e: "back"): void; (e: "next"): void; (e: "submit"): void }>();

type StepStatus = "completed" | "active" | "pending";

function stepStatus(idx: number): StepStatus {
  if (idx + 1 < props.currentStep) return "completed";
  if (idx + 1 === props.currentStep) return "active";
  return "pending";
}

const activeStep = computed(() => props.steps[props.currentStep - 1] ?? null);

const progressPercent = computed(() => {
  if (props.steps.length <= 1) return props.currentStep >= props.steps.length ? 100 : 0;
  return ((props.currentStep - 1) / (props.steps.length - 1)) * 100;
});
</script>
