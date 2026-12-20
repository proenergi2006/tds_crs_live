<template>
  <FormModal
    :open="open"
    title="Ajukan Penutupan PO Customer"
    size="lg"
    submit-text="Ajukan"
    submit-icon="Send"
    :loading="submitting"
    :error="formError"
    @close="emit('close')"
    @submit="submit"
  >
    <div class="space-y-4">
      <div class="space-y-2">
        <div class="text-form-label">Sisa volume yang akan ditutup</div>
        <ul class="divide-y divide-line border border-line rounded-lg">
          <li v-for="item in closableItems" :key="item.id" class="flex justify-between items-center gap-3 px-3 py-2">
            <span class="text-body-strong">{{ item.product?.name || "-" }}</span>
            <span class="num-sm">{{ formatNumber(item.delivery_progress?.remaining_to_plan ?? 0) }} m³</span>
          </li>
        </ul>
        <p class="text-caption">Volume final dihitung ulang saat BM menyetujui.</p>
      </div>

      <div>
        <FormLabel for="closure-reason"
          >Alasan
          <RequiredAsterisk />
        </FormLabel>
        <FormTextarea
          id="closure-reason"
          v-model="form.reason"
          :rows="3"
          placeholder="Alasan penutupan sisa"
          :disabled="submitting"
          :class="v$.reason.$error || serverErrors.reason ? 'input-error' : ''"
        />
        <small v-if="v$.reason.$error" class="block input-error-text">{{ v$.reason.$errors[0]?.$message }}</small>
        <small v-else-if="serverErrors.reason" class="block input-error-text">{{ serverErrors.reason }}</small>
      </div>

      <div>
        <FormLabel for="closure-po-number">Nomor PO revisi</FormLabel>
        <FormInput
          id="closure-po-number"
          v-model="form.revised_customer_po_number"
          :disabled="submitting"
          :class="serverErrors.revised_customer_po_number ? 'input-error' : ''"
        />
        <small v-if="serverErrors.revised_customer_po_number" class="block input-error-text">
          {{ serverErrors.revised_customer_po_number }}
        </small>
      </div>

      <FileUploadField
        v-model="form.revised_customer_po_file"
        label="File PO revisi"
        accept=".pdf,.jpg,.jpeg,.png"
        :max-size-mb="2"
        :disabled="submitting"
        :error="serverErrors.revised_customer_po_file"
        hint="Opsional. PDF, JPG, atau PNG maksimal 2MB."
      />
    </div>
  </FormModal>
</template>

<script setup lang="ts">
import { computed, reactive, ref, toRefs, watch } from "vue";
import { useVuelidate } from "@vuelidate/core";
import { helpers } from "@vuelidate/validators";
import axios from "axios";

import { FormInput, FormLabel, FormTextarea } from "@/components/Base/Form";
import FileUploadField from "@/components/SystemDesign/Form/FileUploadField.vue";
import FormModal from "@/components/SystemDesign/Form/FormModal.vue";
import RequiredAsterisk from "@/components/SystemDesign/Form/RequiredAsterisk.vue";
import { useNotification } from "@/components/SystemDesign/Notification/useNotification";
import { formatNumber } from "@/utils/format";
import { actionErrorMessage } from "@/utils/http-error-route";
import type { ApiResponse, PoCustomerClosure, PoCustomerItem } from "@/types";

const props = defineProps<{ open: boolean; poCustomerId: number; items: PoCustomerItem[] }>();

const emit = defineEmits<{ (e: "close"): void; (e: "saved"): void }>();

const { success, error: notifyError } = useNotification();

const FIELD_ERROR_KEYS = ["reason", "revised_customer_po_number", "revised_customer_po_file"];

const form = reactive({ reason: "", revised_customer_po_number: "", revised_customer_po_file: null as File | null });

const serverErrors = ref<Record<string, string>>({});
const formError = ref<string | null>(null);
const submitting = ref(false);

const closableItems = computed(() =>
  props.items.filter((item) => (item.delivery_progress?.remaining_to_plan ?? 0) > 0),
);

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
  form.revised_customer_po_number = "";
  form.revised_customer_po_file = null;
  serverErrors.value = {};
  formError.value = null;
  v$.value.$reset();
}

function buildPayload(): FormData {
  const payload = new FormData();
  payload.append("reason", form.reason.trim());

  const poNumber = form.revised_customer_po_number.trim();
  if (poNumber) payload.append("revised_customer_po_number", poNumber);
  if (form.revised_customer_po_file) payload.append("revised_customer_po_file", form.revised_customer_po_file);

  return payload;
}

async function submit(): Promise<void> {
  serverErrors.value = {};
  formError.value = null;

  if (!(await v$.value.$validate())) return;

  submitting.value = true;
  try {
    const { data } = await axios.post<ApiResponse<PoCustomerClosure>>(
      `/api/po-customers/${props.poCustomerId}/closures`,
      buildPayload(),
      { headers: { "Content-Type": "multipart/form-data" } },
    );
    success("Berhasil", data.message || "Pengajuan penutupan berhasil dikirim.");
    emit("saved");
    emit("close");
  } catch (e: any) {
    const status = e.response?.status;
    const errors: Record<string, string[]> | undefined = e.response?.data?.errors;

    if (status === 422 && errors && Object.keys(errors).length > 0) {
      serverErrors.value = Object.fromEntries(
        Object.entries(errors)
          .filter(([key]) => FIELD_ERROR_KEYS.includes(key))
          .map(([key, messages]) => [key, messages[0] ?? ""]),
      );
      formError.value =
        Object.entries(errors)
          .filter(([key]) => !FIELD_ERROR_KEYS.includes(key))
          .flatMap(([, messages]) => messages)
          .join("\n") || null;
    } else if (status === 422 || status === 409) {
      notifyError("Gagal", actionErrorMessage(e, "Pengajuan penutupan tidak dapat diproses."));
      emit("saved");
      emit("close");
    } else {
      notifyError("Gagal", actionErrorMessage(e, "Gagal mengirim pengajuan penutupan."));
    }
  } finally {
    submitting.value = false;
  }
}
</script>
