import { canViewDeliverySchedule } from '@/utils/delivery-schedule-access'
import { formatVolume, toCents } from '@/utils/format'
import type { DeliverySchedule, DeliveryScheduleTab } from '@/types'

export type NextActionButton =
  | { key: 'create-po-transporter'; label: string }
  | { key: 'open-delivery-schedule'; label: string; tab: DeliveryScheduleTab }

export interface NextAction {
  tone: 'mine' | 'wait' | 'done'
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
      const remaining = formatVolume(header.items.reduce((sum, item) => sum + toCents(item.remaining), 0) / 100)

      if (abilities.manage_trips) {
        return {
          tone: 'mine',
          stage: 'Pembagian',
          title: 'Bagi Delivery Plan menjadi Delivery Order',
          description: `${remaining} belum dibagi. Tambahkan trip per produk di tabel, lalu simpan pembagian.`,
        }
      }

      return {
        tone: 'wait',
        stage: 'Pembagian',
        title: 'Menunggu Logistik membagi Delivery Order',
        description: `${remaining} belum dibagi.`,
      }
    }

    case 'waiting_allocation': {
      const allocated = rows.filter(row => row.status !== 'planned').length

      return {
        tone: 'wait',
        stage: 'Alokasi stok',
        title: 'Menunggu Procurement mengalokasikan stok',
        description: `${allocated} dari ${rows.length} Delivery Order sudah dialokasikan.`,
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

    default:
      return null
  }
}
