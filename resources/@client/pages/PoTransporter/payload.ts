import type {
  DeliveryTransportType,
  PoTransporterFormInput,
  PoTransporterPayload,
  PoTransporterRateVariant,
  DeliveryOrderTransportFormValues,
  DeliveryOrderTransportPayload,
} from '@/types'

export function ppnRateToPercent(rate: number): number {
  return Math.round(rate * 10000) / 100
}

export function combineDateTime(date: string, time: string): string | null {
  if (!date) return null

  return `${date} ${time || '00:00'}:00`
}

export function splitDateTime(value: string | null): { date: string; time: string } {
  if (!value) return { date: '', time: '' }

  const [date = '', time = ''] = value.split(/[ T]/)

  return { date, time: time.slice(0, 5) }
}

export function buildPoTransporterPayload(
  input: PoTransporterFormInput,
  variant: PoTransporterRateVariant,
  deliveryOrderItemIds: number[],
  manualRates: Record<number, number | null> = {},
): PoTransporterPayload {
  const payload: PoTransporterPayload = {
    transporter_id: input.transporterId,
    transport_type: input.transportType,
    trip_ids: input.tripIds,
  }

  if (variant === 'tariff' && input.tariffId !== null) {
    payload.transport_tariff_id = input.tariffId
  }

  if (variant === 'manual') {
    const rates = deliveryOrderItemIds.flatMap((itemId) => {
      const rate = manualRates[itemId]

      return typeof rate === 'number' ? [{ delivery_plan_item_id: itemId, rate: Number(rate.toFixed(2)) }] : []
    })

    if (rates.length > 0) payload.manual_rates = rates
  }

  return payload
}

export function buildDeliveryOrderTransportPayload(
  current: DeliveryOrderTransportFormValues,
  original: DeliveryOrderTransportFormValues,
  type: DeliveryTransportType,
): DeliveryOrderTransportPayload {
  const payload: DeliveryOrderTransportPayload = {}

  if (current.unitId !== original.unitId) {
    if (type === 'truck') payload.truck_id = current.unitId
    else payload.vessel_id = current.unitId
  }

  if (current.driverId !== original.driverId) {
    payload.driver_personnel_id = current.driverId
  }

  const loading = combineDateTime(current.loadingDate, current.loadingTime)
  if (loading !== combineDateTime(original.loadingDate, original.loadingTime)) {
    payload.estimated_loading_at = loading
  }

  const arrival = combineDateTime(current.arrivalDate, current.arrivalTime)
  if (arrival !== combineDateTime(original.arrivalDate, original.arrivalTime)) {
    payload.estimated_arrival_at = arrival
  }

  return payload
}
