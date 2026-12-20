<template>
  <FormPage
    :title="pageTitle"
    :description="pageDescription"
    surface="plain"
    size="full"
    layout="sidebar"
    footer-placement="sidebar"
    :loading="loading"
    :error="formError"
    :submit-text="submitText"
    submit-icon="Save"
    cancel-text="Kembali"
    cancel-icon="ArrowLeft"
    @cancel="cancel"
    @submit="submit"
  >
    <CardSection title="Informasi Dasar">
      <template #meta>
        <span class="text-caption">Data utama customer dalam sistem</span>
      </template>

      <div class="gap-4 grid grid-cols-1 md:grid-cols-2">
        <div>
          <FormLabel for="company_name">
            Nama Perusahaan
            <RequiredAsterisk />
          </FormLabel>
          <FormInput
            id="company_name"
            :value="form.company_name"
            placeholder="cth. PT Sinar Jaya Abadi"
            :class="getFieldError('company_name') ? 'input-error' : ''"
            @input="updateCompanyNameWithCaret"
            @blur="v$.company_name.$touch()"
          />
          <small v-if="getFieldError('company_name')" class="block input-error-text">
            {{ getFieldError("company_name") }}
          </small>
          <div v-else-if="nameCheckStatus === 'available'" class="mt-1 text-caption !text-success-text">
            Nama tersedia
          </div>
          <div
            v-else-if="nameCheckStatus === 'taken'"
            class="flex items-center gap-2 mt-1 text-caption !text-warning-text"
          >
            <span>Sudah terdaftar, {{ nameMatches.length }} kecocokan ditemukan</span>
            <button type="button" class="text-link" @click="showDuplicatePopup = true">Lihat daftar</button>
          </div>
        </div>

        <div>
          <FormLabel for="customer_type">
            Jenis Customer
            <RequiredAsterisk />
          </FormLabel>
          <div class="gap-3 grid grid-cols-2 mt-1">
            <RadioCard
              v-model="form.customer_type"
              value="Retail"
              title="Retail"
              @update:model-value="v$.customer_type.$touch()"
            />
            <RadioCard
              v-model="form.customer_type"
              value="Project"
              title="Project"
              @update:model-value="v$.customer_type.$touch()"
            />
          </div>
          <small v-if="getFieldError('customer_type')" class="block input-error-text">
            {{ getFieldError("customer_type") }}
          </small>
        </div>

        <div>
          <FormLabel for="phone">Telepon Perusahaan</FormLabel>
          <FormInput id="phone" v-model="form.phone" placeholder="cth. (021) 5551234" />
        </div>

        <div>
          <FormLabel for="email">Email Perusahaan</FormLabel>
          <FormInput
            id="email"
            v-model="form.email"
            type="email"
            placeholder="cth. purchasing@sinarjaya.co.id (opsional)"
            autocomplete="off"
          />
        </div>
      </div>
    </CardSection>

    <CardSection title="Detail Alamat">
      <template #meta>
        <span class="text-caption">Alamat lengkap customer</span>
      </template>

      <div class="gap-4 grid grid-cols-1 md:grid-cols-2">
        <div class="md:col-span-2">
          <FormLabel for="company_address">
            Alamat Perusahaan
            <RequiredAsterisk />
          </FormLabel>
          <FormTextarea
            id="company_address"
            v-model="form.company_address"
            placeholder="cth. Jl. Gatot Subroto No. 12, RT 004/RW 007, Gedung ABC Lt. 5"
            :rows="3"
            :class="getFieldError('company_address') ? 'input-error' : ''"
            @blur="v$.company_address.$touch()"
          />
          <small v-if="getFieldError('company_address')" class="block input-error-text">
            {{ getFieldError("company_address") }}
          </small>
        </div>

        <div>
          <FormLabel for="province_id">
            Provinsi
            <RequiredAsterisk />
          </FormLabel>
          <Combobox
            id="province_id"
            :model-value="form.province_id"
            :options="region.provinceOptions.value"
            placeholder="Cari Provinsi"
            :loading="region.loadingProvinces.value"
            :invalid="Boolean(getFieldError('province_id'))"
            @update:model-value="
              (val) => {
                form.province_id = String(val ?? '');
                v$.province_id.$touch();
              }
            "
          />
          <small v-if="getFieldError('province_id')" class="block input-error-text">
            {{ getFieldError("province_id") }}
          </small>
        </div>

        <div>
          <FormLabel for="regency_id">
            Kabupaten/Kota
            <RequiredAsterisk />
          </FormLabel>
          <Combobox
            id="regency_id"
            :model-value="form.regency_id"
            :options="region.regencyOptions.value"
            :placeholder="form.province_id ? 'Cari Kabupaten/Kota' : '-- Pilih Provinsi dulu --'"
            :disabled="!form.province_id"
            :loading="region.loadingRegencies.value"
            :invalid="Boolean(getFieldError('regency_id'))"
            @update:model-value="
              (val) => {
                form.regency_id = String(val ?? '');
                v$.regency_id.$touch();
              }
            "
          />
          <small v-if="getFieldError('regency_id')" class="block input-error-text">
            {{ getFieldError("regency_id") }}
          </small>
        </div>

        <div>
          <FormLabel for="district_id">
            Kecamatan
            <RequiredAsterisk />
          </FormLabel>
          <Combobox
            id="district_id"
            :model-value="form.district_id"
            :options="region.districtOptions.value"
            :placeholder="form.regency_id ? 'Cari Kecamatan' : '-- Pilih Kabupaten/Kota dulu --'"
            :disabled="!form.regency_id"
            :loading="region.loadingDistricts.value"
            :invalid="Boolean(getFieldError('district_id'))"
            @update:model-value="
              (val) => {
                form.district_id = String(val ?? '');
                v$.district_id.$touch();
              }
            "
          />
          <small v-if="getFieldError('district_id')" class="block input-error-text">
            {{ getFieldError("district_id") }}
          </small>
        </div>

        <div>
          <FormLabel for="village_id">
            Kelurahan/Desa
            <RequiredAsterisk />
          </FormLabel>
          <Combobox
            id="village_id"
            :model-value="form.village_id"
            :options="region.villageOptions.value"
            :placeholder="form.district_id ? 'Cari Kelurahan/Desa' : '-- Pilih Kecamatan dulu --'"
            :disabled="!form.district_id"
            :loading="region.loadingVillages.value"
            :invalid="Boolean(getFieldError('village_id'))"
            @update:model-value="
              (val) => {
                form.village_id = String(val ?? '');
                v$.village_id.$touch();
              }
            "
          />
          <small v-if="getFieldError('village_id')" class="block input-error-text">
            {{ getFieldError("village_id") }}
          </small>
        </div>

        <div>
          <FormLabel for="postal_code">
            Kode Pos
            <RequiredAsterisk />
          </FormLabel>
          <FormInput
            id="postal_code"
            v-model="form.postal_code"
            placeholder="Kode Pos"
            :class="getFieldError('postal_code') ? 'input-error' : ''"
            @blur="v$.postal_code.$touch()"
          />
          <small v-if="getFieldError('postal_code')" class="block input-error-text">
            {{ getFieldError("postal_code") }}
          </small>
        </div>
      </div>
    </CardSection>

    <template #sidebar>
      <section class="bg-primary shadow-sm p-6 rounded-lg text-ink-on-solid">
        <div class="flex items-center gap-3">
          <div
            class="flex justify-center items-center bg-ink-on-solid/15 rounded-lg w-12 h-12 text-section-title !text-ink-on-solid shrink-0"
          >
            {{ companyInitial }}
          </div>

          <div class="min-w-0">
            <h2 class="text-section-title !text-ink-on-solid text-base truncate leading-snug">
              {{ form.company_name || "Nama Perusahaan" }}
            </h2>
            <div class="flex items-center gap-1.5 mt-1">
              <span
                v-if="form.customer_type"
                class="inline-flex items-center bg-ink-on-solid/15 px-2 py-0.5 rounded-full text-form-label !text-ink-on-solid"
              >
                {{ form.customer_type }}
              </span>
              <span class="text-caption !text-ink-on-solid/75">• Ringkasan Profil</span>
            </div>
          </div>
        </div>

        <hr class="my-5 border-ink-on-solid/20" />

        <div class="space-y-3.5">
          <div class="flex items-center gap-3">
            <div class="flex justify-center items-center bg-ink-on-solid/15 rounded-full w-8 h-8 shrink-0">
              <Lucide icon="Phone" class="w-4 h-4 !text-ink-on-solid" />
            </div>
            <p class="text-body !text-ink-on-solid truncate">{{ form.phone || "-" }}</p>
          </div>

          <div v-if="form.email" class="flex items-center gap-3">
            <div class="flex justify-center items-center bg-ink-on-solid/15 rounded-full w-8 h-8 shrink-0">
              <Lucide icon="Mail" class="w-4 h-4 !text-ink-on-solid" />
            </div>
            <p class="text-body !text-ink-on-solid truncate">{{ form.email }}</p>
          </div>

          <div class="flex items-start gap-3">
            <div class="flex justify-center items-center bg-ink-on-solid/15 mt-0.5 rounded-full w-8 h-8 shrink-0">
              <Lucide icon="MapPin" class="w-4 h-4 !text-ink-on-solid" />
            </div>
            <p class="text-body !text-ink-on-solid">{{ fullAddressSummary }}</p>
          </div>
        </div>
      </section>
    </template>
  </FormPage>

  <Dialog :open="showDuplicatePopup" size="lg" @close="showDuplicatePopup = false">
    <Dialog.Panel>
      <div class="p-6">
        <div class="pb-4 border-line border-b">
          <h3 class="text-section-title">Nama Perusahaan Sudah Terdaftar</h3>
          <p class="mt-1 text-caption text-ink-tertiary">
            {{ nameMatches.length }} customer lain memakai nama yang sama/mirip
          </p>
        </div>

        <div class="space-y-3 mt-4">
          <div v-for="match in nameMatches" :key="match.id_customer" class="px-4 py-3 border border-line rounded-md">
            <p class="text-body-strong">{{ match.company_name }}</p>
            <p class="mt-0.5 text-caption text-ink-tertiary">Marketing: {{ match.marketing?.name || "-" }}</p>
          </div>
        </div>

        <Alert variant="soft-warning" class="mt-4">
          Hubungi tim Key Account untuk verifikasi sebelum melanjutkan.
        </Alert>
      </div>

      <div class="flex justify-end gap-3 px-6 py-4 border-line border-t">
        <Button variant="outline-secondary" @click="showDuplicatePopup = false">Tutup</Button>
      </div>
    </Dialog.Panel>
  </Dialog>
</template>

<script setup lang="ts">
import { computed, nextTick, onMounted, reactive, ref, watch } from "vue";
import { useRouter } from "vue-router";
import { useVuelidate } from "@vuelidate/core";
import { helpers, required } from "@vuelidate/validators";
import { debounce } from "lodash";
import axios from "axios";

import Alert from "@/components/Base/Alert";
import Button from "@/components/Base/Button";
import { FormInput, FormLabel, FormTextarea } from "@/components/Base/Form";
import { Dialog } from "@/components/Base/Headless";
import Lucide from "@/components/Base/Lucide";
import Combobox from "@/components/SystemDesign/Form/Combobox.vue";
import FormPage from "@/components/SystemDesign/Form/FormPage.vue";
import RadioCard from "@/components/SystemDesign/Form/RadioCard.vue";
import RequiredAsterisk from "@/components/SystemDesign/Form/RequiredAsterisk.vue";
import { useNotification } from "@/components/SystemDesign/Notification/useNotification";
import CardSection from "@/components/SystemDesign/Page/CardSection.vue";
import { useRegionCascade } from "@/composables/useRegionCascade";
import { createResourceApi } from "@/utils/resourceApi.js";
import type { ApiResponse, CustomerCompanyNameCheck, CustomerCompanyNameMatch } from "@/types";

const router = useRouter();
const { success, error: notifyError } = useNotification();
const customerApi = createResourceApi("/customers");
const region = useRegionCascade();

const indexRoute = "customers-list";
const pageTitle = "Tambah Customer";
const pageDescription = "Tambahkan data customer baru untuk proses penawaran.";
const submitText = "Simpan Customer";

const loading = ref(false);
const formError = ref<string | null>(null);
const nameCheckStatus = ref<"idle" | "checking" | "available" | "taken">("idle");
const nameMatches = ref<CustomerCompanyNameMatch[]>([]);
const showDuplicatePopup = ref(false);

const form = reactive({
  email: "",
  customer_type: "",
  company_name: "",
  company_address: "",
  province_id: "",
  regency_id: "",
  district_id: "",
  village_id: "",
  postal_code: "",
  phone: "",
});

const fullAddressSummary = computed(() => {
  const villageName = region.villages.value.find((v) => v.id === form.village_id)?.name;
  const districtName = region.districts.value.find((d) => d.id === form.district_id)?.name;
  const regencyName = region.regencies.value.find((r) => r.id === form.regency_id)?.name;
  const provinceName = region.provinces.value.find((p) => p.id === form.province_id)?.name;

  const parts = [
    form.company_address.trim(),
    [villageName, districtName].filter(Boolean).join(", "),
    [regencyName, provinceName].filter(Boolean).join(", "),
    form.postal_code.trim(),
  ].filter(Boolean);

  return parts.length ? parts.join(", ") : "-";
});

const companyInitial = computed(() => (form.company_name.trim().charAt(0) || "C").toUpperCase());

const rules = {
  company_name: { required: helpers.withMessage("Nama perusahaan wajib diisi", required) },
  province_id: { required: helpers.withMessage("Provinsi wajib dipilih", required) },
  regency_id: { required: helpers.withMessage("Kabupaten/Kota wajib dipilih", required) },
  customer_type: { required: helpers.withMessage("Jenis customer wajib dipilih", required) },
  company_address: { required: helpers.withMessage("Alamat perusahaan wajib diisi", required) },
  district_id: { required: helpers.withMessage("Kecamatan wajib dipilih", required) },
  village_id: { required: helpers.withMessage("Kelurahan/Desa wajib dipilih", required) },
  postal_code: { required: helpers.withMessage("Kode pos wajib diisi", required) },
};

const v$ = useVuelidate(rules, form);

watch(
  () => form.province_id,
  async (newProv) => {
    form.regency_id = "";
    await region.fetchRegencies(newProv || null);
  },
);

watch(
  () => form.regency_id,
  async (newRegency) => {
    form.district_id = "";
    await region.fetchDistricts(newRegency || null);
  },
);

watch(
  () => form.district_id,
  async (newDistrict) => {
    form.village_id = "";
    await region.fetchVillages(newDistrict || null);
  },
);

watch(
  () => form.village_id,
  (newVillage) => {
    if (!newVillage) return;
    const matched = region.villages.value.find((v) => v.id === newVillage);
    if (matched && matched.postal_code) {
      form.postal_code = matched.postal_code;
    }
  },
);

watch(() => form.company_name, debounce(checkCompanyName, 400));

onMounted(async () => {
  await region.fetchProvinces();
});

async function checkCompanyName() {
  const companyName = form.company_name.trim();
  if (!companyName) {
    nameCheckStatus.value = "idle";
    nameMatches.value = [];
    return;
  }

  nameCheckStatus.value = "checking";
  try {
    const { data } = await axios.get<ApiResponse<CustomerCompanyNameCheck>>("/api/customers/check-company-name", {
      params: { company_name: companyName },
    });
    nameMatches.value = data.data.matches || [];
    nameCheckStatus.value = data.data.available ? "available" : "taken";
  } catch {
    nameCheckStatus.value = "idle";
    nameMatches.value = [];
  }
}

function updateCompanyNameWithCaret(event: Event) {
  const target = event.target as HTMLInputElement;
  const cursorPos = target.selectionStart;
  form.company_name = target.value.toUpperCase();
  nextTick(() => {
    target.setSelectionRange(cursorPos, cursorPos);
  });
}

function getFieldError(field: keyof typeof form) {
  return v$.value[field]?.$errors[0]?.$message?.toString() || "";
}

async function submit() {
  formError.value = null;
  const isValid = await v$.value.$validate();
  if (!isValid) {
    notifyError("Gagal", "Harap periksa isian Anda.");
    return;
  }

  loading.value = true;
  try {
    const createPayload = {
      corporate_detail: {
        email: form.email,
        customer_type: form.customer_type,
        company_name: form.company_name,
        phone: form.phone,
      },
      head_office_address: {
        address_line: form.company_address,
        province_id: form.province_id,
        regency_id: form.regency_id,
        district_id: form.district_id,
        village_id: form.village_id,
        postal_code: form.postal_code,
      },
    };
    await customerApi.store(createPayload);
    success("Berhasil", "Customer berhasil ditambahkan");

    router.push({ name: indexRoute });
  } catch (e: any) {
    const errors = e.response?.data?.errors;
    if (e.response?.status === 422 && errors) {
      formError.value = Object.values(errors)
        .map((v: any) => v?.[0])
        .filter(Boolean)
        .join("\n");
    } else {
      formError.value = e.response?.data?.message ?? "Terjadi kesalahan";
    }
  } finally {
    loading.value = false;
  }
}

function cancel() {
  if (loading.value) return;
  router.push({ name: indexRoute });
}
</script>
