import type { StepItem } from '@/components/SystemDesign/Stepper/Stepper.vue'

import { formatDateTime } from '@/utils/format'

interface ApprovalCycleStep {
  step_order: number
  step_name?: string | null
  status: string
  actor_name?: string | null
  acted_at?: string | null
  decision_note?: string | null
}

export interface ApprovalCycle {
  id_approval: number
  status: string
  started_at?: string | null
  steps?: ApprovalCycleStep[]
}

interface BuildOptions {
  isFirst: boolean
  isLatest: boolean
}

export function cycleStatusLabel(status?: string | null): string {
  if (status === 'in_progress' || status === 'pending') return 'Menunggu'
  if (status === 'approved') return 'Disetujui'
  if (status === 'rejected') return 'Ditolak'
  return status ?? '-'
}

export function buildCycleSteps(cycle: ApprovalCycle, { isFirst, isLatest }: BuildOptions): StepItem[] {
  const steps: StepItem[] = [
    {
      title: isFirst ? 'Diajukan untuk review' : 'Diajukan ulang untuk review',
      status: 'completed',
      description: formatDateTime(cycle.started_at),
    },
  ]

  const cycleSteps = cycle.steps ?? []
  const activeOrder = isLatest && cycle.status === 'in_progress'
    ? cycleSteps.find((s) => s.status === 'pending')?.step_order
    : undefined

  for (const step of cycleSteps) {
    const name = step.step_name || `Langkah ${step.step_order}`
    const actorLine = [step.actor_name, formatDateTime(step.acted_at)].filter(Boolean).join(' · ')
    const note = step.decision_note || undefined

    if (step.status === 'approved') {
      steps.push({ title: `Disetujui ${name}`, status: 'completed', description: actorLine || undefined, note })
    } else if (step.status === 'rejected') {
      steps.push({ title: `Ditolak ${name}`, status: 'rejected', description: actorLine || undefined, note })
    } else if (step.step_order === activeOrder) {
      steps.push({ title: `Review ${name}`, status: 'active', description: 'Menunggu keputusan', note })
    } else {
      steps.push({ title: `Review ${name}`, status: 'pending', description: actorLine || undefined, note })
    }
  }

  return steps
}
