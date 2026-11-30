<template>
  <FormModal
    :open="open"
    title="Pilih transportir"
    :description="`Transportir yang tersedia untuk moda ${transportTypeLabel(transportType)}.`"
    size="md"
    submit-text="Pilih"
    submit-icon="Check"
    :submit-disabled="pendingId === null"
    @close="emit('close')"
    @submit="confirm"
  >
    <div class="flex flex-col gap-3">
      <FormInput v-if="candidates.length > SEARCH_THRESHOLD" v-model="keyword" type="search" placeholder="Cari transportir" aria-label="Cari transportir" />

      <div
        v-if="visibleCandidates.length > 0"
        class="max-h-80 overflow-y-auto border border-slate-200 rounded-md divide-y divide-slate-200"
        role="radiogroup"
        aria-label="Transportir"
      >
        <label
          v-for="candidate in visibleCandidates"
          :key="candidate.id"
          class="flex items-center gap-3 px-3.5 py-2.5 transition cursor-pointer focus-within:ring-2 focus-within:ring-inset focus-within:ring-primary/30"
          :class="candidate.id === pendingId ? 'bg-primary/5' : 'hover:bg-slate-50'"
        >
          <input
            type="radio"
            name="tpo-carrier-modal"
            class="sr-only"
            :value="candidate.id"
            :checked="candidate.id === pendingId"
            @change="pendingId = candidate.id"
          />
          <span
            class="flex justify-center items-center border-2 rounded-full w-4 h-4 transition shrink-0"
            :class="candidate.id === pendingId ? 'border-primary' : 'border-slate-300'"
          >
            <span v-if="candidate.id === pendingId" class="bg-primary rounded-full w-2 h-2" />
          </span>
          <span class="flex flex-wrap items-center gap-x-2 gap-y-0.5 min-w-0 grow">
            <span class="text-body-strong">{{ candidate.name }}</span>
            <Badge v-if="candidate.matchesQuotation" variant="soft-success">Sesuai penawaran</Badge>
          </span>
          <span class="text-right text-caption shrink-0">{{ candidateInfo(candidate) }}</span>
        </label>
      </div>
      <p v-else class="text-caption">{{ candidates.length === 0 ? "Belum ada transportir untuk moda ini." : "Tidak ada transportir yang cocok." }}</p>
    </div>
  </FormModal>
</template>

<script setup lang="ts">
import { computed, ref, watch } from "vue";

import { FormInput } from "@/components/Base/Form";
import Badge from "@/components/SystemDesign/Data/Badge.vue";
import FormModal from "@/components/SystemDesign/Form/FormModal.vue";
import { formatCurrency, VOLUME_UNIT } from "@/utils/format";
import type { TransportTypeCode } from "@/types";
import { transportTypeLabel } from "../transportType";
import type { CarrierCandidate } from "./PoTransporterCarrierPicker.vue";

const SEARCH_THRESHOLD = 6;

const props = defineProps<{
  open: boolean;
  candidates: CarrierCandidate[];
  selectedId: number;
  transportType: TransportTypeCode;
}>();

const emit = defineEmits<{
  (e: "close"): void;
  (e: "select", id: number): void;
}>();

const pendingId = ref<number | null>(null);
const keyword = ref("");

const visibleCandidates = computed(() => {
  const term = keyword.value.trim().toLowerCase();

  return term === "" ? props.candidates : props.candidates.filter((candidate) => candidate.name.toLowerCase().includes(term));
});

watch(
  () => props.open,
  (isOpen) => {
    if (!isOpen) return;

    pendingId.value = props.selectedId > 0 ? props.selectedId : null;
    keyword.value = "";
  },
);

function candidateInfo(candidate: CarrierCandidate): string {
  if (candidate.tariffCount === 0 || candidate.minRate === null) return "Tanpa tarif aktif";

  return `${candidate.tariffCount} tarif aktif · mulai ${formatCurrency(candidate.minRate)}/${VOLUME_UNIT}`;
}

function confirm(): void {
  if (pendingId.value === null) return;

  emit("select", pendingId.value);
  emit("close");
}
</script>
