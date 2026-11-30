<template>
  <section
    aria-label="Ringkasan Quotation"
    class="grid bg-white border border-slate-200/90 rounded-lg overflow-hidden"
    :class="hasStatus ? 'lg:grid-cols-2' : ''"
  >
    <div class="flex flex-col gap-3.5 bg-primary px-5 py-4 lg:px-[22px] min-w-0 text-white">
      <div class="flex flex-wrap items-center gap-2 font-mono text-xs text-white/85">
        <span>{{ quotation.nomor_penawaran ?? '-' }}</span>
        <span
          v-if="isProenergi"
          class="rounded bg-white/15 px-[7px] py-px text-[10.5px] font-semibold tracking-[0.06em]"
        >
          PROENERGI
        </span>
      </div>

      <h1 class="text-screen-title !text-white !text-[1.6875rem] !leading-[1.15] uppercase tracking-[0.01em] break-words">
        {{ quotation.customer?.company_name || '-' }}
      </h1>

      <div v-if="contact" class="min-w-0">
        <div class="text-body-strong !text-white break-words">u.p. {{ contact.name }}</div>
        <div v-if="contact.caption" class="text-caption !text-white/70">{{ contact.caption }}</div>
      </div>

      <div
        v-if="periodLabel || branchName"
        class="grid gap-4 mt-auto pt-3 border-t border-white/20"
        :class="periodLabel && branchName ? 'grid-cols-2' : 'grid-cols-1'"
      >
        <div v-if="periodLabel" class="min-w-0">
          <div class="text-overline !text-white/60">Periode harga</div>
          <div class="mt-px text-body-strong !text-white">{{ periodLabel }}</div>
        </div>
        <div
          v-if="branchName"
          class="min-w-0"
          :class="periodLabel && 'pl-4 border-l border-white/20'"
        >
          <div class="text-overline !text-white/60">Cabang</div>
          <div class="mt-px text-body-strong !text-white break-words">{{ branchName }}</div>
        </div>
      </div>
    </div>

    <div v-if="hasStatus" class="px-5 py-4 lg:px-[22px] min-w-0">
      <div class="mb-3 text-overline">Status</div>
      <div class="flex flex-col gap-4">
        <div v-for="(attempt, index) in attempts" :key="index" class="flex flex-col gap-2">
          <div v-if="attempt.label" class="text-overline">{{ attempt.label }}</div>
          <Stepper :steps="attempt.steps" direction="vertical" size="sm" />
        </div>
      </div>
    </div>
  </section>
</template>

<script setup lang="ts">
import { computed } from 'vue'

import Stepper, { type StepItem } from '@/components/SystemDesign/Stepper/Stepper.vue'
import { formatDate } from '@/utils/format'
import { mapApprovalStep } from '@/utils/quotation-approval-steps'
import type { QuotationDetail } from '@/types'

const props = defineProps<{
  quotation: QuotationDetail
}>()

const attempts = computed<{ label: string | null; steps: StepItem[] }[]>(() =>
  (props.quotation.approval_attempts ?? []).map((attempt) => ({
    label: attempt.label,
    steps: (attempt.steps ?? []).map(mapApprovalStep),
  })),
)

const isProenergi = computed<boolean>(() => props.quotation.brand === 'proenergi')

const periodLabel = computed<string | null>(() => {
  const { masa_berlaku, sampai_dengan } = props.quotation

  if (!masa_berlaku) return null

  return sampai_dengan
    ? `${formatDate(masa_berlaku)} – ${formatDate(sampai_dengan)}`
    : formatDate(masa_berlaku)
})

const contact = computed<{ name: string; caption: string | null } | null>(() => {
  const source = props.quotation.customer_contact

  if (!source?.full_name) return null

  return {
    name: source.full_name,
    caption: [source.position, source.mobile].filter(Boolean).join(' · ') || null,
  }
})

const branchName = computed<string | null>(() => props.quotation.branch?.nama_cabang || null)

const hasStatus = computed<boolean>(() => attempts.value.length > 0)
</script>
