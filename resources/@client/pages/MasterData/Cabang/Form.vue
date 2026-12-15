<template>
  <FormModal
    :open="open"
    size="md"
    :title="modalTitle"
    :description="modalDescription"
    :loading="submitting"
    :error="formError"
    :submit-text="submitText"
    submit-icon="Save"
    @close="requestClose"
    @submit="submitForm"
  >
    <div class="space-y-3">
      <div>
        <FormLabel htmlFor="cabang-nama"
          >Nama Cabang
          <RequiredAsterisk />
        </FormLabel>
        <FormInput
          id="cabang-nama"
          v-model="form.nama_cabang"
          placeholder="Contoh: Cabang Jakarta"
          maxlength="150"
          :class="fieldError('nama_cabang') ? 'border-danger-border' : ''"
        />
        <small v-if="fieldError('nama_cabang')" class="text-caption !text-danger-text">{{
          fieldError("nama_cabang")
        }}</small>
      </div>

      <div class="grid grid-cols-1 gap-3 md:grid-cols-2">
        <div>
          <FormLabel htmlFor="cabang-inisial"
            >Inisial Cabang
            <RequiredAsterisk />
          </FormLabel>
          <FormInput
            id="cabang-inisial"
            v-model="form.inisial_cabang"
            placeholder="Contoh: JKT"
            maxlength="10"
            :class="fieldError('inisial_cabang') ? 'border-danger-border' : ''"
          />
          <small v-if="fieldError('inisial_cabang')" class="text-caption !text-danger-text">{{
            fieldError("inisial_cabang")
          }}</small>
        </div>

        <div>
          <FormLabel htmlFor="cabang-segel">Inisial Segel</FormLabel>
          <FormInput
            id="cabang-segel"
            v-model="form.inisial_segel"
            placeholder="Contoh: SG-JKT"
            maxlength="10"
            :class="fieldError('inisial_segel') ? 'border-danger-border' : ''"
          />
          <small v-if="fieldError('inisial_segel')" class="text-caption !text-danger-text">{{
            fieldError("inisial_segel")
          }}</small>
        </div>
      </div>

      <div>
        <FormLabel htmlFor="cabang-catatan">Catatan</FormLabel>
        <FormTextarea
          id="cabang-catatan"
          v-model="form.catatan_cabang"
          rows="3"
          maxlength="500"
          placeholder="Catatan internal (opsional)"
          :class="fieldError('catatan_cabang') ? 'border-danger-border' : ''"
        />
        <small v-if="fieldError('catatan_cabang')" class="text-caption !text-danger-text">{{
          fieldError("catatan_cabang")
        }}</small>
      </div>
    </div>
  </FormModal>

  <ConfirmDialog
    :open="discardDialogOpen"
    title="Buang perubahan?"
    description="Perubahan yang belum disimpan akan hilang."
    confirm-text="Buang"
    variant="danger"
    @close="discardDialogOpen = false"
    @confirm="confirmDiscard"
  />
</template>

<script setup lang="ts">
import { computed, reactive, ref, watch } from "vue";
import { useVuelidate } from "@vuelidate/core";
import { helpers, maxLength, required } from "@vuelidate/validators";
import axios from "axios";

import { FormInput, FormLabel, FormTextarea } from "@/components/Base/Form";
import ConfirmDialog from "@/components/SystemDesign/Dialog/ConfirmDialog.vue";
import FormModal from "@/components/SystemDesign/Form/FormModal.vue";
import RequiredAsterisk from "@/components/SystemDesign/Form/RequiredAsterisk.vue";
import { useNotification } from "@/components/SystemDesign/Notification/useNotification";
import { actionErrorMessage } from "@/utils/http-error-route";
import { createResourceApi } from "@/utils/resourceApi";
import type { ApiResponse, Cabang } from "@/types";

type CabangFormField = "nama_cabang" | "inisial_cabang" | "inisial_segel" | "catatan_cabang";

const props = withDefaults(defineProps<{ open: boolean; mode: "create" | "edit"; item?: Cabang | null }>(), {
  item: null,
});

const emit = defineEmits<{ (e: "close"): void; (e: "success"): void }>();

const { success, error: notifyError } = useNotification();
const cabangApi = createResourceApi("/cabangs");

const FORM_FIELDS: CabangFormField[] = ["nama_cabang", "inisial_cabang", "inisial_segel", "catatan_cabang"];

const form = reactive({ nama_cabang: "", inisial_cabang: "", inisial_segel: "", catatan_cabang: "" });

const serverErrors = ref<Record<string, string>>({});
const formError = ref<string | null>(null);
const submitting = ref(false);
const discardDialogOpen = ref(false);
const initialSnapshot = ref("");

const isEditMode = computed(() => props.mode === "edit");
const modalTitle = computed(() => (isEditMode.value ? "Edit Branch" : "Tambah Branch"));
const modalDescription = computed(() =>
  isEditMode.value ? "Perbarui data Branch." : "Tambahkan Branch baru. Branch baru otomatis aktif.",
);
const submitText = computed(() => (isEditMode.value ? "Simpan Perubahan" : "Simpan Branch"));
const isDirty = computed(() => initialSnapshot.value !== buildSnapshot());

const rules = {
  nama_cabang: {
    required: helpers.withMessage("Nama cabang wajib diisi", required),
    maxLength: helpers.withMessage("Nama cabang maksimal 150 karakter", maxLength(150)),
  },
  inisial_cabang: {
    required: helpers.withMessage("Inisial cabang wajib diisi", required),
    maxLength: helpers.withMessage("Inisial cabang maksimal 10 karakter", maxLength(10)),
  },
  inisial_segel: { maxLength: helpers.withMessage("Inisial segel maksimal 10 karakter", maxLength(10)) },
  catatan_cabang: { maxLength: helpers.withMessage("Catatan maksimal 500 karakter", maxLength(500)) },
};

const v$ = useVuelidate(rules, form);

watch(
  () => props.open,
  (isOpen) => {
    if (isOpen) initializeForm();
  },
  { immediate: true },
);

function initializeForm(): void {
  const source = isEditMode.value ? props.item : null;

  Object.assign(form, {
    nama_cabang: source?.nama_cabang ?? "",
    inisial_cabang: source?.inisial_cabang ?? "",
    inisial_segel: source?.inisial_segel ?? "",
    catatan_cabang: source?.catatan_cabang ?? "",
  });

  serverErrors.value = {};
  formError.value = null;
  discardDialogOpen.value = false;
  v$.value.$reset();
  initialSnapshot.value = buildSnapshot();
}

function buildSnapshot(): string {
  return JSON.stringify({ ...form });
}

function applyServerErrors(errors: Record<string, string[]>): void {
  serverErrors.value = Object.fromEntries(Object.entries(errors).map(([key, messages]) => [key, messages[0] ?? ""]));
  formError.value =
    Object.entries(errors)
      .filter(([key]) => !FORM_FIELDS.includes(key as CabangFormField))
      .flatMap(([, messages]) => messages)
      .join("\n") || null;
}

async function submitForm(): Promise<void> {
  serverErrors.value = {};
  formError.value = null;

  if (!(await v$.value.$validate())) {
    notifyError("Gagal", "Harap periksa isian Anda.");
    return;
  }

  submitting.value = true;

  try {
    const payload = { ...form };
    const { data: body }: { data: ApiResponse<Cabang> } =
      isEditMode.value && props.item
        ? await cabangApi.update(props.item.id_cabang, payload)
        : await cabangApi.store(payload);

    success("Berhasil", body.message);
    emit("success");
  } catch (e: unknown) {
    handleSubmitError(e);
  } finally {
    submitting.value = false;
  }
}

function handleSubmitError(e: unknown): void {
  const status = axios.isAxiosError(e) ? e.response?.status : null;
  const errors = axios.isAxiosError(e) && status === 422 ? e.response?.data?.errors : null;

  if (errors) {
    applyServerErrors(errors);
    return;
  }

  const message = actionErrorMessage(e, "Gagal menyimpan Branch.");
  formError.value = message;

  if (status === 409) notifyError("Gagal", message);
}

function requestClose(): void {
  if (isDirty.value) {
    discardDialogOpen.value = true;
    return;
  }

  emit("close");
}

function confirmDiscard(): void {
  discardDialogOpen.value = false;
  emit("close");
}

function fieldError(field: CabangFormField): string {
  return serverErrors.value[field] || v$.value[field].$errors[0]?.$message?.toString() || "";
}
</script>
