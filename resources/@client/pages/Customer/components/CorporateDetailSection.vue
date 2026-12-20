<template>
  <div @focusin="emit('focus-section')" @focusout="emit('blur-section')">
    <CardSection
      title="Detail perusahaan"
      description="Identitas perusahaan customer."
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
            class="!shadow-none !p-0 !w-7 !h-7"
            title="Urungkan perubahan"
            @click="emit('reset')"
          >
            <Lucide icon="Undo2" class="w-4 h-4" />
          </Button>
        </div>
      </template>

      <div v-if="draft && !isReadMode" class="[container-type:inline-size]">
        <div class="flex flex-col gap-y-3">
          <CustomerFormField
            label="Nama Perusahaan"
            for-id="corporate-company-name"
            :errors="[fieldError('company_name')]"
          >
            <FormInput
              id="corporate-company-name"
              :value="draft.company_name"
              placeholder="cth. PT Contoh Sejahtera"
              :class="fieldError('company_name') ? 'input-error' : ''"
              @input="updateUppercaseFieldWithCaret('company_name', $event)"
            />
            <template v-if="!fieldError('company_name')">
              <div v-if="nameCheckStatus === 'available'" class="mt-1 !text-success-text text-caption">
                Nama tersedia
              </div>
              <div
                v-else-if="nameCheckStatus === 'taken'"
                class="flex items-center gap-2 mt-1 !text-warning-text text-caption"
              >
                <span>Sudah terdaftar, {{ nameMatches.length }} kecocokan ditemukan</span>
                <button type="button" class="text-link" @click="showDuplicatePopup = true">Lihat daftar</button>
              </div>
            </template>
          </CustomerFormField>

          <CustomerFormField
            label="Perusahaan Induk"
            optional
            for-id="corporate-parent-company"
            :errors="[fieldError('parent_company')]"
          >
            <FormInput
              id="corporate-parent-company"
              :value="draft.parent_company"
              placeholder="cth. PT Induk Group"
              :class="fieldError('parent_company') ? 'input-error' : ''"
              @input="updateUppercaseFieldWithCaret('parent_company', $event)"
            />
          </CustomerFormField>
        </div>

        <div class="gap-x-6 gap-y-3 grid grid-cols-1 mt-3 [@container(min-width:640px)]:grid-cols-2">
          <div class="flex flex-col gap-3 min-w-0">
            <CustomerFormField label="Situs Web" optional for-id="corporate-website" :errors="[fieldError('website')]">
              <FormInput
                id="corporate-website"
                v-model="draft.website"
                placeholder="https://www.contoh.com"
                :class="fieldError('website') ? 'input-error' : ''"
              />
            </CustomerFormField>

            <CustomerFormField label="Email" for-id="corporate-email" :errors="[fieldError('email')]">
              <FormInput
                id="corporate-email"
                v-model="draft.email"
                type="email"
                placeholder="nama@email.com"
                :class="fieldError('email') ? 'input-error' : ''"
              />
            </CustomerFormField>

            <CustomerFormField label="Telepon" for-id="corporate-phone" :errors="[fieldError('phone')]">
              <FormInput
                id="corporate-phone"
                v-model="draft.phone"
                placeholder="cth. (021) 5551234"
                :class="fieldError('phone') ? 'input-error' : ''"
              />
            </CustomerFormField>
          </div>

          <div class="flex flex-col gap-3 min-w-0">
            <CustomerFormField
              label="Kepemilikan"
              :errors="[fieldError('ownership_type'), fieldError('ownership_type_other')]"
            >
              <div class="flex items-start gap-2">
                <Listbox
                  :model-value="draft.ownership_type"
                  :options="ownershipListboxOptions"
                  placeholder="- Pilihan -"
                  clearable
                  :class="draft.ownership_type === 'Other' ? 'w-1/3 shrink-0' : 'w-full'"
                  @update:model-value="draft.ownership_type = String($event ?? '')"
                />
                <FormInput
                  v-if="draft.ownership_type === 'Other'"
                  v-model="draft.ownership_type_other"
                  class="min-w-0 flex-1"
                  placeholder="Sebutkan"
                />
              </div>
            </CustomerFormField>

            <CustomerFormField
              label="Jenis Usaha"
              :errors="[fieldError('business_type'), fieldError('business_type_other')]"
            >
              <div class="flex items-start gap-2">
                <Listbox
                  :model-value="draft.business_type"
                  :options="businessTypeListboxOptions"
                  placeholder="- Pilihan -"
                  clearable
                  :class="draft.business_type === 'Other' ? 'w-1/3 shrink-0' : 'w-full'"
                  @update:model-value="draft.business_type = String($event ?? '')"
                />
                <FormInput
                  v-if="draft.business_type === 'Other'"
                  v-model="draft.business_type_other"
                  class="min-w-0 flex-1"
                  placeholder="Sebutkan"
                />
              </div>
            </CustomerFormField>

            <CustomerFormField label="Incoterms" :errors="[fieldError('inco_terms'), fieldError('inco_terms_other')]">
              <div class="flex items-start gap-2">
                <Listbox
                  :model-value="draft.inco_terms"
                  :options="incoTermsListboxOptions"
                  placeholder="- Pilihan -"
                  clearable
                  :class="draft.inco_terms === 'Other' ? 'w-1/3 shrink-0' : 'w-full'"
                  @update:model-value="draft.inco_terms = String($event ?? '')"
                />
                <FormInput
                  v-if="draft.inco_terms === 'Other'"
                  v-model="draft.inco_terms_other"
                  class="min-w-0 flex-1"
                  placeholder="Sebutkan"
                />
              </div>
            </CustomerFormField>
          </div>
        </div>
      </div>

      <DetailList v-else :items="corporateRows" :columns="1" collapse-empty />
    </CardSection>
  </div>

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
import { computed, nextTick, ref, watch } from "vue";
import { debounce } from "lodash";
import axios from "axios";

import Alert from "@/components/Base/Alert";
import Button from "@/components/Base/Button";
import { FormInput } from "@/components/Base/Form";
import { Dialog } from "@/components/Base/Headless";
import Lucide from "@/components/Base/Lucide";
import Badge from "@/components/SystemDesign/Data/Badge.vue";
import DetailList from "@/components/SystemDesign/Data/DetailList.vue";
import Listbox, { type SelectOption } from "@/components/SystemDesign/Form/Listbox.vue";
import CardSection from "@/components/SystemDesign/Page/CardSection.vue";
import { incoTermsOptions, ownershipOptions, typeBusinessOptions } from "@/pages/CustomerOnboarding/optionSets";
import type { ApiResponse, CustomerCompanyNameCheck, CustomerCompanyNameMatch, CustomerCorporateDraft } from "@/types";

import CustomerFormField from "./CustomerFormField.vue";

const props = defineProps<{
  draft: CustomerCorporateDraft | null;
  customer: any;
  idCustomer: number;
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

const ownershipListboxOptions: SelectOption[] = [
  ...ownershipOptions.map((opt) => ({ value: opt, label: opt })),
  { value: "Other", label: "Lainnya" },
];

const businessTypeListboxOptions: SelectOption[] = [
  ...typeBusinessOptions.map((opt) => ({ value: opt, label: opt })),
  { value: "Other", label: "Lainnya" },
];

const incoTermsListboxOptions: SelectOption[] = [
  ...incoTermsOptions.map((opt) => ({ value: opt.code, label: `${opt.code} - ${opt.label}` })),
  { value: "Other", label: "Lainnya" },
];

const nameCheckStatus = ref<"idle" | "checking" | "available" | "taken">("idle");
const nameMatches = ref<CustomerCompanyNameMatch[]>([]);
const showDuplicatePopup = ref(false);

const isReadMode = computed(() => props.readonly || !props.draft);

const corporateRows = computed(() => {
  const cust = props.customer || {};
  return [
    { label: "Nama Perusahaan", value: dash(cust.company_name) },
    { label: "Perusahaan Induk", value: dash(cust.parent_company) },
    { label: "Telepon", value: dash(cust.phone) },
    { label: "Email", value: dash(cust.email) },
    { label: "Situs Web", value: dash(cust.website) },
    {
      label: "Jenis Usaha",
      value: dash(cust.business_type === "Other" ? cust.business_type_other : cust.business_type),
    },
    {
      label: "Kepemilikan",
      value: dash(cust.ownership_type === "Other" ? cust.ownership_type_other : cust.ownership_type),
    },
    { label: "Incoterms", value: dash(cust.inco_terms === "Other" ? cust.inco_terms_other : cust.inco_terms) },
  ];
});

watch(() => props.draft?.company_name, debounce(checkCompanyName, 400));

function fieldError(key: string): string | undefined {
  return props.errors[`corporate.${key}`];
}

async function checkCompanyName() {
  const companyName = (props.draft?.company_name ?? "").trim();
  const savedName = (props.customer?.company_name ?? "").trim();

  if (!companyName || companyName === savedName) {
    nameCheckStatus.value = "idle";
    nameMatches.value = [];
    return;
  }

  nameCheckStatus.value = "checking";
  try {
    const { data } = await axios.get<ApiResponse<CustomerCompanyNameCheck>>("/api/customers/check-company-name", {
      params: { company_name: companyName, exclude_id: props.idCustomer },
    });
    nameMatches.value = data.data.matches || [];
    nameCheckStatus.value = data.data.available ? "available" : "taken";
  } catch {
    nameCheckStatus.value = "idle";
    nameMatches.value = [];
  }
}

function updateUppercaseFieldWithCaret(field: "company_name" | "parent_company", event: Event) {
  if (!props.draft) return;

  const target = event.target as HTMLInputElement;
  const cursorPos = target.selectionStart;
  props.draft[field] = target.value.toUpperCase();
  nextTick(() => {
    target.setSelectionRange(cursorPos, cursorPos);
  });
}

function dash(v: unknown): string {
  return v === null || v === undefined || v === "" ? "-" : String(v);
}
</script>
