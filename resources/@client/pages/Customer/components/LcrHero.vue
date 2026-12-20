<template>
  <section aria-label="Ringkasan LCR" class="overflow-hidden rounded-xl border border-line bg-surface shadow-sm">
    <div class="flex flex-wrap items-start justify-between gap-x-6 gap-y-3 px-5 py-4">
      <div class="flex min-w-0 flex-1 basis-[320px] flex-col gap-1.5">
        <h1 class="text-screen-title !text-ink [overflow-wrap:anywhere]">{{ detail.site_name }}</h1>
        <div v-if="detail.customer?.nama_perusahaan" class="text-body-lg !text-ink-secondary [overflow-wrap:anywhere]">
          {{ detail.customer.nama_perusahaan }}
        </div>
        <div v-if="addressText" class="text-body !text-ink-tertiary">{{ addressText }}</div>
      </div>
    </div>

    <dl
      v-if="metaCells.length"
      class="grid grid-cols-1 border-t border-line sm:[grid-template-columns:repeat(auto-fit,minmax(150px,1fr))]"
    >
      <div
        v-for="(cell, index) in metaCells"
        :key="cell.key"
        class="min-w-0 px-5 py-3"
        :class="index > 0 ? 'sm:border-l sm:border-line' : ''"
      >
        <dt class="text-overline">{{ cell.label }}</dt>
        <dd class="mt-0.5 min-w-0">
          <span v-if="cell.value" class="text-body-strong">{{ cell.value }}</span>
          <div v-if="cell.phones?.length" class="mt-0.5 flex flex-wrap gap-x-3">
            <a
              v-for="phone in cell.phones"
              :key="phone"
              :href="`tel:${phone}`"
              class="text-body !text-primary-text hover:underline"
            >
              {{ phone }}
            </a>
          </div>
        </dd>
      </div>
    </dl>
  </section>
</template>

<script setup lang="ts">
import { computed } from "vue";

import { formatDate } from "@/utils/format";

interface MetaCell {
  key: string;
  label: string;
  value: string;
  phones?: string[];
}

const props = withDefaults(defineProps<{ detail: any; wilayahAngkutName?: string }>(), { wilayahAngkutName: "-" });

const addressText = computed<string>(() => {
  const address = props.detail?.address;
  return [
    address?.address_line,
    address?.village?.name,
    address?.district?.name,
    address?.regency?.name,
    address?.province?.name,
    address?.postal_code,
  ]
    .filter(Boolean)
    .join(", ");
});

const metaCells = computed<MetaCell[]>(() => {
  const data = props.detail;
  const cells: MetaCell[] = [];

  if (data?.survey_date) cells.push({ key: "survey", label: "Tanggal survei", value: formatDate(data.survey_date) });
  if (data?.surveyor_names) cells.push({ key: "surveyor", label: "Surveyor", value: data.surveyor_names });

  const area = props.wilayahAngkutName;
  if (area && area !== "-") cells.push({ key: "area", label: "Wilayah angkut", value: area });

  if (data?.supports_vessel_delivery === true) cells.push({ key: "mode", label: "Moda", value: "Lewat kapal" });
  else if (data?.supports_vessel_delivery === false) cells.push({ key: "mode", label: "Moda", value: "Hanya truk" });

  const contact = data?.contact;
  if (contact) {
    const name = [contact.full_name, contact.position].filter(Boolean).join(" · ");
    const phones = [...new Set([contact.phone, contact.mobile].filter(Boolean))] as string[];
    if (name || phones.length) cells.push({ key: "contact", label: "Kontak lapangan", value: name, phones });
  }

  return cells;
});
</script>
