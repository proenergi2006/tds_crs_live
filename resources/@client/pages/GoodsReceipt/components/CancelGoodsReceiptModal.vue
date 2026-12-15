<template>
  <FormModal
    :open="open"
    title="Batalkan Goods Receipt"
    submit-text="Batalkan GR"
    submit-icon="XCircle"
    :loading="submitting"
    :error="formError"
    @close="emit('close')"
    @submit="submit"
  >
    <div class="space-y-4">
      <p class="text-body">Volume diakui dikembalikan ke sisa PO dan saldo On Hand dikurangi.</p>

      <div>
        <FormLabel for="cancel-gr-reason"
          >Alasan
          <RequiredAsterisk />
        </FormLabel>
        <FormTextarea
          id="cancel-gr-reason"
          v-model="form.reason"
          :rows="3"
          placeholder="Alasan pembatalan"
          :disabled="submitting"
          :class="v$.reason.$error || serverErrors.reason ? 'border-danger-border' : ''"
        />
        <small v-if="v$.reason.$error" class="block input-error-text">{{ v$.reason.$errors[0]?.$message }}</small>
        <small v-else-if="serverErrors.reason" class="block input-error-text">{{ serverErrors.reason }}</small>
      </div>
    </div>
  </FormModal>
</template>

<script setup lang="ts">
import { reactive, ref, toRefs, watch } from "vue";
import { useVuelidate } from "@vuelidate/core";
import { helpers } from "@vuelidate/validators";
import axios from "axios";

import { FormLabel, FormTextarea } from "@/components/Base/Form";
import FormModal from "@/components/SystemDesign/Form/FormModal.vue";
import RequiredAsterisk from "@/components/SystemDesign/Form/RequiredAsterisk.vue";
import { useNotification } from "@/components/SystemDesign/Notification/useNotification";
import { actionErrorMessage } from "@/utils/http-error-route";
import type { ApiResponse, GoodsReceiptDetail } from "@/types";

const props = defineProps<{ open: boolean; goodsReceiptId: number }>();

const emit = defineEmits<{ (e: "close"): void; (e: "saved"): void }>();

const { success, error: notifyError } = useNotification();

const form = reactive({ reason: "" });

const serverErrors = ref<Record<string, string>>({});
const formError = ref<string | null>(null);
const submitting = ref(false);

const rules = {
  reason: { required: helpers.withMessage("Alasan wajib diisi", (value: string) => value.trim() !== "") },
};

const v$ = useVuelidate(rules, toRefs(form));

watch(
  () => props.open,
  () => resetForm(),
);

function resetForm(): void {
  form.reason = "";
  serverErrors.value = {};
  formError.value = null;
  v$.value.$reset();
}

async function submit(): Promise<void> {
  serverErrors.value = {};
  formError.value = null;

  if (!(await v$.value.$validate())) return;

  submitting.value = true;
  try {
    const { data } = await axios.post<ApiResponse<GoodsReceiptDetail>>(
      `/api/goods-receipts/${props.goodsReceiptId}/cancel`,
      { reason: form.reason.trim() },
    );
    success("Berhasil", data.message || "Goods Receipt dibatalkan.");
    emit("saved");
    emit("close");
  } catch (e: any) {
    const status = e.response?.status;
    const errors: Record<string, string[]> | undefined = e.response?.data?.errors;

    if (status === 422 && errors && Object.keys(errors).length > 0) {
      serverErrors.value = Object.fromEntries(
        Object.entries(errors)
          .filter(([key]) => key === "reason")
          .map(([key, messages]) => [key, messages[0] ?? ""]),
      );
      formError.value =
        Object.entries(errors)
          .filter(([key]) => key !== "reason")
          .flatMap(([, messages]) => messages)
          .join("\n") || null;
    } else if (status === 409) {
      notifyError("Gagal", actionErrorMessage(e, "Goods Receipt sudah dibatalkan."));
      emit("saved");
      emit("close");
    } else {
      notifyError("Gagal", actionErrorMessage(e, "Gagal membatalkan Goods Receipt."));
    }
  } finally {
    submitting.value = false;
  }
}
</script>
