<template>
  <div class="space-y-6">
    <h2 class="text-section-title text-xl">Informasi Perusahaan</h2>
    <p class="text-caption">
      Lengkapi identitas dan alamat perusahaan sesuai dokumen resmi (KTP/Akta, NPWP). Data ini akan digunakan sebagai
      acuan proses verifikasi KYC.
    </p>

    <div class="space-y-4 rounded-lg bg-surface p-6 shadow-sm">
      <div>
        <FormLabel class="text-form-label !mb-1 block">
          Nama Perusahaan Terdaftar
          <RequiredAsterisk />
        </FormLabel>
        <FormInput
          v-model="form.identity.company_name"
          type="text"
          placeholder="mis. PT Contoh Sejahtera Abadi"
          readonly
          :class="errors['identity.company_name'] ? 'input-error' : ''"
        />
        <small v-if="errors['identity.company_name']" class="block input-error-text">
          {{ errors["identity.company_name"] }}
        </small>
        <p class="text-caption mt-1">
          Nama perusahaan mengikuti data yang sudah terdaftar, tidak dapat diubah di sini.
        </p>
      </div>

      <div>
        <FormLabel class="text-form-label !mb-1 block">Perusahaan Induk (jika ada)</FormLabel>
        <FormInput v-model="form.identity.parent_company" type="text" placeholder="mis. PT Induk Group (opsional)" />
      </div>
    </div>

    <div class="rounded-lg bg-surface p-6 shadow-sm">
      <div class="text-overline mb-1 border-b border-line pb-2">ALAMAT KANTOR PUSAT</div>
      <p class="text-caption mb-3">Alamat kantor pusat yang aktif saat ini beroperasi.</p>

      <div class="space-y-4">
        <div>
          <FormLabel class="text-form-label !mb-1 block">
            Alamat
            <RequiredAsterisk />
          </FormLabel>
          <FormTextarea
            v-model="form.identity.company_address"
            rows="3"
            placeholder="Nama jalan, nomor, gedung, lantai, dst."
            :class="errors['identity.company_address'] ? 'input-error' : ''"
          />
          <small v-if="errors['identity.company_address']" class="block input-error-text">
            {{ errors["identity.company_address"] }}
          </small>
        </div>

        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
          <div>
            <FormLabel class="text-form-label !mb-1 block">Provinsi</FormLabel>
            <Combobox
              :model-value="form.identity.province_id ?? ''"
              :options="headOfficeRegion.provinceOptions.value"
              placeholder="Cari Provinsi"
              :loading="headOfficeRegion.loadingProvinces.value"
              :invalid="Boolean(errors['identity.province_id'])"
              @update:model-value="onHeadOfficeProvinceChange"
            />
            <small v-if="errors['identity.province_id']" class="block input-error-text">
              {{ errors["identity.province_id"] }}
            </small>
          </div>
          <div>
            <FormLabel class="text-form-label !mb-1 block">Kabupaten/Kota</FormLabel>
            <Combobox
              :model-value="form.identity.regency_id ?? ''"
              :options="headOfficeRegion.regencyOptions.value"
              :placeholder="form.identity.province_id ? 'Cari Kabupaten/Kota' : '-- Pilih Provinsi dulu --'"
              :disabled="!form.identity.province_id"
              :loading="headOfficeRegion.loadingRegencies.value"
              :invalid="Boolean(errors['identity.regency_id'])"
              @update:model-value="onHeadOfficeRegencyChange"
            />
            <small v-if="errors['identity.regency_id']" class="block input-error-text">
              {{ errors["identity.regency_id"] }}
            </small>
          </div>
          <div>
            <FormLabel class="text-form-label !mb-1 block">Kecamatan</FormLabel>
            <Combobox
              :model-value="form.identity.district_id ?? ''"
              :options="headOfficeRegion.districtOptions.value"
              :placeholder="form.identity.regency_id ? 'Cari Kecamatan' : '-- Pilih Kabupaten/Kota dulu --'"
              :disabled="!form.identity.regency_id"
              :loading="headOfficeRegion.loadingDistricts.value"
              @update:model-value="onHeadOfficeDistrictChange"
            />
          </div>
          <div>
            <FormLabel class="text-form-label !mb-1 block">Kelurahan/Desa</FormLabel>
            <Combobox
              :model-value="form.identity.village_id ?? ''"
              :options="headOfficeRegion.villageOptions.value"
              :placeholder="form.identity.district_id ? 'Cari Kelurahan/Desa' : '-- Pilih Kecamatan dulu --'"
              :disabled="!form.identity.district_id"
              :loading="headOfficeRegion.loadingVillages.value"
              @update:model-value="onHeadOfficeVillageChange"
            />
          </div>
        </div>

        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
          <div>
            <FormLabel class="text-form-label !mb-1 block">Kode Pos</FormLabel>
            <FormInput v-model="form.identity.postal_code" type="text" placeholder="mis. 12345" />
          </div>
          <div>
            <FormLabel class="text-form-label !mb-1 block">Telepon Perusahaan</FormLabel>
            <FormInput v-model="form.identity.phone" type="text" placeholder="mis. 021-1234567" />
            <p class="text-caption mt-1">Nomor kantor perusahaan, bukan nomor pribadi PIC.</p>
          </div>
          <div>
            <FormLabel class="text-form-label !mb-1 block">Fax</FormLabel>
            <FormInput v-model="form.identity.fax" type="text" placeholder="mis. 021-1234568 (opsional)" />
          </div>
          <div>
            <FormLabel class="text-form-label !mb-1 block">Email Perusahaan</FormLabel>
            <FormInput
              v-model="form.identity.email"
              type="email"
              placeholder="mis. info@perusahaan.com"
              :class="errors['identity.email'] ? 'input-error' : ''"
            />
            <small v-if="errors['identity.email']" class="block input-error-text">{{ errors["identity.email"] }}</small>
            <p v-else class="text-caption mt-1">Email umum perusahaan, bukan email pribadi PIC.</p>
          </div>
        </div>

        <div>
          <FormLabel class="text-form-label !mb-1 block">Website</FormLabel>
          <FormInput
            v-model="form.identity.website"
            type="text"
            placeholder="mis. https://www.perusahaan.com (opsional)"
          />
        </div>
      </div>
    </div>

    <div class="rounded-lg bg-surface p-6 shadow-sm">
      <div class="text-overline mb-1 border-b border-line pb-2">ALAMAT NPWP (TERDAFTAR)</div>
      <p class="text-caption mb-3">Alamat sesuai yang tertera di kartu/dokumen NPWP perusahaan.</p>

      <FormCheck class="mb-4">
        <FormCheck.Input id="npwp-same-as-head-office" v-model="npwpSameAsHeadOffice" type="checkbox" />
        <FormCheck.Label htmlFor="npwp-same-as-head-office">Alamat NPWP sama dengan Kantor Pusat</FormCheck.Label>
      </FormCheck>

      <div v-if="!npwpSameAsHeadOffice" class="space-y-4">
        <div>
          <FormLabel class="text-form-label !mb-1 block">Alamat</FormLabel>
          <FormTextarea
            v-model="form.registered_address.address_line"
            rows="3"
            placeholder="Alamat sesuai dokumen NPWP"
            :class="errors['registered_address.address_line'] ? 'input-error' : ''"
          />
          <small v-if="errors['registered_address.address_line']" class="block input-error-text">
            {{ errors["registered_address.address_line"] }}
          </small>
        </div>

        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
          <div>
            <FormLabel class="text-form-label !mb-1 block">Provinsi</FormLabel>
            <Combobox
              :model-value="form.registered_address.province_id ?? ''"
              :options="npwpRegion.provinceOptions.value"
              placeholder="Cari Provinsi"
              :loading="npwpRegion.loadingProvinces.value"
              @update:model-value="onNpwpProvinceChange"
            />
          </div>
          <div>
            <FormLabel class="text-form-label !mb-1 block">Kabupaten/Kota</FormLabel>
            <Combobox
              :model-value="form.registered_address.regency_id ?? ''"
              :options="npwpRegion.regencyOptions.value"
              :placeholder="form.registered_address.province_id ? 'Cari Kabupaten/Kota' : '-- Pilih Provinsi dulu --'"
              :disabled="!form.registered_address.province_id"
              :loading="npwpRegion.loadingRegencies.value"
              @update:model-value="onNpwpRegencyChange"
            />
          </div>
          <div>
            <FormLabel class="text-form-label !mb-1 block">Kecamatan</FormLabel>
            <Combobox
              :model-value="form.registered_address.district_id ?? ''"
              :options="npwpRegion.districtOptions.value"
              :placeholder="form.registered_address.regency_id ? 'Cari Kecamatan' : '-- Pilih Kabupaten/Kota dulu --'"
              :disabled="!form.registered_address.regency_id"
              :loading="npwpRegion.loadingDistricts.value"
              @update:model-value="onNpwpDistrictChange"
            />
          </div>
          <div>
            <FormLabel class="text-form-label !mb-1 block">Kelurahan/Desa</FormLabel>
            <Combobox
              :model-value="form.registered_address.village_id ?? ''"
              :options="npwpRegion.villageOptions.value"
              :placeholder="form.registered_address.district_id ? 'Cari Kelurahan/Desa' : '-- Pilih Kecamatan dulu --'"
              :disabled="!form.registered_address.district_id"
              :loading="npwpRegion.loadingVillages.value"
              @update:model-value="onNpwpVillageChange"
            />
          </div>
        </div>

        <div class="max-w-xs">
          <FormLabel class="text-form-label !mb-1 block">Kode Pos</FormLabel>
          <FormInput v-model="form.registered_address.postal_code" type="text" placeholder="mis. 12345" />
        </div>
      </div>
    </div>

    <div class="grid gap-6 md:grid-cols-3">
      <div class="rounded-lg bg-surface p-6 shadow-sm">
        <div class="text-overline mb-3 border-b border-line pb-2">JENIS USAHA</div>
        <div class="space-y-2">
          <FormCheck v-for="(opt, idx) in typeBusinessOptions" :key="opt">
            <FormCheck.Input
              :id="'business-type-' + idx"
              v-model="form.identity.business_type"
              type="radio"
              :value="opt"
            />
            <FormCheck.Label :htmlFor="'business-type-' + idx">{{ opt }}</FormCheck.Label>
          </FormCheck>
          <FormCheck>
            <FormCheck.Input
              id="business-type-other"
              v-model="form.identity.business_type"
              type="radio"
              value="Other"
            />
            <FormCheck.Label htmlFor="business-type-other">Lainnya,</FormCheck.Label>
          </FormCheck>
          <FormInput
            v-if="form.identity.business_type === 'Other'"
            v-model="form.identity.business_type_other"
            type="text"
            placeholder="Sebutkan"
          />
        </div>
      </div>

      <div class="rounded-lg bg-surface p-6 shadow-sm">
        <div class="text-overline mb-3 border-b border-line pb-2">KEPEMILIKAN</div>
        <div class="space-y-2">
          <FormCheck v-for="(opt, idx) in ownershipOptions" :key="opt">
            <FormCheck.Input
              :id="'ownership-' + idx"
              v-model="form.identity.ownership_type"
              type="radio"
              :value="opt"
            />
            <FormCheck.Label :htmlFor="'ownership-' + idx">{{ opt }}</FormCheck.Label>
          </FormCheck>
          <FormCheck>
            <FormCheck.Input id="ownership-other" v-model="form.identity.ownership_type" type="radio" value="Other" />
            <FormCheck.Label htmlFor="ownership-other">Lainnya,</FormCheck.Label>
          </FormCheck>
          <FormInput
            v-if="form.identity.ownership_type === 'Other'"
            v-model="form.identity.ownership_type_other"
            type="text"
            placeholder="Sebutkan"
          />
        </div>
      </div>

      <div class="rounded-lg bg-surface p-6 shadow-sm">
        <div class="text-overline mb-3 border-b border-line pb-2">INCOTERMS</div>
        <div class="space-y-2">
          <FormCheck v-for="(opt, idx) in incoTermsOptions" :key="opt.code">
            <FormCheck.Input
              :id="'inco-terms-' + idx"
              v-model="form.identity.inco_terms"
              type="radio"
              :value="opt.code"
            />
            <FormCheck.Label :htmlFor="'inco-terms-' + idx">{{ opt.code }} - {{ opt.label }}</FormCheck.Label>
          </FormCheck>
          <FormCheck>
            <FormCheck.Input id="inco-terms-other" v-model="form.identity.inco_terms" type="radio" value="Other" />
            <FormCheck.Label htmlFor="inco-terms-other">Lainnya,</FormCheck.Label>
          </FormCheck>
          <FormInput
            v-if="form.identity.inco_terms === 'Other'"
            v-model="form.identity.inco_terms_other"
            type="text"
            placeholder="Sebutkan"
          />
        </div>
      </div>
    </div>

    <div class="rounded-lg bg-surface p-6 shadow-sm">
      <div class="text-overline mb-1 border-b border-line pb-2">PIC INVOICE (KONTAK FINANCE)</div>
      <div class="mb-3 mt-3 flex max-md:flex-wrap items-center justify-between gap-4">
        <p class="text-caption">Kontak yang bisa dihubungi terkait proses invoice dan pembayaran.</p>
        <Button
          type="button"
          size="sm"
          variant="outline-primary"
          class="inline-flex items-center gap-2 max-md:min-h-11"
          @click="addContact"
        >
          <Lucide icon="Plus" class="h-4 w-4" />
          Tambah
        </Button>
      </div>
      <p class="text-caption mb-3">Isi minimal salah satu dari Telepon, HP, atau Email.</p>
      <small v-if="errors['contacts']" class="mb-2 block input-error-text">{{ errors["contacts"] }}</small>

      <div class="space-y-3 md:hidden">
        <div
          v-for="(contact, idx) in form.contacts"
          :key="idx"
          class="space-y-3 rounded-lg border border-line bg-subtle p-4"
        >
          <div class="flex items-center justify-between gap-2 border-b border-line pb-2">
            <span class="text-body-strong">Kontak #{{ idx + 1 }}</span>
            <Button
              type="button"
              variant="soft-danger"
              rounded
              class="!h-11 !w-11 !p-0 !shadow-none"
              title="Hapus"
              aria-label="Hapus kontak"
              :disabled="form.contacts.length === 1"
              @click="removeContact(idx)"
            >
              <Lucide icon="Trash2" class="h-4 w-4" />
            </Button>
          </div>

          <div>
            <FormLabel class="text-form-label !mb-1 block">
              Nama
              <RequiredAsterisk />
            </FormLabel>
            <FormInput
              v-model="contact.full_name"
              type="text"
              placeholder="Nama lengkap PIC Finance"
              :class="errors[`contacts.${idx}.full_name`] ? 'input-error' : ''"
            />
            <small v-if="errors[`contacts.${idx}.full_name`]" class="block input-error-text">
              {{ errors[`contacts.${idx}.full_name`] }}
            </small>
          </div>

          <div>
            <FormLabel class="text-form-label !mb-1 block">
              Divisi/Bagian
              <RequiredAsterisk />
            </FormLabel>
            <FormInput
              v-model="contact.position"
              type="text"
              placeholder="mis. Finance Manager"
              :class="errors[`contacts.${idx}.position`] ? 'input-error' : ''"
            />
            <small v-if="errors[`contacts.${idx}.position`]" class="block input-error-text">
              {{ errors[`contacts.${idx}.position`] }}
            </small>
          </div>

          <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
            <div>
              <FormLabel class="text-form-label !mb-1 block">Telepon</FormLabel>
              <FormInput
                v-model="contact.phone"
                type="text"
                placeholder="mis. 021-1234567"
                :class="errors[`contacts.${idx}.phone`] ? 'input-error' : ''"
              />
              <small v-if="errors[`contacts.${idx}.phone`]" class="block input-error-text">
                {{ errors[`contacts.${idx}.phone`] }}
              </small>
            </div>
            <div>
              <FormLabel class="text-form-label !mb-1 block">HP</FormLabel>
              <FormInput
                v-model="contact.mobile"
                type="text"
                placeholder="mis. 08123456789"
                :class="errors[`contacts.${idx}.mobile`] ? 'input-error' : ''"
              />
              <small v-if="errors[`contacts.${idx}.mobile`]" class="block input-error-text">
                {{ errors[`contacts.${idx}.mobile`] }}
              </small>
            </div>
          </div>

          <div>
            <FormLabel class="text-form-label !mb-1 block">Email</FormLabel>
            <FormInput
              v-model="contact.email"
              type="email"
              placeholder="mis. finance.pic@perusahaan.com"
              :class="errors[`contacts.${idx}.email`] ? 'input-error' : ''"
            />
            <small v-if="errors[`contacts.${idx}.email`]" class="block input-error-text">
              {{ errors[`contacts.${idx}.email`] }}
            </small>
          </div>
        </div>
      </div>

      <div class="hidden overflow-x-auto rounded-xl border border-line md:block">
        <table class="w-full min-w-[880px] divide-y divide-line">
          <thead class="bg-subtle">
            <tr>
              <th class="w-12 px-3 py-2 text-form-label text-center">No</th>
              <th class="px-3 py-2 text-form-label text-left">
                Nama
                <RequiredAsterisk />
              </th>
              <th class="px-3 py-2 text-form-label text-left">
                Divisi/Bagian
                <RequiredAsterisk />
              </th>
              <th class="px-3 py-2 text-form-label text-left">Telepon</th>
              <th class="px-3 py-2 text-form-label text-left">HP</th>
              <th class="px-3 py-2 text-form-label text-left">Email</th>
              <th class="w-16 px-3 py-2 text-form-label text-center">Aksi</th>
            </tr>
          </thead>

          <tbody class="divide-y divide-line bg-surface">
            <tr v-for="(contact, idx) in form.contacts" :key="idx" class="transition hover:bg-subtle">
              <td class="px-3 py-2 num-sm text-center">{{ idx + 1 }}.</td>
              <td class="px-3 py-2">
                <FormInput
                  v-model="contact.full_name"
                  type="text"
                  placeholder="Nama lengkap PIC Finance"
                  :class="errors[`contacts.${idx}.full_name`] ? 'input-error' : ''"
                />
                <small v-if="errors[`contacts.${idx}.full_name`]" class="block input-error-text">
                  {{ errors[`contacts.${idx}.full_name`] }}
                </small>
              </td>
              <td class="px-3 py-2">
                <FormInput
                  v-model="contact.position"
                  type="text"
                  placeholder="mis. Finance Manager"
                  :class="errors[`contacts.${idx}.position`] ? 'input-error' : ''"
                />
                <small v-if="errors[`contacts.${idx}.position`]" class="block input-error-text">
                  {{ errors[`contacts.${idx}.position`] }}
                </small>
              </td>
              <td class="px-3 py-2">
                <FormInput
                  v-model="contact.phone"
                  type="text"
                  placeholder="mis. 021-1234567"
                  :class="errors[`contacts.${idx}.phone`] ? 'input-error' : ''"
                />
                <small v-if="errors[`contacts.${idx}.phone`]" class="block input-error-text">
                  {{ errors[`contacts.${idx}.phone`] }}
                </small>
              </td>
              <td class="px-3 py-2">
                <FormInput
                  v-model="contact.mobile"
                  type="text"
                  placeholder="mis. 08123456789"
                  :class="errors[`contacts.${idx}.mobile`] ? 'input-error' : ''"
                />
                <small v-if="errors[`contacts.${idx}.mobile`]" class="block input-error-text">
                  {{ errors[`contacts.${idx}.mobile`] }}
                </small>
              </td>
              <td class="px-3 py-2">
                <FormInput
                  v-model="contact.email"
                  type="email"
                  placeholder="mis. finance.pic@perusahaan.com"
                  :class="errors[`contacts.${idx}.email`] ? 'input-error' : ''"
                />
                <small v-if="errors[`contacts.${idx}.email`]" class="block input-error-text">
                  {{ errors[`contacts.${idx}.email`] }}
                </small>
              </td>
              <td class="px-3 py-2 text-center">
                <Button
                  type="button"
                  variant="soft-danger"
                  rounded
                  class="!h-11 !w-11 !p-0 !shadow-none"
                  title="Hapus"
                  aria-label="Hapus kontak"
                  :disabled="form.contacts.length === 1"
                  @click="removeContact(idx)"
                >
                  <Lucide icon="Trash2" class="h-4 w-4" />
                </Button>
              </td>
            </tr>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</template>

<script setup lang="ts">
import { ref, watch } from "vue";

import Button from "@/components/Base/Button";
import { FormCheck, FormInput, FormLabel, FormTextarea } from "@/components/Base/Form";
import Lucide from "@/components/Base/Lucide";
import Combobox, { type SelectOptionValue } from "@/components/SystemDesign/Form/Combobox.vue";
import RequiredAsterisk from "@/components/SystemDesign/Form/RequiredAsterisk.vue";
import type { useRegionCascade } from "@/composables/useRegionCascade";

import type { OnboardingForm } from "../types";
import { incoTermsOptions, ownershipOptions, typeBusinessOptions } from "../optionSets";

const props = defineProps<{
  form: OnboardingForm;
  errors: Record<string, string>;
  headOfficeRegion: ReturnType<typeof useRegionCascade>;
  npwpRegion: ReturnType<typeof useRegionCascade>;
}>();

const npwpSameAsHeadOffice = ref(false);

watch(npwpSameAsHeadOffice, (checked) => {
  if (checked) copyHeadOfficeToNpwp();
  else resetNpwpAddress();
});

function asOptionalId(value: SelectOptionValue | SelectOptionValue[] | null): string | null {
  const raw = Array.isArray(value) ? value[0] : value;
  const str = String(raw ?? "").trim();
  return str || null;
}

function onHeadOfficeProvinceChange(value: SelectOptionValue | SelectOptionValue[] | null) {
  const v = asOptionalId(value);
  props.form.identity.province_id = v;
  props.form.identity.regency_id = null;
  props.form.identity.district_id = null;
  props.form.identity.village_id = null;
  props.headOfficeRegion.fetchRegencies(v);
}

function onHeadOfficeRegencyChange(value: SelectOptionValue | SelectOptionValue[] | null) {
  const v = asOptionalId(value);
  props.form.identity.regency_id = v;
  props.form.identity.district_id = null;
  props.form.identity.village_id = null;
  props.headOfficeRegion.fetchDistricts(v);
}

function onHeadOfficeDistrictChange(value: SelectOptionValue | SelectOptionValue[] | null) {
  const v = asOptionalId(value);
  props.form.identity.district_id = v;
  props.form.identity.village_id = null;
  props.headOfficeRegion.fetchVillages(v);
}

function onHeadOfficeVillageChange(value: SelectOptionValue | SelectOptionValue[] | null) {
  props.form.identity.village_id = asOptionalId(value);
  const matched = props.headOfficeRegion.villages.value.find((v) => v.id === props.form.identity.village_id);
  if (matched && matched.postal_code) {
    props.form.identity.postal_code = matched.postal_code;
  }
}

function onNpwpProvinceChange(value: SelectOptionValue | SelectOptionValue[] | null) {
  const v = asOptionalId(value);
  props.form.registered_address.province_id = v;
  props.form.registered_address.regency_id = null;
  props.form.registered_address.district_id = null;
  props.form.registered_address.village_id = null;
  props.npwpRegion.fetchRegencies(v);
}

function onNpwpRegencyChange(value: SelectOptionValue | SelectOptionValue[] | null) {
  const v = asOptionalId(value);
  props.form.registered_address.regency_id = v;
  props.form.registered_address.district_id = null;
  props.form.registered_address.village_id = null;
  props.npwpRegion.fetchDistricts(v);
}

function onNpwpDistrictChange(value: SelectOptionValue | SelectOptionValue[] | null) {
  const v = asOptionalId(value);
  props.form.registered_address.district_id = v;
  props.form.registered_address.village_id = null;
  props.npwpRegion.fetchVillages(v);
}

function onNpwpVillageChange(value: SelectOptionValue | SelectOptionValue[] | null) {
  props.form.registered_address.village_id = asOptionalId(value);
  const matched = props.npwpRegion.villages.value.find((v) => v.id === props.form.registered_address.village_id);
  if (matched && matched.postal_code) {
    props.form.registered_address.postal_code = matched.postal_code;
  }
}

async function copyHeadOfficeToNpwp() {
  props.form.registered_address.address_line = props.form.identity.company_address;
  props.form.registered_address.province_id = props.form.identity.province_id;
  props.form.registered_address.regency_id = props.form.identity.regency_id;
  props.form.registered_address.district_id = props.form.identity.district_id;
  props.form.registered_address.village_id = props.form.identity.village_id;
  props.form.registered_address.postal_code = props.form.identity.postal_code;

  if (!props.form.registered_address.province_id) return;
  await props.npwpRegion.fetchRegencies(props.form.registered_address.province_id);
  if (!props.form.registered_address.regency_id) return;
  await props.npwpRegion.fetchDistricts(props.form.registered_address.regency_id);
  if (!props.form.registered_address.district_id) return;
  await props.npwpRegion.fetchVillages(props.form.registered_address.district_id);
}

function resetNpwpAddress() {
  props.form.registered_address.address_line = "";
  props.form.registered_address.province_id = null;
  props.form.registered_address.regency_id = null;
  props.form.registered_address.district_id = null;
  props.form.registered_address.village_id = null;
  props.form.registered_address.postal_code = "";
  props.npwpRegion.regencies.value = [];
  props.npwpRegion.districts.value = [];
  props.npwpRegion.villages.value = [];
}

function addContact() {
  props.form.contacts.push({ full_name: "", position: "", phone: "", mobile: "", email: "" });
}

function removeContact(idx: number) {
  const id = props.form.contacts[idx]?.id;
  if (id !== undefined) props.form.remove_contact_ids.push(id);
  props.form.contacts.splice(idx, 1);
}
</script>
