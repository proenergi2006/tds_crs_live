<template>
  <CardSection v-if="state === 'C' && plan.allocation" title="Stock Allocation" flush>
    <template v-if="canManage" #action>
      <span :title="plan.allocation.cancel_blocker ?? undefined">
        <Button
          type="button"
          variant="soft-secondary"
          class="inline-flex items-center gap-2"
          :class="plan.allocation.abilities.cancel ? '' : 'pointer-events-none'"
          :disabled="!plan.allocation.abilities.cancel"
          @click="emit('cancel')"
        >
          <Lucide icon="Ban" class="w-4 h-4" />
          Batalkan alokasi
        </Button>
      </span>
    </template>

    <div v-if="errorMessage" class="px-5 pt-4">
      <Alert variant="soft-danger" class="flex items-start gap-2">
        <Lucide icon="AlertTriangle" class="mt-0.5 w-4 h-4 shrink-0" />
        <span class="whitespace-pre-line">{{ errorMessage }}</span>
      </Alert>
    </div>

    <div class="flex flex-wrap items-center gap-6 px-5 py-4">
      <div class="flex-1 basis-[280px] min-w-0">
        <div class="flex flex-wrap items-center gap-2.5">
          <h2 class="text-card-title font-mono">{{ plan.allocation.number }}</h2>
          <Badge variant="soft-success">Selesai</Badge>
        </div>

        <div class="mt-3.5 text-overline">Supplier sumber stok</div>
        <div class="text-body-strong">{{ plan.allocation.supplier?.name ?? "-" }}</div>

        <div v-if="plan.allocation.completed_at" class="mt-1 text-caption">
          Dialokasikan {{ formatDateTime(plan.allocation.completed_at) }}
          <template v-if="plan.allocation.completer"> · {{ plan.allocation.completer.name }}</template>
        </div>
      </div>

      <div class="text-right">
        <div class="text-caption">Volume teralokasi</div>
        <div class="num-display">{{ formatVolume(totalVolume) }}</div>
      </div>
    </div>

    <div class="border-line border-t">
      <table class="w-full text-body">
        <thead>
          <tr class="bg-subtle text-caption text-left">
            <th class="px-5 py-2 font-medium">Produk</th>
            <th class="px-5 py-2 font-medium text-right">Volume</th>
          </tr>
        </thead>
        <tbody>
          <tr v-for="line in plan.allocation.lines" :key="line.product.id" class="border-line border-t">
            <td class="px-5 py-2">{{ line.product.label }}</td>
            <td class="px-5 py-2 text-right num-sm">{{ formatVolume(Number(line.volume)) }}</td>
          </tr>
        </tbody>
      </table>
    </div>

    <div v-if="plan.allocation.cancel_blocker" class="px-5 py-4 border-line border-t">
      <Alert variant="soft-secondary" class="flex items-start gap-2">
        <Lucide icon="Info" class="mt-0.5 w-4 h-4 shrink-0" />
        <span class="whitespace-pre-line">Tidak bisa dibatalkan: {{ plan.allocation.cancel_blocker }}</span>
      </Alert>
    </div>
  </CardSection>

  <CardSection v-else-if="state === 'B'" title="Sumber stok">
    <Alert v-if="errorMessage" variant="soft-danger" class="flex items-start gap-2 mb-3">
      <Lucide icon="AlertTriangle" class="mt-0.5 w-4 h-4 shrink-0" />
      <span class="whitespace-pre-line">{{ errorMessage }}</span>
    </Alert>

    <Alert variant="soft-secondary" class="flex items-start gap-2">
      <Lucide icon="Info" class="mt-0.5 w-4 h-4 shrink-0" />
      <span class="whitespace-pre-line">{{ plan.allocate.blocker }}</span>
    </Alert>
  </CardSection>

  <CardSection v-else title="Sumber stok">
    <Alert v-if="errorMessage" variant="soft-danger" class="flex items-start gap-2 mb-3">
      <Lucide icon="AlertTriangle" class="mt-0.5 w-4 h-4 shrink-0" />
      <span class="whitespace-pre-line">{{ errorMessage }}</span>
    </Alert>

    <div
      v-if="balancesState === 'loading' || balancesState === 'idle'"
      class="space-y-2 animate-pulse"
      aria-busy="true"
    >
      <div class="bg-muted rounded-lg h-16"></div>
      <div class="bg-muted rounded-lg h-16"></div>
    </div>

    <div v-else-if="balancesState === 'error'" class="flex flex-col items-start gap-3">
      <Alert variant="soft-danger" class="flex items-start gap-2 w-full">
        <Lucide icon="AlertTriangle" class="mt-0.5 w-4 h-4 shrink-0" />
        <span>Saldo stok tidak dapat dimuat</span>
      </Alert>
      <Button type="button" variant="outline-secondary" @click="emit('retry-balances')">Coba lagi</Button>
    </div>

    <div v-else class="flex flex-col gap-2.5">
      <div class="text-overline">Pilih supplier</div>

      <div class="gap-2.5 grid grid-cols-1 md:grid-cols-2">
        <div
          v-for="option in supplierOptions"
          :key="option.supplier.id"
          class="min-w-0"
          :title="option.ok ? undefined : 'Stok tidak cukup untuk seluruh Delivery Plan'"
        >
          <button
            type="button"
            role="radio"
            :aria-checked="selectedSupplierId === option.supplier.id"
            :disabled="!option.ok || submitting"
            :class="
              twMerge(
                'grid grid-cols-[auto_minmax(0,1fr)] content-start gap-x-3 gap-y-1.5 px-4 py-3 border rounded-lg w-full h-full text-left transition',
                selectedSupplierId === option.supplier.id
                  ? 'border-primary bg-primary/5'
                  : 'border-line hover:bg-subtle',
                !option.ok && 'opacity-60 cursor-not-allowed hover:bg-transparent',
              )
            "
            @click="select(option)"
          >
            <span
              class="flex justify-center items-center mt-0.5 border-2 rounded-full w-4 h-4 shrink-0 transition"
              :class="selectedSupplierId === option.supplier.id ? 'border-primary' : 'border-line-strong'"
            >
              <span v-if="selectedSupplierId === option.supplier.id" class="bg-primary rounded-full w-2 h-2" />
            </span>

            <span :class="option.ok ? 'text-body-strong' : 'text-body'">{{ option.supplier.name }}</span>

            <span class="flex flex-col gap-0.5 col-start-2">
              <span v-for="line in option.lines" :key="line.product.id" class="flex justify-between gap-3 text-caption">
                <span>{{ line.product.label }}</span>
                <span :class="line.short === 0 ? '!text-success-text' : '!text-danger-text'">
                  <template v-if="line.short === 0">{{ formatVolume(line.onHand) }} · cukup</template>
                  <template v-else>{{ formatVolume(line.onHand) }} · kurang {{ formatVolume(line.short) }}</template>
                </span>
              </span>
            </span>
          </button>
        </div>
      </div>

      <small v-if="supplierError" class="text-caption !text-danger-text">{{ supplierError }}</small>

      <Alert v-if="!hasEligibleSupplier" variant="soft-danger" class="flex items-start gap-2">
        <Lucide icon="AlertTriangle" class="mt-0.5 w-4 h-4 shrink-0" />
        <span>
          Tidak ada supplier dengan stok cukup untuk seluruh kebutuhan. Alokasi ditolak sampai Good Receipt.
        </span>
      </Alert>
    </div>

    <template #footer>
      <div class="flex justify-end">
        <span :title="allocateTitle">
          <Button
            type="button"
            variant="primary"
            class="inline-flex items-center gap-2"
            :class="allocateDisabled ? 'pointer-events-none' : ''"
            :disabled="allocateDisabled"
            @click="submit"
          >
            <LoadingIcon v-if="submitting" icon="oval" color="white" class="w-4 h-4" />
            <Lucide v-else icon="Boxes" class="w-4 h-4" />
            Alokasikan
          </Button>
        </span>
      </div>
    </template>
  </CardSection>
</template>

<script setup lang="ts">
import { computed, ref, watch } from "vue";

import Alert from "@/components/Base/Alert";
import Button from "@/components/Base/Button";
import LoadingIcon from "@/components/Base/LoadingIcon";
import Lucide from "@/components/Base/Lucide";
import Badge from "@/components/SystemDesign/Data/Badge.vue";
import CardSection from "@/components/SystemDesign/Page/CardSection.vue";
import { useAuthStore } from "@/stores/auth";
import { formatDateTime, formatVolume, toCents } from "@/utils/format";
import { twMerge } from "@/utils/tw-merge";
import type { PlanSupplierOption, StockAllocationPlanDetail } from "@/types";

import { autoSelectSupplierId } from "../stockAvailability";

const props = defineProps<{
  plan: StockAllocationPlanDetail;
  supplierOptions: PlanSupplierOption[];
  balancesState: "idle" | "loading" | "ready" | "error";
  submitting: boolean;
  errorMessage: string | null;
  supplierError: string;
}>();

const emit = defineEmits<{
  (e: "allocate", supplierId: number): void;
  (e: "cancel"): void;
  (e: "retry-balances"): void;
}>();

const auth = useAuthStore();

const selectedSupplierId = ref<number | null>(null);

const state = computed<"A" | "B" | "C">(() => {
  if (props.plan.allocation) return "C";

  return props.plan.allocate.can_allocate ? "A" : "B";
});

const canManage = computed<boolean>(() => auth.can("stock-allocation.manage"));

const hasEligibleSupplier = computed<boolean>(() => props.supplierOptions.some((option) => option.ok));

const allocateDisabled = computed<boolean>(
  () => selectedSupplierId.value === null || props.submitting || props.balancesState !== "ready",
);

const allocateTitle = computed<string | undefined>(() => {
  if (props.balancesState !== "ready") return "Saldo stok belum tersedia";

  if (!hasEligibleSupplier.value) return "Tidak ada supplier dengan stok cukup";

  if (selectedSupplierId.value === null) return "Pilih supplier terlebih dahulu";

  return undefined;
});

const totalVolume = computed<number>(() => {
  const lines = props.plan.allocation?.lines ?? [];

  return lines.reduce((sum, line) => sum + toCents(Number(line.volume)), 0) / 100;
});

watch(
  () => props.supplierOptions,
  (options) => {
    const selected = options.find((option) => option.supplier.id === selectedSupplierId.value);

    if (!selected || !selected.ok) selectedSupplierId.value = autoSelectSupplierId(options);
  },
  { immediate: true },
);

function select(option: PlanSupplierOption): void {
  if (!option.ok || props.submitting) return;

  selectedSupplierId.value = option.supplier.id;
}

function submit(): void {
  if (selectedSupplierId.value === null || props.submitting) return;

  emit("allocate", selectedSupplierId.value);
}
</script>
