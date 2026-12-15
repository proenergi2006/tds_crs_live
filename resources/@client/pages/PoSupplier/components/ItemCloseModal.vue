<template>
  <FormModal
    :open="open"
    title="Tutup Sisa Volume"
    submit-text="Tutup sisa"
    submit-icon="CheckCircle"
    :loading="submitting"
    :error="formError"
    @close="emit('close')"
    @submit="submit"
  >
    <div class="space-y-4">
      <div class="gap-4 grid grid-cols-2">
        <div>
          <p class="text-overline">Produk</p>
          <p class="text-body-strong">{{ productLabel }}</p>
        </div>
        <div>
          <p class="text-overline">Sisa volume</p>
          <p class="num-md">{{ remainingLabel }}</p>
        </div>
      </div>

      <p class="text-body">Sisa volume tidak lagi ditunggu dari supplier dan tidak dihitung di On Order.</p>

      <div>
        <FormLabel for="close-item-reason"
          >Alasan
          <RequiredAsterisk />
        </FormLabel>
        <FormTextarea
          id="close-item-reason"
          v-model="form.reason"
          :rows="3"
          placeholder="Alasan menutup sisa volume"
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
import { computed, reactive, ref, toRefs, watch } from "vue";
import { useVuelidate } from "@vuelidate/core";
import { helpers } from "@vuelidate/validators";
import axios from "axios";

import { FormLabel, FormTextarea } from "@/components/Base/Form";
import FormModal from "@/components/SystemDesign/Form/FormModal.vue";
import RequiredAsterisk from "@/components/SystemDesign/Form/RequiredAsterisk.vue";
import { useNotification } from "@/components/SystemDesign/Notification/useNotification";
import { formatNumber, VOLUME_UNIT } from "@/utils/format";
import { actionErrorMessage } from "@/utils/http-error-route";
import type { ApiResponse, PoSupplierItem } from "@/types";

const props = defineProps<{ open: boolean; poSupplierId: number; item: PoSupplierItem | null }>();

const emit = defineEmits<{ (e: "close"): void; (e: "saved"): void }>();

const { success, error: notifyError } = useNotification();

const form = reactive({ reason: "" });

const serverErrors = ref<Record<string, string>>({});
const formError = ref<string | null>(null);
const submitting = ref(false);

const productLabel = computed<string>(
  () => [props.item?.product?.name, props.item?.product?.size].filter(Boolean).join(" ") || "-",
);

const remainingLabel = computed<string>(() => `${formatNumber(props.item?.realization.remaining ?? 0)} ${VOLUME_UNIT}`);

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
  if (!props.item) return;

  serverErrors.value = {};
  formError.value = null;

  if (!(await v$.value.$validate())) return;

  submitting.value = true;
  try {
    const { data } = await axios.post<ApiResponse<unknown>>(
      `/api/po-suppliers/${props.poSupplierId}/items/${props.item.id}/close`,
      { reason: form.reason.trim() },
    );
    success("Berhasil", data.message || "Sisa volume berhasil ditutup.");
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
    } else if (status === 422 || status === 409) {
      notifyError("Gagal", actionErrorMessage(e, "Sisa volume tidak dapat ditutup."));
      emit("saved");
      emit("close");
    } else {
      notifyError("Gagal", actionErrorMessage(e, "Gagal menutup sisa volume."));
    }
  } finally {
    submitting.value = false;
  }
}
</script>
