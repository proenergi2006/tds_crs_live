import type { DeliveryTransportType, TransportTypeCode } from '@/types'

export const TRANSPORT_TYPE_LABEL: Record<DeliveryTransportType, string> = {
  truck: 'Truk',
  vessel: 'Kapal',
}

const TO_CODE: Record<DeliveryTransportType, TransportTypeCode> = {
  truck: 'TRUCK',
  vessel: 'VESSEL',
}

const FROM_CODE: Record<TransportTypeCode, DeliveryTransportType> = {
  TRUCK: 'truck',
  VESSEL: 'vessel',
}

export function toTransportTypeCode(type: DeliveryTransportType): TransportTypeCode {
  return TO_CODE[type]
}

export function fromTransportTypeCode(code: TransportTypeCode): DeliveryTransportType {
  return FROM_CODE[code]
}

export function transportTypeLabel(type: DeliveryTransportType | TransportTypeCode | null): string {
  if (!type) return '-'

  return TRANSPORT_TYPE_LABEL[type.toLowerCase() as DeliveryTransportType] ?? '-'
}
