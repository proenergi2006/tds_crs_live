<template>
  <div @focusin="emit('focus-section')" @focusout="emit('blur-section')">
    <CardSection
      title="Termin pembayaran & rekening"
      description="Metode, termin, dan rekening bank customer."
      :collapsible="!isReadMode"
      :open="open"
      @update:open="emit('update:open', $event)"
    >
      <template v-if="!isReadMode" #action>
        <div class="flex items-center gap-1.5">
          <Badge v-if="dirty" variant="soft-warning" size="sm" class="whitespace-nowrap">Diubah</Badge>
          <Badge v-if="errorCount > 0" variant="soft-danger" size="sm" class="whitespace-nowrap">
            {{ errorCount }} error
          </Badge>
          <Button
            v-if="dirty"
            type="button"
            variant="outline-secondary"
            class="!h-7 !w-7 !p-0 !shadow-none"
            title="Urungkan perubahan"
            @click="emit('reset')"
          >
            <Lucide icon="Undo2" class="h-4 w-4" />
          </Button>
        </div>
      </template>

      <div v-if="draft && !isReadMode" class="flex flex-col gap-5 [container-type:inline-size]">
        <div class="gap-x-6 gap-y-5 grid grid-cols-1 [@container(min-width:640px)]:grid-cols-2">
          <div class="flex flex-col gap-3 min-w-0">
            <div class="flex items-center gap-2.5">
              <span class="text-overline whitespace-nowrap !text-ink-tertiary">Metode</span>
              <span class="flex-1 bg-line h-px"></span>
            </div>

            <CustomerFormField
              label="Jadwal Pembayaran"
              :errors="[fieldError('payment_schedule'), fieldError('payment_schedule_other')]"
            >
              <div class="flex items-start gap-2">
                <Listbox
                  :model-value="draft.payment_schedule"
                  :options="paymentScheduleListboxOptions"
                  placeholder="- Pilihan -"
                  clearable
                  :class="draft.payment_schedule === 'Other' ? 'w-1/3 shrink-0' : 'w-full'"
                  @update:model-value="draft.payment_schedule = String($event ?? '')"
                />
                <FormInput
                  v-if="draft.payment_schedule === 'Other'"
                  v-model="draft.payment_schedule_other"
                  class="min-w-0 flex-1"
                  placeholder="Sebutkan"
                />
              </div>
            </CustomerFormField>

            <CustomerFormField
              label="Metode Pembayaran"
              :errors="[fieldError('payment_method'), fieldError('payment_method_other')]"
            >
              <div class="flex items-start gap-2">
                <Listbox
                  :model-value="draft.payment_method"
                  :options="paymentMethodListboxOptions"
                  placeholder="- Pilihan -"
                  clearable
                  :class="draft.payment_method === 'Other' ? 'w-1/3 shrink-0' : 'w-full'"
                  @update:model-value="draft.payment_method = String($event ?? '')"
                />
                <FormInput
                  v-if="draft.payment_method === 'Other'"
                  v-model="draft.payment_method_other"
                  class="min-w-0 flex-1"
                  placeholder="Sebutkan"
                />
              </div>
            </CustomerFormField>
          </div>

          <div class="flex flex-col gap-3 min-w-0">
            <div class="flex items-center gap-2.5">
              <span class="text-overline whitespace-nowrap !text-ink-tertiary">Termin</span>
              <span class="flex-1 bg-line h-px"></span>
            </div>

            <CustomerFormField label="Termin Pembayaran" :errors="[fieldError('payment_term')]">
              <Listbox
                :model-value="draft.payment_term"
                :options="paymentTermListboxOptions"
                placeholder="- Pilihan -"
                clearable
                @update:model-value="onTermChange(String($event ?? ''))"
              />
            </CustomerFormField>

            <CustomerFormField
              v-if="draft.payment_term === 'CREDIT'"
              label="Hari & Dasar Termin"
              for-id="payment-term-days"
              :errors="[fieldError('payment_term_days'), fieldError('payment_term_basis')]"
            >
              <div class="flex gap-2">
                <FormInput
                  id="payment-term-days"
                  :model-value="draft.payment_term_days ?? ''"
                  class="w-1/3"
                  type="number"
                  min="0"
                  placeholder="cth. 30"
                  :class="fieldError('payment_term_days') ? 'input-error' : ''"
                  @update:model-value="onTermDaysChange($event)"
                />
                <Listbox
                  :model-value="draft.payment_term_basis"
                  :options="paymentTermBasisListboxOptions"
                  placeholder="- Pilihan -"
                  clearable
                  class="w-2/3"
                  @update:model-value="draft.payment_term_basis = String($event ?? '')"
                />
              </div>
            </CustomerFormField>
          </div>
        </div>

        <div class="gap-x-6 gap-y-5 grid grid-cols-1 [@container(min-width:640px)]:grid-cols-2">
          <div class="flex flex-col gap-3 min-w-0">
            <div class="flex items-center gap-2.5">
              <span class="text-overline whitespace-nowrap !text-ink-tertiary">Rekening Bank</span>
              <span class="flex-1 bg-line h-px"></span>
            </div>

            <CustomerFormField label="Nama Bank" for-id="payment-bank-name" :errors="[fieldError('bank_name')]">
              <FormInput
                id="payment-bank-name"
                v-model="draft.bank_name"
                placeholder="cth. Bank Central Asia"
                :class="fieldError('bank_name') ? 'input-error' : ''"
              />
            </CustomerFormField>

            <CustomerFormField
              label="No. Rekening"
              for-id="payment-account-number"
              :errors="[fieldError('account_number')]"
            >
              <FormInput
                id="payment-account-number"
                v-model="draft.account_number"
                placeholder="cth. 1234567890"
                :class="fieldError('account_number') ? 'input-error' : ''"
              />
            </CustomerFormField>

            <CustomerFormField label="Alamat Bank" for-id="payment-bank-address" :errors="[fieldError('bank_address')]">
              <FormTextarea
                id="payment-bank-address"
                v-model="draft.bank_address"
                rows="2"
                placeholder="Alamat cabang bank"
                :class="fieldError('bank_address') ? 'input-error' : ''"
              />
            </CustomerFormField>
          </div>

          <div class="flex flex-col gap-3 min-w-0">
            <div class="flex items-center gap-2.5">
              <span class="text-overline whitespace-nowrap !text-ink-tertiary">Lainnya</span>
              <span class="flex-1 bg-line h-px"></span>
            </div>

            <div class="flex flex-col gap-2 min-w-0">
              <FormCheck>
                <FormCheck.Input id="payment-credit-facility" type="checkbox" v-model="draft.credit_facility" />
                <FormCheck.Label htmlFor="payment-credit-facility">
                  Punya Fasilitas Kredit
                  <span class="ml-1.5 text-caption">opsional</span>
                </FormCheck.Label>
              </FormCheck>
              <CustomerFormField
                v-if="draft.credit_facility"
                label="Kreditur"
                optional
                for-id="payment-creditor"
                :errors="[fieldError('creditor')]"
              >
                <FormInput
                  id="payment-creditor"
                  v-model="draft.creditor"
                  placeholder="Nama kreditur"
                  :class="fieldError('creditor') ? 'input-error' : ''"
                />
              </CustomerFormField>
            </div>

            <div class="min-w-0">
              <FormCheck>
                <FormCheck.Input id="payment-invoice" type="checkbox" v-model="draft.invoice" />
                <FormCheck.Label htmlFor="payment-invoice">
                  Faktur Pajak
                  <span class="ml-1.5 text-caption">opsional</span>
                </FormCheck.Label>
              </FormCheck>
            </div>

            <CustomerFormField
              label="Catatan"
              optional
              for-id="payment-extra-notes"
              :errors="[fieldError('extra_notes')]"
            >
              <FormTextarea
                id="payment-extra-notes"
                v-model="draft.extra_notes"
                rows="2"
                placeholder="Catatan tambahan"
                :class="fieldError('extra_notes') ? 'input-error' : ''"
              />
            </CustomerFormField>
          </div>
        </div>
      </div>

      <DetailList v-else :items="paymentRows" :columns="1" label-width="160px" collapse-empty />
    </CardSection>
  </div>
</template>

<script setup lang="ts">
import { computed } from "vue";

import Button from "@/components/Base/Button";
import { FormCheck, FormInput, FormTextarea } from "@/components/Base/Form";
import Lucide from "@/components/Base/Lucide";
import Badge from "@/components/SystemDesign/Data/Badge.vue";
import DetailList from "@/components/SystemDesign/Data/DetailList.vue";
import Listbox, { type SelectOption } from "@/components/SystemDesign/Form/Listbox.vue";
import CardSection from "@/components/SystemDesign/Page/CardSection.vue";
import {
  paymentMethodOptions,
  paymentTermBasisOptions,
  paymentTermOptions,
} from "@/pages/CustomerOnboarding/optionSets";
import type { CustomerPaymentDraft } from "@/types";

import CustomerFormField from "./CustomerFormField.vue";

const props = defineProps<{
  draft: CustomerPaymentDraft | null;
  customer: any;
  readonly: boolean;
  open: boolean;
  dirty: boolean;
  errors: Record<string, string>;
  errorCount: number;
}>();

const emit = defineEmits<{
  (e: "update:open", value: boolean): void;
  (e: "reset"): void;
  (e: "focus-section"): void;
  (e: "blur-section"): void;
}>();

const paymentScheduleOptions = ["Every Day"];

const paymentScheduleListboxOptions: SelectOption[] = [
  ...paymentScheduleOptions.map((opt) => ({ value: opt, label: opt === "Every Day" ? "Setiap Hari" : opt })),
  { value: "Other", label: "Lainnya" },
];

const paymentMethodListboxOptions: SelectOption[] = [
  ...paymentMethodOptions.map((opt) => ({ value: opt, label: opt })),
  { value: "Other", label: "Lainnya" },
];

const paymentTermListboxOptions: SelectOption[] = paymentTermOptions.map((opt) => ({
  value: opt.code,
  label: opt.label,
}));

const paymentTermBasisListboxOptions: SelectOption[] = paymentTermBasisOptions.map((opt) => ({
  value: opt.code,
  label: opt.label,
}));

const isReadMode = computed(() => props.readonly || !props.draft);

const paymentRows = computed(() => {
  const pay = props.customer?.payment || {};
  return [
    {
      label: "Jadwal Pembayaran",
      value: dash(pay.payment_schedule === "Other" ? pay.payment_schedule_other : pay.payment_schedule),
    },
    {
      label: "Metode Pembayaran",
      value: dash(pay.payment_method === "Other" ? pay.payment_method_other : pay.payment_method),
    },
    { label: "Termin Pembayaran", value: dash(pay.payment_term) },
    ...(pay.payment_term === "CREDIT"
      ? [
          {
            label: "Hari & Dasar Termin",
            value:
              [pay.payment_term_days, humanize(pay.payment_term_basis)]
                .filter((part) => part !== null && part !== undefined && part !== "" && part !== "-")
                .join(" ") || null,
          },
        ]
      : []),
    { label: "Nama Bank", value: dash(pay.bank_name) },
    { label: "Nomor Rekening", value: dash(pay.account_number) },
    { label: "Alamat Bank", value: dash(pay.bank_address) },
    {
      label: "Fasilitas Kredit",
      value: pay.credit_facility ? `Ya${pay.creditor ? ` (${pay.creditor})` : ""}` : "Tidak",
    },
    { label: "Faktur Pajak", value: pay.invoice ? "Ya" : "Tidak" },
    { label: "Catatan", value: dash(pay.extra_notes) },
  ];
});

function fieldError(key: string): string | undefined {
  return props.errors[`payment.${key}`];
}

function onTermChange(value: string): void {
  if (!props.draft) return;

  props.draft.payment_term = value;
  if (value !== "CREDIT") {
    props.draft.payment_term_days = null;
    props.draft.payment_term_basis = "";
  }
}

function onTermDaysChange(value: unknown): void {
  if (!props.draft) return;

  const text = String(value ?? "").trim();
  const parsed = text === "" ? null : Number(text);
  props.draft.payment_term_days = parsed === null || Number.isNaN(parsed) ? null : parsed;
}

function dash(v: unknown): string {
  return v === null || v === undefined || v === "" ? "-" : String(v);
}

function humanize(value: unknown): string | null {
  if (value === null || value === undefined || value === "") return null;
  return String(value)
    .split("_")
    .map((word) => word.charAt(0).toUpperCase() + word.slice(1))
    .join(" ");
}
</script>
