<template>
  <FormModal :open="open" title="Atur jadwal" :description="`${deliveryOrders.length} Delivery Order dipilih`" :loading="saving" :error="formError"
    :submit-disabled="deliveryOrders.length === 0" @close="emit('close')" @submit="submit">
    <div class="space-y-4">
      <ul class="flex flex-wrap gap-2 max-h-28 overflow-y-auto" aria-label="Delivery Order dipilih">
        <li v-for="deliveryOrder in deliveryOrders" :key="deliveryOrder.id" class="bg-slate-100 px-2 py-1 rounded-md num-micro font-mono">
          {{ deliveryOrder.number }}
        </li>
      </ul>

      <Alert v-if="overwrittenCount > 0" variant="soft-warning" class="flex items-start gap-2">
        <Lucide icon="AlertTriangle" class="mt-0.5 w-4 h-4 shrink-0" />
        <span>{{ overwrittenCount }} Delivery Order sudah punya jadwal. Jadwal lama akan ditimpa.</span>
      </Alert>

      <div class="gap-3 grid grid-cols-1 sm:grid-cols-2">
        <DateField v-model="form.loadingDate" label="Estimasi muat" required :error="fieldError('loadingDate')"
          @update:model-value="serverErrors.loadingDate = undefined" />

        <div>
          <FormLabel for="bulk-schedule-loading-time">Jam muat <RequiredAsterisk /></FormLabel>
          <TimeField id="bulk-schedule-loading-time" v-model="form.loadingTime" :error="fieldError('loadingTime')" />
        </div>

        <DateField v-model="form.arrivalDate" label="Estimasi bongkar" required :error="fieldError('arrivalDate')"
          @update:model-value="serverErrors.arrivalDate = undefined" />

        <div>
          <FormLabel for="bulk-schedule-arrival-time">Jam bongkar <RequiredAsterisk /></FormLabel>
          <TimeField id="bulk-schedule-arrival-time" v-model="form.arrivalTime" :error="fieldError('arrivalTime')" />
        </div>
      </div>
    </div>
  </FormModal>
</template>

<script setup lang="ts">
import { computed, reactive, ref, watch } from "vue";
import { useVuelidate } from "@vuelidate/core";
import { helpers, required } from "@vuelidate/validators";
import axios from "axios";

import Alert from "@/components/Base/Alert";
import { FormLabel } from "@/components/Base/Form";
import Lucide from "@/components/Base/Lucide";
import DateField from "@/components/SystemDesign/Form/DateField.vue";
import FormModal from "@/components/SystemDesign/Form/FormModal.vue";
import RequiredAsterisk from "@/components/SystemDesign/Form/RequiredAsterisk.vue";
import TimeField from "@/components/SystemDesign/Form/TimeField.vue";
import { useNotification } from "@/components/SystemDesign/Notification/useNotification";
import { actionErrorMessage } from "@/utils/http-error-route";
import type { ApiResponse, PoTransporterDetail, PoTransporterTrip } from "@/types";

import { hasAnyEstimate } from "../deliveryOrderSchedule";
import { combineDateTime } from "../payload";

type FieldKey = "loadingDate" | "loadingTime" | "arrivalDate" | "arrivalTime";

const props = defineProps<{
  open: boolean;
  poTransporterId: number;
  deliveryOrders: PoTransporterTrip[];
}>();

const emit = defineEmits<{
  (e: "close"): void;
  (e: "saved", detail: PoTransporterDetail): void;
  (e: "stale"): void;
}>();

const { success, error: notifyError } = useNotification();

const emptyValues = (): Record<FieldKey, string> => ({ loadingDate: "", loadingTime: "", arrivalDate: "", arrivalTime: "" });

const form = reactive(emptyValues());
const saving = ref(false);
const formError = ref<string | null>(null);
const serverErrors = ref<Partial<Record<FieldKey, string>>>({});

const overwrittenCount = computed(() => props.deliveryOrders.filter(hasAnyEstimate).length);

const rules = {
  loadingDate: { required: helpers.withMessage("Estimasi muat wajib diisi.", required) },
  loadingTime: { required: helpers.withMessage("Jam muat wajib diisi.", required) },
  arrivalDate: {
    required: helpers.withMessage("Estimasi bongkar wajib diisi.", required),
    notBeforeLoading: helpers.withMessage("Estimasi bongkar tidak boleh sebelum estimasi muat.", () => {
      const loading = combineDateTime(form.loadingDate, form.loadingTime);
      const arrival = combineDateTime(form.arrivalDate, form.arrivalTime);

      return loading === null || arrival === null || arrival >= loading;
    }),
  },
  arrivalTime: { required: helpers.withMessage("Jam bongkar wajib diisi.", required) },
};

const v$ = useVuelidate(rules, form);

watch(
  () => props.open,
  (isOpen) => {
    if (isOpen) resetForm();
  },
);

function resetForm(): void {
  Object.assign(form, emptyValues());
  serverErrors.value = {};
  formError.value = null;
  v$.value.$reset();
}

function fieldError(field: FieldKey): string {
  return serverErrors.value[field] ?? v$.value[field].$errors[0]?.$message?.toString() ?? "";
}

function applyServerErrors(errors: Record<string, string[]>): void {
  serverErrors.value = {
    loadingDate: errors.estimated_loading_at?.[0],
    arrivalDate: errors.estimated_arrival_at?.[0],
  };

  const orderMessages = Object.entries(errors)
    .filter(([key]) => key === "delivery_order_ids" || key.startsWith("delivery_order_ids."))
    .flatMap(([, messages]) => messages);

  formError.value = orderMessages.length > 0 ? [...new Set(orderMessages)].join(" ") : "Harap periksa isian Anda.";
}

async function submit(): Promise<void> {
  if (saving.value || props.deliveryOrders.length === 0) return;

  serverErrors.value = {};
  formError.value = null;

  if (!(await v$.value.$validate())) {
    notifyError("Gagal", "Harap periksa isian Anda.");

    return;
  }

  saving.value = true;

  try {
    const { data } = await axios.patch<ApiResponse<PoTransporterDetail>>(`/api/po-transporters/${props.poTransporterId}/delivery-order-schedule`, {
      delivery_order_ids: props.deliveryOrders.map((deliveryOrder) => deliveryOrder.id),
      estimated_loading_at: combineDateTime(form.loadingDate, form.loadingTime),
      estimated_arrival_at: combineDateTime(form.arrivalDate, form.arrivalTime),
    });
    success("Berhasil", data.message || "Jadwal Delivery Order berhasil disimpan.");
    emit("saved", data.data);
    emit("close");
  } catch (e: any) {
    const status = e.response?.status;
    const message = actionErrorMessage(e, "Gagal menyimpan jadwal.");

    notifyError("Gagal", message);

    if (status === 422 && e.response?.data?.errors) {
      applyServerErrors(e.response.data.errors);
    } else if (status === 422) {
      formError.value = message;
    } else if (status === 409 || status === 403 || status === 404) {
      emit("stale");
      emit("close");
    }
  } finally {
    saving.value = false;
  }
}
</script>
