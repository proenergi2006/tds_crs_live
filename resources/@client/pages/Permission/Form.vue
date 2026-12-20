<template>
  <FormModal
    :open="open"
    :title="modalTitle"
    :description="modalDescription"
    :loading="loading"
    :error="formError"
    :submit-text="submitText"
    :submit-icon="submitIcon"
    @close="$emit('close')"
    @submit="submitForm"
  >
    <div class="space-y-3">
      <template v-if="mode === 'create'">
        <div>
          <FormLabel htmlFor="permission-name"
            >Name
            <RequiredAsterisk />
          </FormLabel>
          <FormInput
            id="permission-name"
            v-model="form.name"
            placeholder="produk-harga.create"
            :class="v$.name.$error ? 'border-danger-border' : ''"
          />
          <small class="text-caption text-ink-tertiary">
            Format: module.action — huruf kecil, angka, dan tanda hubung saja.
          </small>
          <small v-if="v$.name.$error" class="text-caption !text-danger-text block">{{ getFieldError("name") }}</small>
        </div>
      </template>

      <template v-else>
        <div>
          <FormLabel htmlFor="edit-permission-name">Name</FormLabel>
          <div
            id="edit-permission-name"
            class="rounded-md border border-line bg-subtle px-3 py-2 num-sm text-ink-secondary"
          >
            {{ form.name }}
          </div>
        </div>

        <div>
          <FormLabel htmlFor="edit-permission-guard">Guard Name</FormLabel>
          <div
            id="edit-permission-guard"
            class="rounded-md border border-line bg-subtle px-3 py-2 num-sm text-ink-secondary"
          >
            {{ form.guard_name || "-" }}
          </div>
        </div>
      </template>

      <div>
        <FormLabel htmlFor="permission-module"
          >Module
          <RequiredAsterisk />
        </FormLabel>
        <Combobox
          id="permission-module"
          :model-value="form.module"
          :options="moduleComboboxOptions"
          placeholder="Pilih atau ketik module baru..."
          allow-create
          :invalid="v$.module.$error"
          @update:model-value="(val) => (form.module = String(val ?? ''))"
        />
        <small v-if="v$.module.$error" class="text-caption !text-danger-text">{{ getFieldError("module") }}</small>
      </div>

      <div>
        <FormLabel htmlFor="permission-description">Deskripsi</FormLabel>
        <FormTextarea
          id="permission-description"
          v-model="form.description"
          placeholder="Deskripsi"
          :class="v$.description.$error ? 'border-danger-border' : ''"
        />
        <small v-if="v$.description.$error" class="text-caption !text-danger-text">{{
          getFieldError("description")
        }}</small>
      </div>
    </div>
  </FormModal>
</template>

<script setup lang="ts">
import { computed, reactive, ref, watch } from "vue";
import { useVuelidate } from "@vuelidate/core";
import { helpers, required, maxLength } from "@vuelidate/validators";

import FormModal from "@/components/SystemDesign/Form/FormModal.vue";
import Combobox, { type SelectOption } from "@/components/SystemDesign/Form/Combobox.vue";
import RequiredAsterisk from "@/components/SystemDesign/Form/RequiredAsterisk.vue";
import { FormInput, FormLabel, FormTextarea } from "@/components/Base/Form";
import { createResourceApi } from "@/utils/resourceApi.js";
import { useNotification } from "@/components/SystemDesign/Notification/useNotification";

const permissionApi = createResourceApi("/permissions");
const { success, error } = useNotification();

const NAME_FORMAT_REGEX = /^[a-z0-9-]+(\.[a-z0-9-]+)+$/;

const props = withDefaults(
  defineProps<{
    open: boolean;
    item?: { id: number; name: string; guard_name?: string; module: string; description?: string } | null;
    moduleOptions?: string[];
  }>(),
  { item: null, moduleOptions: () => [] },
);

const emit = defineEmits<{ (e: "close"): void; (e: "success", data: any): void }>();

const loading = ref(false);
const formError = ref<string | null>(null);

const mode = computed<"create" | "edit">(() => (props.item ? "edit" : "create"));
const moduleComboboxOptions = computed<SelectOption[]>(() => props.moduleOptions.map((m) => ({ value: m, label: m })));

const modalTitle = computed(() => (mode.value === "create" ? "Tambah Permission" : "Edit Permission"));

const modalDescription = computed(() =>
  mode.value === "create" ? "Tambahkan permission baru ke sistem." : "Perbarui module dan deskripsi permission.",
);

const submitText = computed(() => (mode.value === "create" ? "Tambah" : "Simpan"));
const submitIcon = computed(() => (mode.value === "create" ? "PlusCircle" : "Save"));

const form = reactive({ id: 0, name: "", guard_name: "", module: "", description: "" });

const rules = {
  name: {
    required: helpers.withMessage("Nama permission wajib diisi", (value: string) => {
      if (mode.value !== "create") return true;
      return !!value && value.trim().length > 0;
    }),
    format: helpers.withMessage(
      "Format harus module.action, huruf kecil/angka/tanda hubung saja (contoh: produk-harga.create)",
      (value: string) => {
        if (mode.value !== "create" || !value) return true;
        return NAME_FORMAT_REGEX.test(value);
      },
    ),
    maxLength: helpers.withMessage("Nama maksimal 150 karakter", maxLength(150)),
  },
  module: {
    required: helpers.withMessage("Module wajib diisi", required),
    maxLength: helpers.withMessage("Module maksimal 100 karakter", maxLength(100)),
  },
  description: { maxLength: helpers.withMessage("Deskripsi maksimal 255 karakter", maxLength(255)) },
};

const v$ = useVuelidate(rules, form);

watch(
  () => [props.open, props.item],
  () => {
    if (props.open) {
      resetForm();
    }
  },
  { immediate: true },
);

function resetForm() {
  resetFormErrors();

  Object.assign(form, {
    id: props.item?.id ?? 0,
    name: props.item?.name ?? "",
    guard_name: props.item?.guard_name ?? "",
    module: props.item?.module ?? "",
    description: props.item?.description ?? "",
  });
}

function resetFormErrors() {
  formError.value = null;
  v$.value.$reset();
}

function getFieldError(field: "name" | "module" | "description") {
  return v$.value[field].$errors[0]?.$message?.toString() ?? "";
}

async function submitForm() {
  const isValid = await v$.value.$validate();

  if (!isValid) {
    error("Gagal", "Periksa kembali data yang wajib diisi");
    return;
  }

  loading.value = true;

  try {
    const response =
      mode.value === "create"
        ? await permissionApi.store({ name: form.name, module: form.module, description: form.description })
        : await permissionApi.update(form.id, { module: form.module, description: form.description });

    success("Berhasil", mode.value === "create" ? "Permission berhasil ditambahkan" : "Permission berhasil diperbarui");
    emit("success", response.data.data);
  } catch (e: any) {
    const message = e.response?.data?.message ?? "Terjadi kesalahan";
    formError.value = message;
    error("Gagal", message);
  } finally {
    loading.value = false;
  }
}
</script>
