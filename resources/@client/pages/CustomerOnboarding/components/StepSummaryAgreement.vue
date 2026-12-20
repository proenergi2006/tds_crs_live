<template>
  <div class="space-y-6">
    <h2 class="text-section-title text-xl">Ringkasan &amp; Persetujuan</h2>

    <div class="space-y-5">
      <div v-for="section in summarySections" :key="section.title" class="bg-surface shadow-sm p-6 rounded-lg">
        <div class="mb-3 pb-2 border-line border-b text-overline">{{ section.title }}</div>
        <div class="gap-3 grid md:grid-cols-2 bg-subtle p-4 rounded">
          <div
            v-for="row in section.rows"
            :key="row.label"
            class="flex justify-between gap-4 pb-1 border-line border-b min-w-0"
          >
            <span class="text-form-label">{{ row.label }}</span>
            <span class="text-body-strong text-right break-words min-w-0" :class="{ 'font-mono': row.mono }">
              {{ row.value }}
            </span>
          </div>
        </div>
      </div>
    </div>

    <div class="bg-surface shadow-sm p-6 rounded-lg">
      <div class="mb-3 pb-2 border-line border-b text-overline">PERSETUJUAN</div>

      <div class="space-y-4">
        <div>
          <FormLabel class="block !mb-1 text-form-label">
            Diperbarui oleh
            <RequiredAsterisk />
          </FormLabel>
          <FormInput
            v-model="form.agreement.updated_by"
            type="text"
            placeholder="Nama pengisi form"
            :class="errors['agreement.updated_by'] ? 'input-error' : ''"
          />
          <small v-if="errors['agreement.updated_by']" class="block input-error-text">
            {{ errors["agreement.updated_by"] }}
          </small>
        </div>

        <div>
          <FormCheck>
            <FormCheck.Input id="agreement-agree" v-model="form.agreement.agree" type="checkbox" />
            <FormCheck.Label htmlFor="agreement-agree">
              Setujui Syarat &amp; Ketentuan: saya menyatakan bahwa data di atas benar adanya.
            </FormCheck.Label>
          </FormCheck>
          <small v-if="errors['agreement.agree']" class="block input-error-text">{{ errors["agreement.agree"] }}</small>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup lang="ts">
import { computed } from "vue";

import { FormCheck, FormInput, FormLabel } from "@/components/Base/Form";
import RequiredAsterisk from "@/components/SystemDesign/Form/RequiredAsterisk.vue";
import type { RegionOption, useRegionCascade } from "@/composables/useRegionCascade";

import type { OnboardingForm } from "../types";
import {
  incoTermsOptions,
  operatingHoursOptions,
  paymentMethodOptions,
  paymentTermBasisOptions,
  paymentTermOptions,
  qualityCheckingOptions,
  quantityCheckingOptions,
  resolveOptionLabel,
  siteEnvironmentOptions,
  storageTypeOptions,
} from "../optionSets";

const props = defineProps<{
  form: OnboardingForm;
  errors: Record<string, string>;
  headOfficeRegion: ReturnType<typeof useRegionCascade>;
  npwpRegion: ReturnType<typeof useRegionCascade>;
}>();

function resolveRegionName(id: string | null | undefined, options: RegionOption[]): string {
  if (!id) return "-";
  return options.find((o) => o.id === id)?.name || "-";
}

function withOther(
  value: string,
  otherValue: string,
  options: Array<{ code?: string; value?: string; label: string }>,
): string {
  if (!value) return "-";
  if (value === "Other" || value === "other") return otherValue || "Lainnya";
  return resolveOptionLabel(value, options);
}

const summarySections = computed<{ title: string; rows: { label: string; value: string; mono?: boolean }[] }[]>(() => [
  {
    title: "Informasi Perusahaan",
    rows: [
      { label: "Nama Perusahaan", value: props.form.identity.company_name || "-" },
      { label: "Perusahaan Induk", value: props.form.identity.parent_company || "-" },
      { label: "Alamat Kantor Pusat", value: props.form.identity.company_address || "-" },
      {
        label: "Provinsi Kantor Pusat",
        value: resolveRegionName(props.form.identity.province_id, props.headOfficeRegion.provinces.value),
      },
      {
        label: "Kabupaten/Kota Kantor Pusat",
        value: resolveRegionName(props.form.identity.regency_id, props.headOfficeRegion.regencies.value),
      },
      {
        label: "Kecamatan Kantor Pusat",
        value: resolveRegionName(props.form.identity.district_id, props.headOfficeRegion.districts.value),
      },
      {
        label: "Kelurahan/Desa Kantor Pusat",
        value: resolveRegionName(props.form.identity.village_id, props.headOfficeRegion.villages.value),
      },
      { label: "Kode Pos", value: props.form.identity.postal_code || "-" },
      { label: "Telepon", value: props.form.identity.phone || "-" },
      { label: "Fax", value: props.form.identity.fax || "-" },
      { label: "Email", value: props.form.identity.email || "-" },
      { label: "Website", value: props.form.identity.website || "-" },
      { label: "Alamat NPWP", value: props.form.registered_address.address_line || "-" },
      {
        label: "Provinsi NPWP",
        value: resolveRegionName(props.form.registered_address.province_id, props.npwpRegion.provinces.value),
      },
      {
        label: "Kabupaten/Kota NPWP",
        value: resolveRegionName(props.form.registered_address.regency_id, props.npwpRegion.regencies.value),
      },
      {
        label: "Kecamatan NPWP",
        value: resolveRegionName(props.form.registered_address.district_id, props.npwpRegion.districts.value),
      },
      {
        label: "Kelurahan/Desa NPWP",
        value: resolveRegionName(props.form.registered_address.village_id, props.npwpRegion.villages.value),
      },
      {
        label: "Jenis Usaha",
        value:
          props.form.identity.business_type === "Other"
            ? props.form.identity.business_type_other || "-"
            : props.form.identity.business_type || "-",
      },
      {
        label: "Kepemilikan",
        value:
          props.form.identity.ownership_type === "Other"
            ? props.form.identity.ownership_type_other || "-"
            : props.form.identity.ownership_type || "-",
      },
      {
        label: "Incoterms",
        value: withOther(props.form.identity.inco_terms, props.form.identity.inco_terms_other, incoTermsOptions),
      },
    ],
  },
  ...props.form.contacts.map((contact, idx) => ({
    title: contact.full_name ? `Kontak #${idx + 1} - ${contact.full_name}` : `Kontak #${idx + 1}`,
    rows: [
      { label: "Nama", value: contact.full_name || "-" },
      { label: "Divisi/Bagian", value: contact.position || "-" },
      { label: "Telepon", value: contact.phone || "-" },
      { label: "HP", value: contact.mobile || "-" },
      { label: "Email", value: contact.email || "-" },
    ],
  })),
  {
    title: "Lampiran Dokumen",
    rows: [
      { label: "NIB", value: props.form.documents.nib.number || "-", mono: true },
      { label: "NPWP", value: props.form.documents.npwp.number || "-", mono: true },
      {
        label: "Dokumen Lainnya",
        value:
          props.form.documents.dokumen_lainnya.length > 0
            ? `${props.form.documents.dokumen_lainnya.length} file diunggah`
            : "-",
      },
    ],
  },
  {
    title: "Informasi Pembayaran",
    rows: [
      { label: "Metode Perhitungan Harga", value: props.form.payment.pricing_method || "-" },
      {
        label: "Metode Pembayaran",
        value: withOther(
          props.form.payment.method,
          props.form.payment.method_other,
          paymentMethodOptions.map((v) => ({ value: v, label: v })),
        ),
      },
      {
        label: "Termin Pembayaran",
        value: props.form.payment.term ? resolveOptionLabel(props.form.payment.term, paymentTermOptions) : "-",
      },
      {
        label: "Jangka Waktu (Hari)",
        value:
          props.form.payment.term === "CREDIT" && props.form.payment.term_days !== null
            ? String(props.form.payment.term_days)
            : "-",
      },
      {
        label: "Dasar Perhitungan Termin",
        value:
          props.form.payment.term === "CREDIT" && props.form.payment.term_basis
            ? resolveOptionLabel(props.form.payment.term_basis, paymentTermBasisOptions)
            : "-",
      },
      { label: "Nama Bank", value: props.form.payment.bank_name || "-" },
      { label: "Alamat Bank", value: props.form.payment.bank_address || "-" },
      { label: "Nomor Rekening", value: props.form.payment.account_number || "-" },
      { label: "Mata Uang", value: props.form.payment.currency || "-" },
      {
        label: "Memiliki Fasilitas Kredit",
        value: props.form.payment.has_credit
          ? props.form.payment.creditor_name
            ? `Ya (${props.form.payment.creditor_name})`
            : "Ya"
          : "Tidak",
      },
      { label: "Faktur Pajak", value: props.form.payment.invoice_tax ? "Ya" : "Tidak" },
      { label: "Catatan", value: props.form.payment.note || "-" },
    ],
  },
  {
    title: "Informasi Logistik",
    rows: [
      {
        label: "Lingkungan Site",
        value: withOther(
          props.form.logistics.site_environment,
          props.form.logistics.site_environment_other,
          siteEnvironmentOptions,
        ),
      },
      { label: "Catatan Lingkungan Site", value: props.form.logistics.site_environment_notes || "-" },
      {
        label: "Tipe Penyimpanan",
        value: withOther(
          props.form.logistics.storage_type,
          props.form.logistics.storage_type_other,
          storageTypeOptions,
        ),
      },
      { label: "Catatan Penyimpanan", value: props.form.logistics.storage_notes || "-" },
      {
        label: "Jam Operasional",
        value: withOther(
          props.form.logistics.operating_hours,
          props.form.logistics.operating_hours_other,
          operatingHoursOptions,
        ),
      },
      {
        label: "Pengecekan Kualitas",
        value:
          props.form.logistics.quality_checking_method === "other"
            ? props.form.logistics.quality_checking_notes || "Lainnya"
            : props.form.logistics.quality_checking_method
              ? resolveOptionLabel(props.form.logistics.quality_checking_method, qualityCheckingOptions)
              : "-",
      },
      {
        label: "Pengecekan Kuantitas",
        value:
          props.form.logistics.quantity_checking_method === "other"
            ? props.form.logistics.quantity_checking_notes || "Lainnya"
            : props.form.logistics.quantity_checking_method
              ? resolveOptionLabel(props.form.logistics.quantity_checking_method, quantityCheckingOptions)
              : "-",
      },
      {
        label: "Kapasitas Truk Maksimal (m³)",
        value:
          props.form.logistics.max_truck_capacity_min !== null || props.form.logistics.max_truck_capacity_max !== null
            ? `${props.form.logistics.max_truck_capacity_min ?? "-"} - ${props.form.logistics.max_truck_capacity_max ?? "-"}`
            : "-",
      },
      { label: "Mendukung Pengiriman Kapal", value: props.form.logistics.supports_vessel_delivery ? "Ya" : "Tidak" },
      { label: "Catatan Produk", value: props.form.logistics.product_notes || "-" },
      {
        label: "Estimasi Volume Bulanan",
        value:
          props.form.logistics.estimated_monthly_volume !== null
            ? String(props.form.logistics.estimated_monthly_volume)
            : "-",
      },
    ],
  },
]);
</script>
