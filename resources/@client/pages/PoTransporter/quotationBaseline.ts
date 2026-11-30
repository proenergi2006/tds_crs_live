import type {
  PoTransporterOptionTariff,
  PoTransporterOptionTransporter,
  PoTransporterOptions,
  PoTransporterQuotationLeg,
  TransportTypeCode,
} from "@/types";

export interface PriceRange {
  min: number;
  max: number;
}

export function supportsTransportType(capability: string | null, type: TransportTypeCode): boolean {
  return capability === null || capability === "VESSEL_TRUCK" || capability === type;
}

export function usableLegFor(
  legs: PoTransporterQuotationLeg[],
  transporterId: number,
  transportType: TransportTypeCode,
): PoTransporterQuotationLeg | null {
  return legs.find((leg) => leg.usable && leg.transporter_id === transporterId && leg.transport_type === transportType) ?? null;
}

export function tariffsFor(
  tariffs: PoTransporterOptionTariff[],
  transporterId: number,
  transportType: TransportTypeCode,
): PoTransporterOptionTariff[] {
  return tariffs.filter((tariff) => tariff.transporter_id === transporterId && tariff.transport_type === transportType);
}

export function unusableMessagesFor(legs: PoTransporterQuotationLeg[], transportType: TransportTypeCode): string[] {
  return [
    ...new Set(
      legs
        .filter((leg) => !leg.usable && leg.transport_type === transportType && leg.unusable_reason)
        .map((leg) => `${leg.transporter_name}: ${leg.unusable_reason}`),
    ),
  ];
}

export function pickDefaultLeg(
  legs: PoTransporterQuotationLeg[],
  transporters: PoTransporterOptionTransporter[],
): PoTransporterQuotationLeg | null {
  return (
    legs.find(
      (leg) =>
        leg.usable &&
        transporters.some(
          (transporter) =>
            transporter.id === leg.transporter_id &&
            supportsTransportType(transporter.transport_capability, leg.transport_type),
        ),
    ) ?? null
  );
}

export function rangeOf(values: number[]): PriceRange | null {
  if (values.length === 0) return null;

  return { min: Math.min(...values), max: Math.max(...values) };
}

export function baselineFor(
  options: PoTransporterOptions,
  transportType: TransportTypeCode,
  itemIds: number[],
): PriceRange | null {
  if (options.basis === "franco") {
    return rangeOf(
      options.items.filter((item) => itemIds.includes(item.delivery_plan_item_id)).map((item) => item.transport_price),
    );
  }

  return rangeOf(options.quotation_legs.filter((leg) => leg.transport_type === transportType).map((leg) => leg.price));
}
