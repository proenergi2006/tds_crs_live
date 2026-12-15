<template>
  <ConfirmDialog
    :open="modelValue"
    variant="danger"
    icon="Undo2"
    icon-class="bg-danger/10 text-danger"
    title="Kembalikan ke Logistik?"
    :description="plan?.delivery_plan.number ?? ''"
    confirm-text="Kembalikan"
    :loading="submitting"
    :confirm-disabled="submitting"
    @close="close"
    @confirm="submit"
  >
    <div class="flex flex-col gap-4">
      <div class="flex flex-col gap-1.5">
        <FormLabel for="reject-allocation-notes">Catatan *</FormLabel>
        <FormTextarea
          id="reject-allocation-notes"
          v-model="form.notes"
          rows="3"
          :maxlength="NOTES_MAX_LENGTH"
          :disabled="submitting"
          :class="notesError ? 'border-danger-border' : ''"
          @update:model-value="serverNotesError = ''"
        />
        <div class="flex justify-between items-start gap-3">
          <small v-if="notesError" class="text-caption !text-danger-text">{{ notesError }}</small>
          <span v-else></span>
          <span class="text-caption">{{ form.notes.length }}/{{ NOTES_MAX_LENGTH }}</span>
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
import { computed, reactive, ref, watch } from "vue";
import { useVuelidate } from "@vuelidate/core";
import { helpers, maxLength } from "@vuelidate/validators";
import axios from "axios";

import Alert from "@/components/Base/Alert";
import { FormLabel, FormTextarea } from "@/components/Base/Form";
import Lucide from "@/components/Base/Lucide";
import ConfirmDialog from "@/components/SystemDesign/Dialog/ConfirmDialog.vue";
import { useNotification } from "@/components/SystemDesign/Notification/useNotification";
import { actionErrorMessage } from "@/utils/http-error-route";
import type { ApiResponse, StockAllocationPlanDetail } from "@/types";

const props = defineProps<{ modelValue: boolean; plan: StockAllocationPlanDetail | null }>();

const emit = defineEmits<{
  (e: "update:modelValue", value: boolean): void;
  (e: "rejected"): void;
  (e: "stale"): void;
}>();

const { success, error: notifyError } = useNotification();

const NOTES_MAX_LENGTH = 1000;
const FAILED_MESSAGE = "Gagal mengembalikan Delivery Plan ke Logistik.";

const form = reactive({ notes: "" });
const submitting = ref(false);
const errorMessage = ref("");
const serverNotesError = ref("");

const rules = {
  notes: {
    required: helpers.withMessage("Catatan pengembalian wajib diisi.", (value: string) => value.trim() !== ""),
    maxLength: helpers.withMessage("Catatan pengembalian maksimal 1.000 karakter.", maxLength(NOTES_MAX_LENGTH)),
  },
};

const v$ = useVuelidate(rules, form);

const notesError = computed(() => serverNotesError.value || String(v$.value.notes.$errors[0]?.$message ?? ""));

watch(
  () => props.modelValue,
  () => resetState(),
);

function resetState(): void {
  form.notes = "";
  errorMessage.value = "";
  serverNotesError.value = "";
  v$.value.$reset();
}

function close(): void {
  if (submitting.value) return;

  emit("update:modelValue", false);
}

async function submit(): Promise<void> {
  if (!props.plan || submitting.value) return;

  errorMessage.value = "";
  serverNotesError.value = "";

  if (!(await v$.value.$validate())) {
    notifyError("Gagal", "Harap periksa isian Anda.");
    return;
  }

  submitting.value = true;

  try {
    const { data } = await axios.post<ApiResponse<StockAllocationPlanDetail>>(
      `/api/stock-allocation-plans/${props.plan.delivery_plan.id}/reject`,
      { notes: form.notes.trim() },
    );

    success("Berhasil", data.message);
    emit("update:modelValue", false);
    emit("rejected");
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

  notifyError("Gagal", message);

  if (status === 403 || status === 404 || status === 409) {
    emit("update:modelValue", false);
    emit("stale");
    return;
  }

  if (status === 422 && errors?.notes) {
    serverNotesError.value = errors.notes[0] ?? "";
    return;
  }

  errorMessage.value = message;
}
</script>
