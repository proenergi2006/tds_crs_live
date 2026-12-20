<template>
  <FormModal
    :open="open"
    title="Data Logistik Customer (Onboarding)"
    description="Profil logistik yang diisi customer sendiri saat onboarding."
    size="md"
    cancel-text="Tutup"
    submit-text="Muat data"
    submit-icon="MousePointerSquare"
    :submit-disabled="!customerLogistik"
    @close="emit('close')"
    @submit="emit('load')"
  >
    <div
      v-if="!customerLogistik || summaryRows.length === 0"
      class="rounded-lg border border-dashed border-line-strong bg-subtle px-4 py-6 text-center text-body"
    >
      Belum ada data logistik dari onboarding untuk customer ini.
    </div>

    <dl v-else class="divide-y divide-line rounded-lg border border-line bg-surface">
      <div
        v-for="item in summaryRows"
        :key="item.label"
        class="grid grid-cols-1 gap-1 px-4 py-2.5 sm:grid-cols-[12rem_minmax(0,1fr)] sm:gap-3"
      >
        <dt class="text-form-label text-ink-secondary">{{ item.label }}</dt>
        <dd class="break-words text-body text-ink">{{ item.value }}</dd>
      </div>
    </dl>
  </FormModal>
</template>

<script setup lang="ts">
import { computed } from "vue";

import FormModal from "@/components/SystemDesign/Form/FormModal.vue";
import { formatNumber } from "@/utils/format";
import {
  operatingHoursOptions,
  qualityCheckingOptions,
  quantityCheckingOptions,
  resolveOptionLabel,
  siteEnvironmentOptions,
  storageTypeOptions,
} from "@/pages/CustomerOnboarding/optionSets";

const props = defineProps<{ open: boolean; customerLogistik: Record<string, any> | null }>();

const emit = defineEmits<{ (e: "close"): void; (e: "load"): void }>();

function formatOptionValue(
  raw: unknown,
  otherRaw: unknown,
  options: Array<{ code?: string; value?: string; label: string }>,
): string | null {
  if (raw === null || raw === undefined || raw === "") return null;
  const values = Array.isArray(raw) ? raw : [raw];
  const labels = values
    .map((item) => {
      const value = String(item);
      if (value === "other") {
        const otherText = String(otherRaw ?? "").trim();
        return otherText || "Lainnya";
      }
      return resolveOptionLabel(value, options);
    })
    .filter(Boolean);
  return labels.length ? labels.join(", ") : null;
}

function formatTruckCapacity(minRaw: unknown, maxRaw: unknown): string | null {
  const hasMin = minRaw !== null && minRaw !== undefined && minRaw !== "";
  const hasMax = maxRaw !== null && maxRaw !== undefined && maxRaw !== "";
  if (!hasMin && !hasMax) return null;
  if (hasMin && hasMax) return `${minRaw}–${maxRaw} ton`;
  if (hasMin) return `Min ${minRaw} ton`;
  return `Maks ${maxRaw} ton`;
}

function formatOperatingHours(claim: Record<string, any>): string | null {
  const optionText = formatOptionValue(claim.operating_hours, claim.operating_hours_other, operatingHoursOptions);
  if (optionText) return optionText;
  if (claim.operational_hour_from || claim.operational_hour_to) {
    return [claim.operational_hour_from, claim.operational_hour_to].filter(Boolean).join(" - ");
  }
  return null;
}

const summaryRows = computed(() => {
  const claim = props.customerLogistik;
  if (!claim) return [];

  const candidates: { label: string; value: string | null }[] = [
    {
      label: "Lingkungan Site",
      value: formatOptionValue(claim.site_environment, claim.site_environment_other, siteEnvironmentOptions),
    },
    { label: "Catatan Lingkungan", value: claim.site_environment_notes || null },
    {
      label: "Tipe Penyimpanan",
      value: formatOptionValue(claim.storage_type, claim.storage_type_other, storageTypeOptions),
    },
    { label: "Catatan Penyimpanan", value: claim.storage_notes || null },
    { label: "Jam Operasional", value: formatOperatingHours(claim) },
    {
      label: "Metode Cek Kualitas",
      value: formatOptionValue(claim.quality_checking_method, null, qualityCheckingOptions),
    },
    { label: "Catatan Cek Kualitas", value: claim.quality_checking_notes || null },
    {
      label: "Metode Cek Kuantitas",
      value: formatOptionValue(claim.quantity_checking_method, null, quantityCheckingOptions),
    },
    { label: "Catatan Cek Kuantitas", value: claim.quantity_checking_notes || null },
    { label: "Kapasitas Truk", value: formatTruckCapacity(claim.max_truck_capacity_min, claim.max_truck_capacity_max) },
    {
      label: "Pengiriman via Kapal",
      value: claim.supports_vessel_delivery === true ? "Ya" : claim.supports_vessel_delivery === false ? "Tidak" : null,
    },
    {
      label: "Estimasi Volume Bulanan",
      value:
        claim.estimated_monthly_volume !== null &&
        claim.estimated_monthly_volume !== undefined &&
        claim.estimated_monthly_volume !== ""
          ? `${formatNumber(claim.estimated_monthly_volume)} m³`
          : null,
    },
    { label: "Catatan Produk", value: claim.product_notes || null },
  ];

  return candidates.filter(
    (item): item is { label: string; value: string } => !!item.value && String(item.value).trim() !== "",
  );
});
</script>
