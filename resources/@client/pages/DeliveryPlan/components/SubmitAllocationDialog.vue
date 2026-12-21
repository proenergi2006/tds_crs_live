<template>
  <Dialog :open="open" size="lg" position="center" :staticBackdrop="submitting" @close="close">
    <Dialog.Panel :class="['overflow-hidden p-0 sm:w-[540px]', PHONE_FULL_PANEL]">
      <Dialog.Title
        class="flex items-start justify-between gap-4 border-b border-line px-6 py-4"
        :class="PHONE_FULL_HEADER"
      >
        <div class="flex min-w-0 items-start gap-3">
          <div
            class="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg"
            :class="returnsEverything ? 'bg-danger-subtle text-danger-text' : 'bg-primary-subtle text-primary-text'"
          >
            <Lucide :icon="returnsEverything ? 'Undo2' : 'Send'" class="h-5 w-5" />
          </div>

          <div class="min-w-0">
            <h2 class="text-section-title leading-tight">{{ dialogTitle }}</h2>
            <p v-if="schedule?.header.number" class="mt-0.5 flex flex-wrap items-center gap-x-1.5 text-caption">
              <span class="font-mono text-ink-secondary">{{ schedule.header.number }}</span>
              <template v-if="schedule.header.customer?.company_name">
                <span aria-hidden="true">·</span>
                <span class="truncate">{{ schedule.header.customer.company_name }}</span>
              </template>
            </p>
          </div>
        </div>

        <button
          type="button"
          aria-label="Tutup"
          class="rounded-lg p-1 text-ink-tertiary transition-colors duration-motion-fast ease-motion-out hover:bg-muted hover:text-ink-secondary disabled:opacity-50"
          :class="PHONE_CLOSE_BUTTON"
          :disabled="submitting"
          @click="close"
        >
          <Lucide icon="X" class="h-5 w-5" />
        </button>
      </Dialog.Title>

      <Dialog.Description class="max-h-[75vh] space-y-4 overflow-y-auto px-6 py-5" :class="PHONE_FULL_BODY">
        <!-- Ringkasan Plan & Pembagian -->
        <section class="overflow-hidden rounded-xl border border-line bg-surface">
          <div class="border-b border-line bg-subtle px-4 py-3">
            <div class="flex items-baseline justify-between gap-3">
              <div class="min-w-0">
                <span class="text-overline">Plan Kirim Marketing</span>
                <span v-if="singleProductLabel" class="ml-1.5 text-caption text-ink-secondary">
                  · {{ singleProductLabel }}
                </span>
              </div>
              <span class="num-md shrink-0 whitespace-nowrap !text-ink">
                {{ formatVolume(plannedCents / 100) }}
              </span>
            </div>

            <StackedBar
              v-if="plannedCents > 0"
              class="mt-2.5"
              size="sm"
              segmented
              :total="plannedCents"
              :segments="progressSegments"
            />
          </div>

          <div class="divide-y divide-line">
            <div v-if="!returnsEverything" class="flex items-start gap-3 px-4 py-3">
              <span class="mt-1.5 h-2.5 w-2.5 shrink-0 rounded-full bg-primary" aria-hidden="true"></span>

              <div class="min-w-0 flex-1">
                <div class="flex flex-wrap items-center gap-2">
                  <span class="text-body-strong">Diakomodasi Logistik</span>
                  <Badge variant="soft-primary" size="sm">{{ tripsCount }} DO</Badge>
                </div>
                <p class="mt-0.5 text-caption">
                  {{
                    hasRemainder
                      ? "Diajukan ke Procurement untuk proses alokasi stok."
                      : "Seluruh volume plan diajukan ke Procurement untuk proses alokasi stok."
                  }}
                </p>
              </div>

              <span class="num-md shrink-0 whitespace-nowrap !text-primary-text">
                {{ formatVolume(splitCents / 100) }}
              </span>
            </div>

            <div v-if="hasRemainder" class="flex items-start gap-3 px-4 py-3">
              <span class="mt-1.5 h-2.5 w-2.5 shrink-0 rounded-full bg-warning" aria-hidden="true"></span>

              <div class="min-w-0 flex-1">
                <div class="flex flex-wrap items-center gap-2">
                  <span class="text-body-strong">Dikembalikan ke Marketing</span>
                  <Badge variant="soft-warning" size="sm">Sisa PO Customer</Badge>
                </div>
                <p class="mt-0.5 text-caption">
                  {{
                    returnsEverything
                      ? "Seluruh volume kembali ke sisa PO Customer untuk diproses di plan lain."
                      : "Sisa volume tidak terakomodasi kembali ke sisa PO Customer untuk diproses di plan lain."
                  }}
                </p>
              </div>

              <span class="num-md shrink-0 whitespace-nowrap !text-warning-text">
                {{ formatVolume(remainderCents / 100) }}
              </span>
            </div>
          </div>

          <!-- Rincian per produk hanya bila lebih dari 1 produk -->
          <div v-if="itemBreakdown.length > 1" class="border-t border-line bg-subtle/60 px-4 py-2.5">
            <div class="text-overline mb-1.5">Rincian Produk</div>
            <div class="divide-y divide-line">
              <div
                v-for="item in itemBreakdown"
                :key="item.id"
                class="flex flex-wrap items-baseline justify-between gap-x-3 gap-y-0.5 py-1.5 text-caption"
              >
                <span class="text-body-medium text-ink">{{ item.label }}</span>
                <div class="flex items-center gap-3 whitespace-nowrap">
                  <span>Plan {{ formatVolume(item.plannedCents / 100) }}</span>
                  <span class="!text-primary-text">DO {{ formatVolume(item.splitCents / 100) }}</span>
                  <span v-if="hasRemainder" :class="item.remainderCents > 0 ? '!text-warning-text' : ''">
                    Kembali {{ formatVolume(item.remainderCents / 100) }}
                  </span>
                </div>
              </div>
            </div>
          </div>
        </section>

        <!-- Alasan & Catatan Pengembalian -->
        <section v-if="hasRemainder" class="space-y-3.5">
          <Listbox
            :model-value="form.reasonCode"
            :options="[...DELIVERY_PLAN_RETURN_REASON_OPTIONS]"
            label="Alasan pengembalian"
            required
            placeholder="Pilih alasan pengembalian"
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
            <div class="flex items-baseline justify-between gap-2">
              <FormLabel for="allocation-return-notes" class="mb-0">
                Catatan untuk Marketing
                <RequiredAsterisk v-if="notesRequired" />
              </FormLabel>
              <span class="num-micro text-ink-tertiary">
                {{ form.notes.length }}/{{ NOTES_MAX_LENGTH.toLocaleString("id-ID") }}
              </span>
            </div>

            <FormTextarea
              id="allocation-return-notes"
              v-model="form.notes"
              rows="3"
              :maxlength="NOTES_MAX_LENGTH"
              :disabled="submitting"
              placeholder="Tulis keterangan kendala atau catatan penjadwalan ulang untuk dibaca di layar Marketing..."
              :class="notesError ? 'border-danger-border' : ''"
              @update:model-value="serverErrors.notes = ''"
            />

            <small v-if="notesError" class="text-caption !text-danger-text">{{ notesError }}</small>
            <small v-else class="text-caption text-ink-tertiary">
              {{
                notesRequired
                  ? "Wajib diisi untuk alasan Lainnya. Alasan dan catatan ini akan tampil di layar Marketing."
                  : "Alasan dan catatan ini akan tampil di layar Marketing sebagai info pengembalian sisa volume."
              }}
            </small>
          </div>
        </section>

        <Alert v-if="errorMessage" variant="soft-danger" class="flex items-start gap-2">
          <Lucide icon="AlertTriangle" class="mt-0.5 h-4 w-4 shrink-0" />
          <span class="whitespace-pre-line">{{ errorMessage }}</span>
        </Alert>
      </Dialog.Description>

      <Dialog.Footer
        class="flex items-center justify-end gap-2.5 border-t border-line px-6 py-4 max-md:flex-col-reverse"
        :class="PHONE_FULL_FOOTER"
      >
        <Button
          type="button"
          variant="outline-secondary"
          class="max-md:w-full"
          :class="PHONE_TOUCH_BUTTON"
          :disabled="submitting"
          @click="close"
        >
          Batal
        </Button>

        <Button
          type="button"
          :variant="returnsEverything ? 'danger' : 'primary'"
          class="inline-flex items-center justify-center gap-2 max-md:w-full"
          :class="PHONE_TOUCH_BUTTON"
          :disabled="submitting"
          @click="submit"
        >
          <Lucide v-if="submitting" icon="Loader2" class="h-4 w-4 animate-spin" />
          <Lucide v-else :icon="returnsEverything ? 'Undo2' : 'Send'" class="h-4 w-4" />
          {{ confirmText }}
        </Button>
      </Dialog.Footer>
    </Dialog.Panel>
  </Dialog>
</template>

<script setup lang="ts">
import { computed, reactive, ref, watch } from "vue";
import { useVuelidate } from "@vuelidate/core";
import { helpers, maxLength } from "@vuelidate/validators";
import axios from "axios";

import Alert from "@/components/Base/Alert";
import Button from "@/components/Base/Button";
import { FormLabel, FormTextarea } from "@/components/Base/Form";
import { Dialog } from "@/components/Base/Headless";
import Lucide from "@/components/Base/Lucide";
import Badge from "@/components/SystemDesign/Data/Badge.vue";
import StackedBar from "@/components/SystemDesign/Data/StackedBar.vue";
import {
  PHONE_CLOSE_BUTTON,
  PHONE_FULL_BODY,
  PHONE_FULL_FOOTER,
  PHONE_FULL_HEADER,
  PHONE_FULL_PANEL,
  PHONE_TOUCH_BUTTON,
} from "@/components/SystemDesign/Dialog/phoneFullScreen";
import Listbox from "@/components/SystemDesign/Form/Listbox.vue";
import RequiredAsterisk from "@/components/SystemDesign/Form/RequiredAsterisk.vue";
import { useNotification } from "@/components/SystemDesign/Notification/useNotification";
import { deliveryProductLabel } from "@/utils/delivery-product";
import { formatVolume, toCents } from "@/utils/format";
import { actionErrorMessage } from "@/utils/http-error-route";
import type { ApiResponse, DeliveryPlanVolumeReturnReason, DeliverySchedule, ProgressBarSegment } from "@/types";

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

const rows = computed(() => props.schedule?.rows ?? []);

const tripsCount = computed(() => rows.value.length);

const itemBreakdown = computed(() =>
  items.value.map((item) => ({
    id: item.delivery_plan_item_id,
    label: deliveryProductLabel(item.product),
    plannedCents: toCents(item.volume),
    splitCents: toCents(item.split_volume),
    remainderCents: toCents(item.remaining),
  })),
);

const singleProductLabel = computed(() => (itemBreakdown.value.length === 1 ? itemBreakdown.value[0].label : null));

const plannedCents = computed(() => itemBreakdown.value.reduce((sum, item) => sum + item.plannedCents, 0));

const splitCents = computed(() => itemBreakdown.value.reduce((sum, item) => sum + item.splitCents, 0));

const remainderCents = computed(() => itemBreakdown.value.reduce((sum, item) => sum + item.remainderCents, 0));

const hasRemainder = computed(() => remainderCents.value > 0);

const returnsEverything = computed(() => hasRemainder.value && splitCents.value === 0);

const progressSegments = computed<ProgressBarSegment[]>(() => {
  const segments: ProgressBarSegment[] = [];

  if (splitCents.value > 0) {
    segments.push({
      id: "split",
      value: splitCents.value,
      class: "bg-primary",
      title: `Diakomodasi Logistik: ${formatVolume(splitCents.value / 100)}`,
    });
  }

  if (remainderCents.value > 0) {
    segments.push({
      id: "remainder",
      value: remainderCents.value,
      class: "bg-warning",
      title: `Dikembalikan ke Marketing: ${formatVolume(remainderCents.value / 100)}`,
    });
  }

  return segments;
});

const dialogTitle = computed(() => {
  if (returnsEverything.value) return "Kembalikan Seluruh Volume";

  return hasRemainder.value ? "Ajukan Alokasi & Kembalikan Sisa" : "Ajukan Alokasi Stok";
});

const confirmText = computed(() => {
  if (returnsEverything.value) return "Kembalikan seluruh volume";

  return hasRemainder.value ? "Ajukan & kembalikan sisa" : "Ajukan alokasi stok";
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
