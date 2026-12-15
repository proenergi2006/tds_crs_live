<template>
  <ConfirmDialog
    :open="modelValue"
    variant="danger"
    icon="Ban"
    icon-class="bg-danger/10 text-danger"
    title="Batalkan alokasi?"
    description="Stok teralokasi dikembalikan ke saldo. Delivery Plan kembali ke antrean Perlu Tindakan."
    confirm-text="Batalkan alokasi"
    cancel-text="Tutup"
    :loading="submitting"
    :confirm-disabled="!canSubmit"
    @close="close"
    @confirm="submit"
  >
    <div class="flex flex-col gap-4">
      <div v-if="allocation" class="flex flex-col gap-1 bg-subtle p-3 border border-line rounded-lg">
        <span class="text-overline">Stok yang dikembalikan</span>
        <span class="text-body-strong font-mono">{{ allocation.number }}</span>
        <div class="flex justify-between items-center gap-3 text-body">
          <span>{{ allocation.supplier?.name ?? "-" }}</span>
          <span class="num-sm">{{ formatVolume(totalVolume) }}</span>
        </div>
        <span class="text-caption"
          >{{ allocation.lines.length }} produk · {{ plan?.delivery_orders.length ?? 0 }} trip</span
        >
      </div>

      <div class="flex flex-col gap-1.5">
        <FormLabel for="cancel-allocation-reason">Alasan *</FormLabel>
        <FormTextarea
          id="cancel-allocation-reason"
          v-model="reason"
          rows="3"
          :maxlength="REASON_MAX_LENGTH"
          :class="inlineReasonError ? 'border-danger-border' : ''"
          @update:model-value="serverReasonError = ''"
        />
        <div class="flex justify-between items-start gap-3">
          <small v-if="inlineReasonError" class="text-caption !text-danger-text whitespace-pre-line">
            {{ inlineReasonError }}
          </small>
          <span v-else></span>
          <span class="text-caption">{{ reason.length }}/{{ REASON_MAX_LENGTH }}</span>
        </div>
      </div>

      <Alert v-if="errorMessage" variant="soft-danger" class="flex items-start gap-2">
        <Lucide icon="AlertTriangle" class="mt-0.5 w-4 h-4 shrink-0" />
        <span class="whitespace-pre-line">{{ errorMessage }}</span>
      </Alert>
    </div>
  </ConfirmDialog>
</template>

<script setup lang="ts">
import { computed, ref, watch } from "vue";
import axios from "axios";

import Alert from "@/components/Base/Alert";
import { FormLabel, FormTextarea } from "@/components/Base/Form";
import Lucide from "@/components/Base/Lucide";
import ConfirmDialog from "@/components/SystemDesign/Dialog/ConfirmDialog.vue";
import { useNotification } from "@/components/SystemDesign/Notification/useNotification";
import { formatVolume, toCents } from "@/utils/format";
import { actionErrorMessage } from "@/utils/http-error-route";
import type { ApiResponse, StockAllocationPlanDetail } from "@/types";

const props = defineProps<{ modelValue: boolean; plan: StockAllocationPlanDetail | null }>();

const emit = defineEmits<{
  (e: "update:modelValue", value: boolean): void;
  (e: "cancelled", plan: StockAllocationPlanDetail): void;
  (e: "stale"): void;
}>();

const { success, error: notifyError } = useNotification();

const REASON_MAX_LENGTH = 1000;

const reason = ref("");
const submitting = ref(false);
const errorMessage = ref<string | null>(null);
const serverReasonError = ref("");

const allocation = computed(() => props.plan?.allocation ?? null);

const totalVolume = computed<number>(() => {
  const lines = allocation.value?.lines ?? [];

  return lines.reduce((sum, line) => sum + toCents(Number(line.volume)), 0) / 100;
});

const trimmedReason = computed(() => reason.value.trim());

const reasonTooLong = computed(() => trimmedReason.value.length > REASON_MAX_LENGTH);

const canSubmit = computed(
  () => allocation.value !== null && trimmedReason.value !== "" && !reasonTooLong.value && !submitting.value,
);

const inlineReasonError = computed(() => {
  if (reasonTooLong.value) return `Alasan maksimal ${REASON_MAX_LENGTH} karakter.`;

  return serverReasonError.value;
});

watch(
  () => props.modelValue,
  () => resetState(),
);

function resetState(): void {
  reason.value = "";
  errorMessage.value = null;
  serverReasonError.value = "";
}

function close(): void {
  if (submitting.value) return;

  emit("update:modelValue", false);
}

async function submit(): Promise<void> {
  if (!allocation.value || !canSubmit.value) return;

  submitting.value = true;
  errorMessage.value = null;
  serverReasonError.value = "";

  try {
    const { data } = await axios.post<ApiResponse<StockAllocationPlanDetail>>(
      `/api/stock-allocations/${allocation.value.id}/cancel`,
      { reason: trimmedReason.value },
    );

    success("Berhasil", data.message);
    emit("cancelled", data.data);
    emit("update:modelValue", false);
  } catch (e: unknown) {
    const status = axios.isAxiosError(e) ? e.response?.status : undefined;
    const errors = axios.isAxiosError(e) && status === 422 ? e.response?.data?.errors : null;

    if (errors) {
      serverReasonError.value = errors.reason?.[0] ?? "";
      errorMessage.value = errors.reason ? null : "Harap periksa isian Anda.";
    } else if (status === 422) {
      errorMessage.value = actionErrorMessage(e, "Alokasi tidak bisa dibatalkan.");
    } else if (status === 409) {
      errorMessage.value = actionErrorMessage(e, "Alokasi tidak bisa dibatalkan.");
      emit("stale");
    } else if (status === 403 || status === 404) {
      notifyError("Gagal", actionErrorMessage(e, "Alokasi tidak bisa dibatalkan."));
      emit("stale");
      emit("update:modelValue", false);
    } else {
      errorMessage.value = "Gagal membatalkan alokasi.";
    }
  } finally {
    submitting.value = false;
  }
}
</script>
