<template>
  <ConfirmDialog
    :open="open"
    :variant="returnsEverything ? 'danger' : 'primary'"
    :icon="returnsEverything ? 'Undo2' : 'Send'"
    :icon-class="returnsEverything ? 'bg-danger/10 text-danger' : 'bg-primary/10 text-primary'"
    :title="returnsEverything ? 'Kembalikan seluruh volume' : 'Ajukan alokasi stok'"
    :description="schedule?.header.number ?? ''"
    :confirm-text="confirmText"
    :loading="submitting"
    :confirm-disabled="submitting"
    @close="close"
    @confirm="submit"
  >
    <div class="flex flex-col gap-4">
      <div class="flex flex-col gap-2 bg-subtle p-3 border border-line rounded-lg">
        <div v-if="!returnsEverything" class="flex justify-between items-baseline gap-3">
          <span class="text-body">Diajukan</span>
          <span class="num-sm">{{ formatVolume(splitCents / 100) }} · {{ tripsCount }} DO</span>
        </div>

        <template v-if="hasRemainder">
          <div class="flex justify-between items-baseline gap-3">
            <span class="text-body">Dikembalikan</span>
            <span class="num-sm text-right">{{ formatVolume(remainderCents / 100) }} ke sisa PO Customer</span>
          </div>
          <div v-for="item in remainders" :key="item.id" class="flex justify-between items-baseline gap-3 pl-3">
            <span class="text-caption break-words">{{ item.label }}</span>
            <span class="num-sm whitespace-nowrap">{{ formatVolume(item.cents / 100) }}</span>
          </div>
        </template>
      </div>

      <template v-if="hasRemainder">
        <Listbox
          :model-value="form.reasonCode"
          :options="[...DELIVERY_PLAN_RETURN_REASON_OPTIONS]"
          label="Alasan"
          required
          placeholder="Pilih alasan"
          :disabled="submitting"
          :error="reasonError"
          @update:model-value="
            (val) => {
              form.reasonCode = (val as DeliveryPlanVolumeReturnReason | null) ?? '';
              serverErrors.reason_code = '';
            }
          "
        />

        <div class="flex flex-col gap-1.5">
          <FormLabel for="allocation-return-notes">{{ notesRequired ? "Catatan *" : "Catatan" }}</FormLabel>
          <FormTextarea
            id="allocation-return-notes"
            v-model="form.notes"
            rows="3"
            :maxlength="NOTES_MAX_LENGTH"
            :disabled="submitting"
            :class="notesError ? 'border-danger-border' : ''"
            @update:model-value="serverErrors.notes = ''"
          />
          <small v-if="notesError" class="text-caption !text-danger-text">{{ notesError }}</small>
        </div>
      </template>

      <Alert v-if="errorMessage" variant="soft-danger" class="flex items-start gap-2">
        <Lucide icon="AlertTriangle" class="mt-0.5 w-4 h-4 shrink-0" />
        <span class="whitespace-pre-line">{{ errorMessage }}</span>
      </Alert>
    </div>
  </ConfirmDialog>
</template>

<script setup lang="ts">
import { computed, reactive, ref, watch } from "vue";
import { useVuelidate } from "@vuelidate/core";
import { helpers, maxLength } from "@vuelidate/validators";
import axios from "axios";

import Alert from "@/components/Base/Alert";
import { FormLabel, FormTextarea } from "@/components/Base/Form";
import Lucide from "@/components/Base/Lucide";
import ConfirmDialog from "@/components/SystemDesign/Dialog/ConfirmDialog.vue";
import Listbox from "@/components/SystemDesign/Form/Listbox.vue";
import { useNotification } from "@/components/SystemDesign/Notification/useNotification";
import { deliveryProductLabel } from "@/utils/delivery-product";
import { formatVolume, toCents } from "@/utils/format";
import { actionErrorMessage } from "@/utils/http-error-route";
import type { ApiResponse, DeliveryPlanVolumeReturnReason, DeliverySchedule } from "@/types";

import { DELIVERY_PLAN_RETURN_REASON_OPTIONS } from "../status";

const props = defineProps<{ open: boolean; schedule: DeliverySchedule | null }>();

const emit = defineEmits<{ (e: "close"): void; (e: "submitted"): void; (e: "stale"): void }>();

const { success, error: notifyError } = useNotification();

const NOTES_MAX_LENGTH = 1000;
const FAILED_MESSAGE = "Gagal mengajukan alokasi stok.";

const form = reactive<{ reasonCode: DeliveryPlanVolumeReturnReason | ""; notes: string }>({
  reasonCode: "",
  notes: "",
});
const submitting = ref(false);
const errorMessage = ref("");
const serverErrors = reactive({ reason_code: "", notes: "" });

const items = computed(() => props.schedule?.header.items ?? []);

const tripsCount = computed(() => props.schedule?.rows.length ?? 0);

const splitCents = computed(() => items.value.reduce((sum, item) => sum + toCents(item.split_volume), 0));

const remainders = computed(() =>
  items.value
    .filter((item) => toCents(item.remaining) > 0)
    .map((item) => ({
      id: item.delivery_plan_item_id,
      label: deliveryProductLabel(item.product),
      cents: toCents(item.remaining),
    })),
);

const remainderCents = computed(() => remainders.value.reduce((sum, item) => sum + item.cents, 0));

const hasRemainder = computed(() => remainderCents.value > 0);

const returnsEverything = computed(() => hasRemainder.value && splitCents.value === 0);

const confirmText = computed(() => {
  if (returnsEverything.value) return "Kembalikan";

  return hasRemainder.value ? "Ajukan & kembalikan" : "Ajukan";
});

const notesRequired = computed(() => form.reasonCode === "other");

const rules = computed(() => ({
  reasonCode: {
    required: helpers.withMessage(
      "Alasan pengembalian wajib dipilih.",
      (value: string) => !hasRemainder.value || value !== "",
    ),
  },
  notes: {
    required: helpers.withMessage(
      "Catatan wajib diisi untuk alasan Lainnya.",
      (value: string) => !hasRemainder.value || !notesRequired.value || value.trim() !== "",
    ),
    maxLength: helpers.withMessage("Catatan maksimal 1.000 karakter.", maxLength(NOTES_MAX_LENGTH)),
  },
}));

const v$ = useVuelidate(rules, form);

const reasonError = computed(() => serverErrors.reason_code || String(v$.value.reasonCode.$errors[0]?.$message ?? ""));

const notesError = computed(() => serverErrors.notes || String(v$.value.notes.$errors[0]?.$message ?? ""));

watch(
  () => props.open,
  () => resetState(),
);

function resetState(): void {
  form.reasonCode = "";
  form.notes = "";
  clearErrors();
  v$.value.$reset();
}

function clearErrors(): void {
  errorMessage.value = "";
  serverErrors.reason_code = "";
  serverErrors.notes = "";
}

function close(): void {
  if (submitting.value) return;

  emit("close");
}

async function submit(): Promise<void> {
  if (!props.schedule || submitting.value) return;

  clearErrors();

  if (!(await v$.value.$validate())) {
    notifyError("Gagal", "Harap periksa isian Anda.");
    return;
  }

  submitting.value = true;

  try {
    const { data } = await axios.post<ApiResponse<DeliverySchedule>>(
      `/api/delivery-plans/${props.schedule.header.id}/allocation-submission`,
      {
        ...(hasRemainder.value ? { reason_code: form.reasonCode, notes: form.notes.trim() || null } : {}),
        returned_volume: remainderCents.value / 100,
      },
    );

    success("Berhasil", data.message);
    emit("close");
    emit("submitted");
  } catch (e: unknown) {
    handleSubmitError(e);
  } finally {
    submitting.value = false;
  }
}

function handleSubmitError(e: unknown): void {
  const status = axios.isAxiosError(e) ? e.response?.status : undefined;
  const errors: Record<string, string[]> | undefined = axios.isAxiosError(e) ? e.response?.data?.errors : undefined;
  const message = actionErrorMessage(e, FAILED_MESSAGE);
  const isOutdated = status === 403 || status === 404 || status === 409 || (status === 422 && !hasRemainder.value);

  notifyError("Gagal", message);

  if (isOutdated) {
    emit("close");
    emit("stale");
    return;
  }

  if (status !== 422 || !errors) {
    errorMessage.value = message;
    return;
  }

  serverErrors.reason_code = errors.reason_code?.[0] ?? "";
  serverErrors.notes = errors.notes?.[0] ?? "";
  errorMessage.value = errors.returned_volume?.[0] ?? "";
}
</script>
