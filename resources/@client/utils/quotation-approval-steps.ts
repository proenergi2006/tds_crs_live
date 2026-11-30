import type { StepItem } from '@/components/SystemDesign/Stepper/Stepper.vue'
import { formatDateTime } from '@/utils/format'
import type { QuotationApprovalStep } from '@/types'

const NOTE_TONE_BY_STATUS: Record<string, StepItem['noteTone']> = {
  approved: 'success',
  rejected: 'danger',
  cancelled: 'warning',
}

export function mapApprovalStep(step: QuotationApprovalStep): StepItem {
  const isReturned = step.approval_status === 'cancelled'

  return {
    title: step.title,
    description: step.description ?? undefined,
    note: step.note ?? undefined,
    noteTone: step.approval_status ? NOTE_TONE_BY_STATUS[step.approval_status] : undefined,
    icon: isReturned ? 'Undo2' : undefined,
    status: isReturned && step.status === 'completed' ? 'pending' : step.status,
    statusText: step.status_text ?? undefined,
    timestamp: step.timestamp ? formatDateTime(step.timestamp) : undefined,
  }
}
