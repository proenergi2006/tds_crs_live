import { canViewDeliverySchedule } from '@/utils/delivery-schedule-access'
import { formatDateTime, formatVolume, toCents } from '@/utils/format'
import type { DeliverySchedule, DeliveryScheduleTab } from '@/types'

export type NextActionButton =
  | { key: 'create-po-transporter'; label: string }
  | { key: 'withdraw-allocation'; label: string }
  | { key: 'open-delivery-schedule'; label: string; tab: DeliveryScheduleTab }

export interface NextAction {
  tone: 'mine' | 'wait' | 'done' | 'rejected' | 'returned'
  stage: string
  title: string
  description?: string
  action?: NextActionButton
}

export function nextAction(schedule: DeliverySchedule, can: (permission: string) => boolean): NextAction | null {
  const { header, abilities, rows } = schedule

  const scheduleButton = (tab: DeliveryScheduleTab): Pick<NextAction, 'action'> =>
    canViewDeliverySchedule(can)
      ? { action: { key: 'open-delivery-schedule', label: 'Buka Delivery Schedule', tab } }
      : {}

  switch (header.status) {
    case 'waiting_split': {
      const rejection = header.allocation_request.last_rejection

      if (rejection) {
        return {
          tone: 'rejected',
          stage: 'Pembagian',
          title: ['Dikembalikan Procurement', rejection.actor?.name, formatDateTime(rejection.at)]
            .filter(Boolean)
            .join(' · '),
          description: `“${rejection.notes}”`,
        }
      }

      const remainingCents = header.items.reduce((sum, item) => sum + toCents(item.remaining), 0)
      const splitCents = header.items.reduce((sum, item) => sum + toCents(item.split_volume), 0)
      const remaining = `${formatVolume(remainingCents / 100)} belum dibagi`
      const progress = [
        `${formatVolume(splitCents / 100)} sudah dibagi ke ${rows.length} DO`,
        remainingCents > 0 ? remaining : null,
      ]
        .filter(Boolean)
        .join(' · ')

      if (!abilities.manage_trips) {
        const awaitingSubmission = rows.length > 0 && remainingCents === 0

        return {
          tone: 'wait',
          stage: 'Pembagian',
          title: awaitingSubmission
            ? 'Menunggu Logistik mengajukan alokasi stok'
            : 'Menunggu Logistik membagi Delivery Order',
          description: rows.length > 0 ? progress : `${remaining}.`,
        }
      }

      if (rows.length === 0) {
        return {
          tone: 'mine',
          stage: 'Pembagian',
          title: 'Bagi Delivery Plan menjadi Delivery Order',
          description: `${remaining}. Tambahkan trip per produk di tabel, lalu simpan pembagian.`,
        }
      }

      return { tone: 'mine', stage: 'Pembagian', title: 'Ajukan alokasi stok', description: progress }
    }

    case 'waiting_allocation': {
      const allocated = rows.filter(row => row.status !== 'planned').length

      return {
        tone: 'wait',
        stage: 'Alokasi stok',
        title: 'Menunggu Procurement mengalokasikan stok',
        description: `${allocated} dari ${rows.length} Delivery Order sudah dialokasikan.`,
        ...(abilities.withdraw_allocation
          ? { action: { key: 'withdraw-allocation' as const, label: 'Tarik kembali' } }
          : {}),
      }
    }

    case 'waiting_transport': {
      const missing = rows.filter(row => !row.transport.po_transporter).length
      const description = `${missing} dari ${rows.length} Delivery Order belum punya PO Transporter.`

      if (abilities.manage_transport) {
        return {
          tone: 'mine',
          stage: 'PO Transporter',
          title: 'Buat PO Transporter',
          description,
          ...(can('po-transporter.manage')
            ? { action: { key: 'create-po-transporter' as const, label: 'Buat PO Transporter' } }
            : {}),
        }
      }

      return { tone: 'wait', stage: 'PO Transporter', title: 'Menunggu Logistik membuat PO Transporter', description }
    }

    case 'ready':
    case 'in_delivery': {
      const verify = rows.filter(row => row.abilities.verify_pod).length
      if (verify > 0) {
        return {
          tone: 'mine',
          stage: 'Pengiriman',
          title: `${verify} POD menunggu verifikasi`,
          ...scheduleButton('in_transit'),
        }
      }

      const proof = rows.filter(row => row.abilities.record_pod)
      if (proof.length > 0) {
        const others = rows.filter(row => row.status === 'in_transit' && !row.abilities.record_pod).length

        return {
          tone: 'mine',
          stage: 'Pengiriman',
          title: `${proof.length} Delivery Order sudah tiba, catat bukti penerimaan`,
          ...(others > 0 ? { description: `${others} lainnya masih dalam perjalanan.` } : {}),
          ...scheduleButton('in_transit'),
        }
      }

      const dispatch = rows.filter(row => row.abilities.dispatch).length
      if (dispatch > 0) {
        return {
          tone: 'mine',
          stage: 'Pengiriman',
          title: `${dispatch} Delivery Order siap diberangkatkan`,
          description: 'Catat keberangkatan saat muat selesai.',
          ...scheduleButton('ready'),
        }
      }

      const transit = rows.filter(row => row.status === 'in_transit').length
      if (transit > 0) {
        return {
          tone: 'wait',
          stage: 'Pengiriman',
          title: `${transit} Delivery Order dalam perjalanan`,
          ...scheduleButton('in_transit'),
        }
      }

      return null
    }

    case 'completed':
      return { tone: 'done', stage: 'Selesai', title: 'Semua Delivery Order sudah diterima dan diverifikasi' }

    case 'returned': {
      const latest = header.volume_returns[0]

      return {
        tone: 'returned',
        stage: 'Dikembalikan',
        title: 'Seluruh volume dikembalikan ke PO Customer',
        ...(latest
          ? {
              description: [latest.reason_label, latest.actor?.name, formatDateTime(latest.event_at)]
                .filter(Boolean)
                .join(' · '),
            }
          : {}),
      }
    }

    default:
      return null
  }
}
