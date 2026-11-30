import { toCents } from '@/utils/format'
import type {
  DeliveryScheduleRow,
  DeliveryTransportType,
  DispatchFormValues,
  DispatchDeliveryOrderPayload,
  ProofFormValues,
  ProofOfDeliveryPayload,
} from '@/types'

import { combineDateTime, splitDateTime } from '../PoTransporter/payload'

export function buildDispatchPayload(
  values: DispatchFormValues,
  type: DeliveryTransportType | null,
): DispatchDeliveryOrderPayload {
  const notes = values.notes.trim()

  const payload: DispatchDeliveryOrderPayload = {
    driver_personnel_id: values.driverId,
    notes: notes === '' ? null : notes,
  }

  if (type === 'truck') payload.truck_id = values.unitId
  else if (type === 'vessel') payload.vessel_id = values.unitId

  if (!values.useNow) {
    const dispatchedAt = combineDateTime(values.date, values.time)
    if (dispatchedAt !== null) payload.dispatched_at = dispatchedAt
  }

  return payload
}

export function buildProofPayload(values: ProofFormValues): ProofOfDeliveryPayload {
  const notes = values.notes.trim()

  const payload: ProofOfDeliveryPayload = {
    result: values.result,
    received_at: combineDateTime(values.receivedDate, values.receivedTime) ?? '',
    notes: notes === '' ? null : notes,
  }

  if (values.result === 'accepted') payload.received_volume = Number(values.receivedVolume.toFixed(2))
  else payload.rejection_reason = values.rejectionReason.trim()

  return payload
}

export function computeShrinkage(loadedVolume: number, receivedVolume: number): { volume: number; percent: number } {
  const loadedCents = toCents(loadedVolume)
  const shrinkCents = loadedCents - toCents(receivedVolume)

  return {
    volume: shrinkCents / 100,
    percent: loadedCents > 0 ? Math.round((shrinkCents * 10000) / loadedCents) / 100 : 0,
  }
}

export function isOverTolerance(loadedVolume: number, shrinkageVolume: number, tolerancePercent: number | null): boolean {
  if (tolerancePercent === null) return false

  const loadedCents = toCents(loadedVolume)
  if (loadedCents <= 0) return false

  return toCents(shrinkageVolume) * 10000 > Math.round(tolerancePercent * 100) * loadedCents
}

export function proofState(row: DeliveryScheduleRow): 'none' | 'draft' | 'verified' {
  if (row.pod.verified) return 'verified'
  if (row.pod.result !== null) return 'draft'

  return 'none'
}

export function nowDateTimeParts(): { date: string; time: string } {
  const now = new Date()
  const pad = (n: number) => String(n).padStart(2, '0')

  return {
    date: `${now.getFullYear()}-${pad(now.getMonth() + 1)}-${pad(now.getDate())}`,
    time: `${pad(now.getHours())}:${pad(now.getMinutes())}`,
  }
}

export function buildInitialDispatchForm(unitId: number | null, driverId: number | null): DispatchFormValues {
  const now = nowDateTimeParts()

  return { unitId, driverId, useNow: true, date: now.date, time: now.time, notes: '' }
}

export function buildInitialProofForm(row: DeliveryScheduleRow): ProofFormValues {
  const loaded = row.loading.loaded_volume ?? row.planned_volume

  if (row.pod.result === null) {
    const now = nowDateTimeParts()

    return {
      result: 'accepted',
      receivedDate: now.date,
      receivedTime: now.time,
      receivedVolume: loaded,
      rejectionReason: '',
      notes: '',
    }
  }

  const received = splitDateTime(row.pod.received_at)

  return {
    result: row.pod.result,
    receivedDate: received.date,
    receivedTime: received.time,
    receivedVolume: row.pod.result === 'accepted' ? (row.pod.received_volume ?? loaded) : loaded,
    rejectionReason: row.pod.rejection_reason ?? '',
    notes: row.pod.notes ?? '',
  }
}
