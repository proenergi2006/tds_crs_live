<template>
  <FormModal
    :open="open"
    :title="title"
    :loading="saving"
    :error="formError"
    submit-text="Simpan pembayaran"
    submit-icon="Wallet"
    @close="emit('close')"
    @submit="submitPayment"
  >
    <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
      <div v-if="mode === 'group'" class="md:col-span-2 text-body">
        {{ memberCount }} invoice belum dibayar akan dilunasi sekaligus.
      </div>

      <NumberField :model-value="amount" format="currency" label="Jumlah" readonly />

      <DateField
        v-model="form.paid_at"
        label="Tanggal bayar"
        required
        :error="fieldError('paid_at')"
        :options="{ maxDate: today }"
      />

      <div class="md:col-span-2">
        <Listbox
          v-model="form.bank_account_code"
          label="Rekening tujuan"
          required
          :options="bankAccounts.options.value"
          :error="fieldError('bank_account_code')"
          placeholder="Pilih rekening"
          empty-text="Belum ada rekening tujuan yang tersedia"
        />
      </div>

      <div>
        <FormLabel>Referensi bank</FormLabel>
        <FormInput v-model="form.bank_reference" :maxlength="BANK_REFERENCE_MAX_LENGTH" />
      </div>

      <div class="md:col-span-2">
        <FormLabel>Catatan</FormLabel>
        <FormTextarea v-model="form.notes" :rows="3" :maxlength="NOTES_MAX_LENGTH" />
      </div>

      <div class="md:col-span-2">
        <FileUploadField
          v-model="form.proof"
          label="Bukti transfer"
          accept=".pdf,.jpg,.jpeg,.png"
          :max-size-mb="PROOF_MAX_SIZE_MB"
          hint="Unggah PDF/JPG/PNG, maks 5 MB"
        />
      </div>
    </div>
  </FormModal>
</template>

<script setup lang="ts">
import { computed, reactive, ref, watch } from "vue";
import { useVuelidate } from "@vuelidate/core";
import { helpers, required } from "@vuelidate/validators";

import { FormInput, FormLabel, FormTextarea } from "@/components/Base/Form";
import DateField from "@/components/SystemDesign/Form/DateField.vue";
import FileUploadField from "@/components/SystemDesign/Form/FileUploadField.vue";
import FormModal from "@/components/SystemDesign/Form/FormModal.vue";
import Listbox from "@/components/SystemDesign/Form/Listbox.vue";
import NumberField from "@/components/SystemDesign/Form/NumberField.vue";
import { useNotification } from "@/components/SystemDesign/Notification/useNotification";
import { todayDateKey } from "@/utils/format";
import { actionErrorMessage } from "@/utils/http-error-route";
import { http } from "@/utils/resourceApi";
import { useBankAccountOptions } from "./useBankAccountOptions";
import type { InvoiceDetail, InvoiceGroupDetail } from "../types";

const PROOF_MAX_SIZE_MB = 5;
const BANK_REFERENCE_MAX_LENGTH = 100;
const NOTES_MAX_LENGTH = 1000;

const props = withDefaults(
  defineProps<{
    open: boolean;
    mode: "invoice" | "group";
    targetId: number;
    targetNumber: string;
    amount: number;
    memberCount?: number;
  }>(),
  { memberCount: 0 },
);

const emit = defineEmits<{ (e: "close"): void; (e: "paid", data: InvoiceDetail | InvoiceGroupDetail): void }>();

const { error: notifyError } = useNotification();
const bankAccounts = useBankAccountOptions();
const today = todayDateKey();

const form = reactive({
  paid_at: today,
  bank_account_code: null as string | null,
  bank_reference: "",
  notes: "",
  proof: null as File | null,
});

const rules = {
  paid_at: {
    required: helpers.withMessage("Tanggal bayar wajib diisi.", required),
    notFuture: helpers.withMessage(
      "Tanggal bayar tidak boleh di masa depan.",
      (value: string) => !value || value <= today,
    ),
  },
  bank_account_code: { required: helpers.withMessage("Rekening tujuan wajib dipilih.", required) },
};

const v$ = useVuelidate(rules, form);

const saving = ref(false);
const formError = ref("");

const title = computed(() =>
  props.mode === "group" ? `Bayar semua anggota ${props.targetNumber}` : `Bayar ${props.targetNumber}`,
);
const endpoint = computed(() =>
  props.mode === "group" ? `/invoice-groups/${props.targetId}/payment` : `/invoices/${props.targetId}/payment`,
);

watch(
  () => props.open,
  async (isOpen) => {
    if (!isOpen) return;

    resetForm();
    if (bankAccounts.options.value.length === 0) await bankAccounts.fetchOptions();
    if (form.bank_account_code === null && bankAccounts.options.value.length === 1) {
      form.bank_account_code = bankAccounts.options.value[0].value;
    }
  },
  { immediate: true },
);

function resetForm() {
  Object.assign(form, { paid_at: today, bank_account_code: null, bank_reference: "", notes: "", proof: null });
  formError.value = "";
  v$.value.$reset();
}

function fieldError(field: keyof typeof rules): string {
  return v$.value[field].$errors[0]?.$message?.toString() ?? "";
}

function buildPayload(): FormData {
  const payload = new FormData();

  payload.append("paid_at", form.paid_at);
  payload.append("bank_account_code", String(form.bank_account_code));
  if (form.bank_reference.trim()) payload.append("bank_reference", form.bank_reference.trim());
  if (form.notes.trim()) payload.append("notes", form.notes.trim());
  if (form.proof) payload.append("proof", form.proof);

  return payload;
}

async function submitPayment() {
  if (!(await v$.value.$validate())) {
    notifyError("Gagal", "Harap periksa isian Anda.");
    return;
  }

  saving.value = true;
  formError.value = "";

  try {
    const response = await http.post(endpoint.value, buildPayload());

    emit("paid", response.data.data);
  } catch (e) {
    formError.value = actionErrorMessage(e, "Gagal menyimpan pembayaran.");
  } finally {
    saving.value = false;
  }
}
</script>
