<template>
  <div>
    <div class="border-line bg-subtle px-4 py-2.5 border-y">
      <h2 class="text-overline !text-ink-secondary">Pengangkutan</h2>
    </div>

    <div class="flex flex-col gap-5 px-4 py-4">
      <p v-for="message in unusableMessages" :key="message" class="bg-warning-subtle px-3 py-2 rounded-md text-caption !text-warning-text">
        {{ message }}
      </p>

      <PoTransporterQuotationReference :legs="quotationLegs" :area-label="areaLabel" />

      <div class="items-start gap-6 grid grid-cols-1 md:grid-cols-[minmax(0,1fr)_minmax(0,2fr)]">
        <div>
          <FormLabel>
            Moda
            <RequiredAsterisk />
          </FormLabel>

          <div class="gap-0.5 grid grid-cols-2 bg-muted p-0.5 rounded-lg h-14" role="radiogroup" aria-label="Moda">
            <button
              v-for="option in TRANSPORT_TYPE_OPTIONS"
              :key="option.value"
              type="button"
              role="radio"
              :aria-checked="transportType === option.value"
              class="flex justify-center items-center rounded-md text-body transition"
              :class="transportType === option.value ? 'bg-surface shadow-sm text-body-strong' : 'text-ink-secondary hover:text-ink'"
              @click="emit('update:transportType', option.value)"
            >
              {{ option.label }}
            </button>
          </div>
          <small v-if="quotationMissing" class="block mt-1 text-caption !text-danger-text">Penawaran tidak mencatat harga transport untuk moda ini.</small>
          <small v-if="transportTypeError" class="block text-caption !text-danger-text">{{ transportTypeError }}</small>
        </div>

        <div>
          <FormLabel>
            Transportir
            <RequiredAsterisk />
          </FormLabel>

          <div class="gap-2 grid" :class="referenceCandidate ? 'grid-cols-2' : 'grid-cols-1'" role="radiogroup" aria-label="Transportir">
            <button
              v-if="referenceCandidate"
              type="button"
              role="radio"
              :aria-checked="usingReference"
              :class="[OPTION_CLASS, usingReference ? SELECTED_CLASS : IDLE_CLASS]"
              @click="emit('select-transporter', referenceCandidate.id)"
            >
              <span :class="[DOT_CLASS, usingReference ? 'border-primary' : 'border-line-strong']">
                <span v-if="usingReference" class="bg-primary rounded-full w-2 h-2" />
              </span>
              <span class="min-w-0">
                <span class="block truncate text-body-strong" :title="referenceCandidate.name">{{ referenceCandidate.name }}</span>
                <span class="block text-caption">Referensi penawaran</span>
              </span>
            </button>

            <button
              type="button"
              role="radio"
              :aria-checked="usingOther"
              :class="[OPTION_CLASS, usingOther ? SELECTED_CLASS : IDLE_CLASS]"
              @click="modalOpen = true"
            >
              <span :class="[DOT_CLASS, usingOther ? 'border-primary' : 'border-line-strong']">
                <span v-if="usingOther" class="bg-primary rounded-full w-2 h-2" />
              </span>
              <span class="min-w-0 grow">
                <span class="block truncate text-body-strong" :title="otherLabel">{{ otherLabel }}</span>
                <span class="block text-caption">{{ usingOther ? "Ubah pilihan" : "Pilih dari daftar" }}</span>
              </span>
              <Lucide icon="ChevronRight" class="w-4 h-4 text-ink-tertiary shrink-0" />
            </button>
          </div>

          <small v-if="transporterError" class="text-caption !text-danger-text">{{ transporterError }}</small>
        </div>
      </div>

      <div>
        <FormLabel>Tarif</FormLabel>

        <p v-if="franco" :class="HINT_CLASS">Tarif mengikuti COGS franco penawaran</p>

        <p v-else-if="!selectedCandidate" :class="HINT_CLASS">Pilih transportir dahulu.</p>

        <template v-else>
          <p v-if="tariffs.length === 0" class="mb-2 text-caption">
            Tidak ada tarif aktif untuk transportir dan moda ini; isi tarif sendiri.
          </p>

          <div class="gap-2 grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-3" role="radiogroup" aria-label="Tarif">
            <button
              v-for="tariff in tariffs"
              :key="tariff.id"
              type="button"
              role="radio"
              :aria-checked="tariffModel === String(tariff.id)"
              :class="[CARD_CLASS, tariffModel === String(tariff.id) ? SELECTED_CLASS : IDLE_CLASS]"
              @click="selectTariffOption(String(tariff.id))"
            >
              <span class="flex items-center gap-2">
                <span :class="[DOT_CLASS, tariffModel === String(tariff.id) ? 'border-primary' : 'border-line-strong']">
                  <span v-if="tariffModel === String(tariff.id)" class="bg-primary rounded-full w-2 h-2" />
                </span>
                <span class="text-body-strong">
                  {{ tariff.volume_class ? `Kelas volume ${formatNumber(tariff.volume_class.volume)} ${VOLUME_UNIT}` : "Tarif tunggal" }}
                </span>
              </span>
              <span class="mt-2 num-lg">
                {{ formatCurrency(tariff.rate) }}<span class="text-caption"> /{{ VOLUME_UNIT }}</span>
              </span>
              <span v-if="areaName" class="line-clamp-1 text-caption" :title="areaName">{{ areaName }}</span>
            </button>

            <div
              role="radio"
              tabindex="0"
              :aria-checked="tariffModel === 'manual'"
              :class="[CARD_CLASS, 'cursor-pointer', tariffModel === 'manual' ? SELECTED_CLASS : IDLE_CLASS]"
              @click="selectTariffOption('manual')"
              @keydown.enter.self.prevent="selectTariffOption('manual')"
              @keydown.space.self.prevent="selectTariffOption('manual')"
            >
              <span class="flex items-center gap-2">
                <span :class="[DOT_CLASS, tariffModel === 'manual' ? 'border-primary' : 'border-line-strong']">
                  <span v-if="tariffModel === 'manual'" class="bg-primary rounded-full w-2 h-2" />
                </span>
                <span class="text-body-strong">Isi tarif sendiri</span>
              </span>

              <span v-if="tariffModel !== 'manual'" class="mt-2 text-caption">Satu tarif per {{ VOLUME_UNIT }} untuk semua produk.</span>

              <div v-else class="mt-2 w-full" @click.stop>
                <NumberField
                  id="tpo-manual-rate"
                  :model-value="manualRate"
                  prefix="Rp"
                  :suffix="`/${VOLUME_UNIT}`"
                  :decimals="2"
                  :min="0"
                  aria-label="Tarif per m³"
                  :error="manualRateError"
                  @update:model-value="emit('update:manualRate', typeof $event === 'number' ? $event : null)"
                />
                <small v-if="manualMixed" class="block mt-1 text-caption">
                  Tarif tersimpan berbeda per produk; menyimpan akan menyamakannya.
                </small>
              </div>
            </div>
          </div>

          <small v-if="tariffError" class="block text-caption !text-danger-text">{{ tariffError }}</small>
        </template>
      </div>

      <p v-if="franco && francoMissing.length > 0" class="text-caption !text-warning-text">
        COGS transport franco {{ francoMissing.join(", ") }} tidak ada di penawaran.
      </p>

      <small v-if="otherError" class="text-caption !text-danger-text">{{ otherError }}</small>

      <div v-if="selectedVolume > 0" class="flex flex-wrap justify-between items-baseline gap-x-4 gap-y-1 bg-subtle px-3.5 py-3 border border-line rounded-md">
        <span class="num-sm">
          <template v-if="uniformRate !== null">{{ formatCurrency(uniformRate) }}/{{ VOLUME_UNIT }} × </template>{{ formatVolume(selectedVolume) }}
        </span>
        <span class="flex items-baseline gap-2">
          <span class="text-caption">Estimasi</span>
          <span class="num-lg" :class="estimate === null ? '!text-ink-tertiary' : ''">{{ estimate === null ? "—" : formatCurrency(estimate) }}</span>
        </span>
      </div>
    </div>

    <PoTransporterCarrierModal
      :open="modalOpen"
      :candidates="candidates"
      :selected-id="transporterId"
      :transport-type="transportType"
      @close="modalOpen = false"
      @select="emit('select-transporter', $event)"
    />
  </div>
</template>

<script setup lang="ts">
import { computed, ref } from "vue";

import { FormLabel } from "@/components/Base/Form";
import Lucide from "@/components/Base/Lucide";
import NumberField from "@/components/SystemDesign/Form/NumberField.vue";
import RequiredAsterisk from "@/components/SystemDesign/Form/RequiredAsterisk.vue";
import { formatCurrency, formatNumber, formatVolume, VOLUME_UNIT } from "@/utils/format";
import type { PoTransporterOptionTariff, PoTransporterQuotationLeg, PoTransporterRateMode, TransportTypeCode } from "@/types";
import { TRANSPORT_TYPE_LABEL } from "../transportType";
import PoTransporterCarrierModal from "./PoTransporterCarrierModal.vue";
import PoTransporterQuotationReference from "./PoTransporterQuotationReference.vue";

export interface CarrierCandidate {
  id: number;
  name: string;
  tariffCount: number;
  minRate: number | null;
  matchesQuotation: boolean;
}

const props = defineProps<{
  transportType: TransportTypeCode;
  transporterId: number;
  rateMode: PoTransporterRateMode;
  tariffId: number | null;
  manualRate: number | null;
  manualMixed: boolean;
  franco: boolean;
  francoMissing: string[];
  candidates: CarrierCandidate[];
  tariffs: PoTransporterOptionTariff[];
  quotationLegs: PoTransporterQuotationLeg[];
  areaLabel: string | null;
  areaName: string | null;
  unusableMessages: string[];
  transportTypeError: string;
  transporterError: string;
  tariffError: string;
  manualRateError: string;
  otherError: string;
  selectedVolume: number;
  estimate: number | null;
  uniformRate: number | null;
  quotationMissing: boolean;
}>();

const emit = defineEmits<{
  (e: "update:transportType", value: TransportTypeCode): void;
  (e: "select-transporter", id: number): void;
  (e: "select-tariff", id: number): void;
  (e: "select-manual"): void;
  (e: "update:manualRate", value: number | null): void;
}>();

const OPTION_CLASS = "flex h-14 items-center gap-3 rounded-md border px-3.5 text-left transition focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary/30";
const CARD_CLASS = "flex flex-col items-start rounded-md border px-3.5 py-3 text-left transition focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary/30";
const SELECTED_CLASS = "border-primary bg-primary/5";
const IDLE_CLASS = "border-line hover:bg-subtle";
const DOT_CLASS = "flex h-4 w-4 shrink-0 items-center justify-center rounded-full border-2 transition";
const HINT_CLASS = "rounded-md border border-dashed border-line px-3.5 py-3 text-caption";

const TRANSPORT_TYPE_OPTIONS: { value: TransportTypeCode; label: string }[] = [
  { value: "TRUCK", label: TRANSPORT_TYPE_LABEL.truck },
  { value: "VESSEL", label: TRANSPORT_TYPE_LABEL.vessel },
];

const modalOpen = ref(false);

const selectedCandidate = computed(() => props.candidates.find((candidate) => candidate.id === props.transporterId) ?? null);

const referenceCandidate = computed(() => props.candidates.find((candidate) => candidate.matchesQuotation) ?? null);

const usingReference = computed<boolean>(() => referenceCandidate.value !== null && referenceCandidate.value.id === props.transporterId);

const usingOther = computed<boolean>(() => selectedCandidate.value !== null && !usingReference.value);

const otherLabel = computed<string>(() => {
  if (usingOther.value) return selectedCandidate.value?.name ?? "";

  return referenceCandidate.value ? "Transportir lain" : "Pilih transportir";
});

const tariffModel = computed<string>(() => {
  if (props.rateMode === "manual") return "manual";

  return props.tariffId === null ? "" : String(props.tariffId);
});

function selectTariffOption(value: string): void {
  if (value === "manual") emit("select-manual");
  else emit("select-tariff", Number(value));
}
</script>
