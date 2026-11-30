import { computed, ref } from 'vue'

import { http } from '@/utils/resourceApi'
import type { ApiResponse, TransportLegType, TransportTariffOption } from '@/types'

export interface TransportSelectOption {
  value: string
  label: string
}

export interface SavedLegRow {
  transport_type: TransportLegType
  transport_tariff_id: number | string
  transporter_id?: number | string | null
  transport_area_id?: number | string | null
  volume_id?: number | string | null
  transporter?: { company_name?: string | null } | null
  volume?: { id?: number; volume?: string | number | null } | null
  transport_area?: {
    name?: string | null
    province?: { name?: string | null } | null
    provinsi?: { nama_provinsi?: string | null } | null
    regency?: { name?: string | null } | null
    kabupaten?: { nama_kabupaten?: string | null } | null
  } | null
}

const SAVED_SUFFIX = ' (tarif tersimpan)'

export function useTransportTariffOptions() {
  const activeTariffs = ref<TransportTariffOption[]>([])
  const savedTariffs = ref<TransportTariffOption[]>([])

  const allTariffs = computed<TransportTariffOption[]>(() => [...activeTariffs.value, ...savedTariffs.value])

  async function load(): Promise<void> {
    const { data } = await http.get<ApiResponse<TransportTariffOption[]>>('/transport-tariffs/options')
    activeTariffs.value = data.data ?? []
  }

  function clearSaved(): void {
    savedTariffs.value = []
  }

  function hasActiveTriple(type: TransportLegType, areaId: string, transporterId: string, volumeId: string): boolean {
    return activeTariffs.value.some(t => matches(t, type, areaId, transporterId, volumeId))
  }

  function registerSaved(row: SavedLegRow): void {
    const areaId = Number(row.transport_area_id)
    const transporterId = Number(row.transporter_id)
    const volumeId = Number(row.volume_id)
    if (!areaId || !transporterId || !volumeId) return
    const area = row.transport_area
    const label = [
      area?.province?.name || area?.provinsi?.nama_provinsi,
      area?.regency?.name || area?.kabupaten?.nama_kabupaten,
      area?.name,
    ].filter(Boolean).join(' - ')
    savedTariffs.value = [
      ...savedTariffs.value.filter(t => t.id !== Number(row.transport_tariff_id)),
      {
        id: Number(row.transport_tariff_id),
        transport_type: row.transport_type,
        transporter: { id: transporterId, name: row.transporter?.company_name ?? `#${transporterId}` },
        transport_area: { id: areaId, label: label || `#${areaId}` },
        volume: { id: volumeId, volume: String(row.volume?.volume ?? volumeId) },
        available: false,
        price: null,
      },
    ]
  }

  function isSaved(tariff: TransportTariffOption): boolean {
    return (
      savedTariffs.value.some(t => t.id === tariff.id) &&
      !activeTariffs.value.some(t => t.id === tariff.id)
    )
  }

  function matches(
    tariff: TransportTariffOption,
    type: TransportLegType,
    areaId?: string,
    transporterId?: string,
    volumeId?: string,
  ): boolean {
    return (
      tariff.transport_type === type &&
      (areaId === undefined || String(tariff.transport_area.id) === areaId) &&
      (transporterId === undefined || String(tariff.transporter.id) === transporterId) &&
      (volumeId === undefined || String(tariff.volume.id) === volumeId)
    )
  }

  function distinctOptions(
    rows: TransportTariffOption[],
    pick: (tariff: TransportTariffOption) => { id: number; label: string },
  ): TransportSelectOption[] {
    const byId = new Map<string, { label: string; onlySaved: boolean }>()
    for (const row of rows) {
      const { id, label } = pick(row)
      const key = String(id)
      const saved = isSaved(row)
      const existing = byId.get(key)
      if (!existing) byId.set(key, { label, onlySaved: saved })
      else if (!saved) existing.onlySaved = false
    }
    return [...byId].map(([value, { label, onlySaved }]) => ({ value, label: onlySaved ? label + SAVED_SUFFIX : label }))
  }

  function areaOptions(type: TransportLegType): TransportSelectOption[] {
    return distinctOptions(
      allTariffs.value.filter(t => matches(t, type)),
      t => ({ id: t.transport_area.id, label: t.transport_area.label }),
    )
  }

  function transporterOptions(type: TransportLegType, areaId: string): TransportSelectOption[] {
    if (!areaId) return []
    return distinctOptions(
      allTariffs.value.filter(t => matches(t, type, areaId)),
      t => ({ id: t.transporter.id, label: t.transporter.name }),
    )
  }

  function volumeOptions(type: TransportLegType, areaId: string, transporterId: string): TransportSelectOption[] {
    if (!areaId || !transporterId) return []
    return distinctOptions(
      allTariffs.value.filter(t => matches(t, type, areaId, transporterId)),
      t => ({ id: t.volume.id, label: String(t.volume.volume) }),
    )
  }

  function tariffFor(
    type: TransportLegType,
    areaId: string,
    transporterId: string,
    volumeId: string,
  ): TransportTariffOption | null {
    if (!areaId || !transporterId || !volumeId) return null
    const rows = allTariffs.value.filter(t => matches(t, type, areaId, transporterId, volumeId))
    return rows.find(t => !isSaved(t)) ?? rows[0] ?? null
  }

  return {
    load,
    clearSaved,
    registerSaved,
    hasActiveTriple,
    areaOptions,
    transporterOptions,
    volumeOptions,
    tariffFor,
    isSaved,
  }
}
