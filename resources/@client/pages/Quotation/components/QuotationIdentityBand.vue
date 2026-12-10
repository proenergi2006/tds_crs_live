<template>
  <CardSection flush>
    <div class="grid lg:grid-cols-[minmax(0,1fr)_minmax(0,2fr)]">
      <div class="flex flex-col gap-3 p-4 border-slate-200 border-b lg:border-r lg:border-b-0 min-w-0">
        <div class="flex flex-wrap justify-between items-center gap-x-3 gap-y-1.5">
          <div class="font-mono break-words text-section-title">{{ quotation.nomor_penawaran || '-' }}</div>
          <div class="inline-flex items-center gap-1.5">
            <Badge :variant="quotationDisplayStatusBadgeVariant(quotation.display_status)" class="whitespace-nowrap">
              {{ quotation.display_status_label }}
            </Badge>
            <Badge
              v-if="quotation.period_status === 'expired'"
              :variant="QUOTATION_PERIOD_EXPIRED_BADGE_VARIANT"
              class="whitespace-nowrap"
            >
              {{ QUOTATION_PERIOD_EXPIRED_LABEL }}
            </Badge>
          </div>
        </div>
        <div class="break-words text-section-title">{{ quotation.customer?.company_name || '-' }}</div>
      </div>

      <div class="flex flex-col justify-center p-4 min-w-0">
        <div class="overflow-x-auto">
          <div class="min-w-[26rem]">
            <Stepper :steps="bandSteps" direction="horizontal" size="sm">
              <template #popover="{ step }">
                <div class="w-72 max-w-[85vw]">
                  <div class="flex items-start gap-2.5">
                    <span
                      class="flex justify-center items-center rounded-full w-7 h-7 shrink-0"
                      :class="decisionMeta(step.noteTone).iconClass"
                    >
                      <Lucide :icon="decisionMeta(step.noteTone).icon" class="w-4 h-4" />
                    </span>
                    <div class="min-w-0">
                      <p class="text-overline" :class="decisionMeta(step.noteTone).textClass">
                        {{ decisionMeta(step.noteTone).label }}
                      </p>
                      <p class="text-body-strong">{{ step.title }}</p>
                      <p v-if="step.description" class="text-slate-500 text-caption">{{ step.description }}</p>
                      <p v-if="step.timestamp" class="text-slate-500 text-caption">{{ step.timestamp }}</p>
                    </div>
                  </div>
                  <p
                    class="bg-slate-50 mt-3 px-3 py-2 border-l-[3px] rounded-r-md break-words text-body whitespace-pre-line"
                    :class="decisionMeta(step.noteTone).borderClass"
                  >
                    {{ step.note }}
                  </p>
                </div>
              </template>
            </Stepper>
          </div>
        </div>
      </div>
    </div>
  </CardSection>
</template>

<script setup lang="ts">
import { computed } from 'vue'

import Lucide from '@/components/Base/Lucide'
import Badge from '@/components/SystemDesign/Data/Badge.vue'
import CardSection from '@/components/SystemDesign/Page/CardSection.vue'
import Stepper, { type StepItem } from '@/components/SystemDesign/Stepper/Stepper.vue'
import { mapApprovalStep } from '@/utils/quotation-approval-steps'
import type { QuotationApprovalStep, QuotationDetail } from '@/types'
import {
  QUOTATION_PERIOD_EXPIRED_BADGE_VARIANT,
  QUOTATION_PERIOD_EXPIRED_LABEL,
  QUOTATION_STATUS,
  quotationDisplayStatusBadgeVariant,
} from '../status'

const props = defineProps<{
  quotation: QuotationDetail
}>()

const DECISION_META = {
  success: {
    label: 'Disetujui',
    icon: 'CheckCircle2',
    iconClass: 'bg-success/15 text-success',
    textClass: '!text-success',
    borderClass: 'border-success',
  },
  danger: {
    label: 'Ditolak',
    icon: 'XCircle',
    iconClass: 'bg-danger/15 text-danger',
    textClass: '!text-danger',
    borderClass: 'border-danger',
  },
  warning: {
    label: 'Dikembalikan ke Draft',
    icon: 'Undo2',
    iconClass: 'bg-warning/20 text-warning',
    textClass: '!text-warning',
    borderClass: 'border-warning',
  },
} as const

function decisionMeta(tone: StepItem['noteTone']) {
  return DECISION_META[tone ?? 'warning']
}

const UPCOMING_STEP_TITLES = ['Diajukan', 'Verifikasi', 'Disetujui']

const allSteps = computed<QuotationApprovalStep[]>(() =>
  (props.quotation.approval_attempts ?? []).flatMap((attempt) => attempt.steps ?? []),
)

const currentPassSteps = computed<QuotationApprovalStep[]>(() => {
  const steps = allSteps.value

  if (props.quotation.status === QUOTATION_STATUS.Draft) return steps.slice(-1)

  const lastReturnIndex = steps.map((step) => step.approval_status).lastIndexOf('cancelled')

  return lastReturnIndex < 0 ? steps : [steps[0], ...steps.slice(lastReturnIndex + 1)]
})

const bandSteps = computed<StepItem[]>(() => {
  const steps = currentPassSteps.value.map(mapApprovalStep)

  if (props.quotation.status === QUOTATION_STATUS.Draft) {
    const lastStep = currentPassSteps.value.at(-1)
    const wasReturned = lastStep?.approval_status === 'cancelled'
    const draftStep: StepItem[] = wasReturned
      ? [{ title: 'Draft', status: 'completed' }]
      : lastStep?.title === 'Draft'
        ? []
        : [{ title: 'Draft', status: 'active' }]
    const draftSteps = wasReturned || lastStep?.title === 'Draft' ? steps : []

    return [...draftStep, ...draftSteps, ...UPCOMING_STEP_TITLES.map((title): StepItem => ({ title, status: 'pending' }))]
  }

  if (props.quotation.status === QUOTATION_STATUS.Approved) {
    const hasPoCustomer = props.quotation.has_po_customer

    return [
      ...steps,
      {
        title: 'PO Customer',
        description: hasPoCustomer ? undefined : 'Belum dibuat',
        status: hasPoCustomer ? 'completed' : 'active',
      },
    ]
  }

  return steps
})
</script>
