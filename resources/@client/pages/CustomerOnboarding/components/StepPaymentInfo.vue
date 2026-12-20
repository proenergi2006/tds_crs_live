<template>
  <div class="space-y-6">
    <h2 class="text-section-title text-xl">Informasi Pembayaran</h2>
    <p class="text-caption">Lengkapi metode dan termin pembayaran, serta data rekening bank yang digunakan.</p>

    <div class="grid grid-cols-1 gap-6 md:grid-cols-2">
      <div class="rounded-lg bg-surface p-6 shadow-sm">
        <div class="text-overline mb-3 border-b border-line pb-2">METODE PEMBAYARAN</div>
        <div class="space-y-2">
          <FormCheck v-for="(opt, idx) in paymentMethodOptions" :key="opt">
            <FormCheck.Input :id="'payment-method-' + idx" v-model="form.payment.method" type="radio" :value="opt" />
            <FormCheck.Label :htmlFor="'payment-method-' + idx">{{ opt }}</FormCheck.Label>
          </FormCheck>
          <FormCheck>
            <FormCheck.Input id="payment-method-other" v-model="form.payment.method" type="radio" value="Other" />
            <FormCheck.Label htmlFor="payment-method-other">Lainnya,</FormCheck.Label>
          </FormCheck>
          <FormInput
            v-if="form.payment.method === 'Other'"
            v-model="form.payment.method_other"
            type="text"
            placeholder="Sebutkan"
          />
          <small v-if="errors['payment.method']" class="block input-error-text">{{ errors["payment.method"] }}</small>
        </div>
      </div>

      <div class="rounded-lg bg-surface p-6 shadow-sm">
        <div class="text-overline mb-3 border-b border-line pb-2">TERMIN PEMBAYARAN</div>
        <div class="space-y-2">
          <FormCheck v-for="opt in paymentTermOptions" :key="opt.code">
            <FormCheck.Input
              :id="'payment-term-' + opt.code"
              v-model="form.payment.term"
              type="radio"
              :value="opt.code"
            />
            <FormCheck.Label :htmlFor="'payment-term-' + opt.code">{{ opt.label }}</FormCheck.Label>
          </FormCheck>
        </div>

        <div v-if="form.payment.term === 'CREDIT'" class="mt-4 grid gap-4 md:grid-cols-2">
          <div>
            <FormLabel class="text-form-label !mb-1 block">Jangka Waktu (Hari)</FormLabel>
            <FormInput
              v-model="form.payment.term_days"
              type="number"
              min="0"
              :class="errors['payment.term_days'] ? 'input-error' : ''"
            />
            <small v-if="errors['payment.term_days']" class="block input-error-text">
              {{ errors["payment.term_days"] }}
            </small>
          </div>
          <div>
            <Listbox
              :model-value="form.payment.term_basis"
              :options="termBasisOptions"
              label="Dasar Perhitungan Termin"
              placeholder="Pilih…"
              :error="errors['payment.term_basis']"
              @update:model-value="form.payment.term_basis = String($event ?? '')"
            />
          </div>
        </div>
      </div>
    </div>

    <div class="rounded-lg bg-surface p-6 shadow-sm">
      <div class="text-overline mb-1 border-b border-line pb-2">BANK</div>
      <p class="text-caption mb-3">Rekening bank yang digunakan perusahaan untuk menerima pembayaran/refund.</p>
      <div class="grid gap-4 md:grid-cols-3">
        <div>
          <FormLabel class="text-form-label !mb-1 block">Nama Bank</FormLabel>
          <FormInput v-model="form.payment.bank_name" type="text" placeholder="mis. Bank Mandiri" />
        </div>
        <div>
          <FormLabel class="text-form-label !mb-1 block">Nomor Rekening</FormLabel>
          <FormInput v-model="form.payment.account_number" type="text" placeholder="mis. 1234567890" />
        </div>
        <div>
          <FormLabel class="text-form-label !mb-1 block">Mata Uang</FormLabel>
          <FormInput :model-value="form.payment.currency" type="text" disabled />
        </div>
        <div class="md:col-span-3">
          <FormLabel class="text-form-label !mb-1 block">Alamat Bank</FormLabel>
          <FormTextarea v-model="form.payment.bank_address" rows="3" placeholder="Alamat kantor cabang bank" />
        </div>
      </div>
    </div>

    <div class="grid grid-cols-1 gap-6 md:grid-cols-2">
      <div class="rounded-lg bg-surface p-6 shadow-sm">
        <div id="credit-facility-label" class="text-overline mb-2">Memiliki Fasilitas Kredit atau Pinjaman Bank?</div>
        <p class="text-caption mb-3">Informasi ini membantu proses evaluasi kredit oleh tim finance kami.</p>
        <div role="radiogroup" aria-labelledby="credit-facility-label" class="grid max-w-xs grid-cols-2 gap-3">
          <button
            type="button"
            role="radio"
            :aria-checked="form.payment.has_credit === true"
            :tabindex="form.payment.has_credit === true ? 0 : -1"
            class="min-h-11 rounded-lg px-4 py-2 text-center text-body transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-focus/20"
            :class="
              form.payment.has_credit === true
                ? 'border-2 border-primary-border bg-primary-subtle font-semibold text-primary-text'
                : 'border border-line-input bg-surface text-ink-secondary hover:border-primary-border'
            "
            @click="form.payment.has_credit = true"
            @keydown.left.prevent="form.payment.has_credit = false"
            @keydown.right.prevent="form.payment.has_credit = false"
            @keydown.up.prevent="form.payment.has_credit = false"
            @keydown.down.prevent="form.payment.has_credit = false"
          >
            Ya
          </button>
          <button
            type="button"
            role="radio"
            :aria-checked="form.payment.has_credit === false"
            :tabindex="form.payment.has_credit === false ? 0 : -1"
            class="min-h-11 rounded-lg px-4 py-2 text-center text-body transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-focus/20"
            :class="
              form.payment.has_credit === false
                ? 'border-2 border-primary-border bg-primary-subtle font-semibold text-primary-text'
                : 'border border-line-input bg-surface text-ink-secondary hover:border-primary-border'
            "
            @click="form.payment.has_credit = false"
            @keydown.left.prevent="form.payment.has_credit = true"
            @keydown.right.prevent="form.payment.has_credit = true"
            @keydown.up.prevent="form.payment.has_credit = true"
            @keydown.down.prevent="form.payment.has_credit = true"
          >
            Tidak
          </button>
        </div>
        <FormInput
          v-if="form.payment.has_credit === true"
          v-model="form.payment.creditor_name"
          type="text"
          class="mt-3"
          placeholder="Nama Pemberi Kredit atau Pinjaman"
        />
      </div>

      <div class="rounded-lg bg-surface p-6 shadow-sm">
        <FormCheck class="mb-4">
          <FormCheck.Input id="invoice-tax" v-model="form.payment.invoice_tax" type="checkbox" />
          <FormCheck.Label htmlFor="invoice-tax">Faktur Pajak</FormCheck.Label>
        </FormCheck>

        <FormLabel class="text-form-label !mb-1 block">Catatan</FormLabel>
        <FormTextarea
          v-model="form.payment.note"
          rows="4"
          placeholder="Catatan tambahan terkait pembayaran (opsional)"
        />
      </div>
    </div>
  </div>
</template>

<script setup lang="ts">
import { computed, watch } from "vue";

import { FormCheck, FormInput, FormLabel, FormTextarea } from "@/components/Base/Form";
import Listbox, { type SelectOption } from "@/components/SystemDesign/Form/Listbox.vue";

import type { OnboardingForm } from "../types";
import { paymentMethodOptions, paymentTermBasisOptions, paymentTermOptions } from "../optionSets";

const props = defineProps<{ form: OnboardingForm; errors: Record<string, string> }>();

const termBasisOptions = computed<SelectOption[]>(() =>
  paymentTermBasisOptions.map((opt) => ({ value: opt.code, label: opt.label })),
);

watch(
  () => props.form.payment.term,
  (val) => {
    if (val !== "CREDIT") {
      props.form.payment.term_days = null;
      props.form.payment.term_basis = "";
    }
  },
);
</script>
