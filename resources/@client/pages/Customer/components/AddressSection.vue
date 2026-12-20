<template>
  <div @focusin="emit('focus-section')" @focusout="emit('blur-section')">
    <CardSection
      title="Alamat"
      description="Alamat Kantor Pusat & alamat NPWP terdaftar."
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

      <div v-if="draft && !isReadMode" class="[container-type:inline-size]">
        <div class="grid grid-cols-1 gap-x-6 gap-y-5 [@container(min-width:720px)]:grid-cols-2">
          <div v-for="block in blocks" :key="block.key" class="min-w-0 [container-type:inline-size]">
            <div class="flex flex-col gap-3">
              <div class="flex min-h-6 flex-wrap items-center gap-x-2.5 gap-y-1">
                <span class="text-overline whitespace-nowrap !text-ink-tertiary">{{ block.title }}</span>
                <span class="h-px min-w-4 flex-1 bg-line"></span>
                <FormCheck v-if="block.key === 'npwp'">
                  <FormCheck.Input
                    id="npwp-same-as-head-office"
                    type="checkbox"
                    :model-value="sameAsHeadOffice"
                    :disabled="sameAsDisabled"
                    @update:model-value="onSameAsHeadOfficeChange($event as unknown as boolean)"
                  />
                  <FormCheck.Label htmlFor="npwp-same-as-head-office">Sama dengan alamat Kantor Pusat</FormCheck.Label>
                </FormCheck>
              </div>

              <p v-if="block.key === 'npwp' && sameAsDisabled" class="text-caption !text-warning-text">
                Alamat Kantor Pusat belum diisi. Isi alamat Kantor Pusat terlebih dahulu untuk menggunakan opsi ini.
              </p>

              <div
                v-if="block.key === 'head_office' || !sameAsHeadOffice"
                class="grid grid-cols-1 gap-x-4 gap-y-3 [@container(min-width:560px)]:grid-cols-2"
              >
                <CustomerFormField
                  label="Alamat"
                  full
                  :for-id="`address-${block.key}-address-line`"
                  :errors="[fieldError(block.key, 'address_line')]"
                >
                  <FormTextarea
                    v-if="open"
                    :id="`address-${block.key}-address-line`"
                    :model-value="draft[block.key].address_line"
                    rows="2"
                    auto-resize
                    :class="fieldError(block.key, 'address_line') ? 'input-error' : ''"
                    placeholder="Nama jalan, nomor, gedung, lantai, dst."
                    @update:model-value="onTextFieldInput(block.key, 'address_line', $event as string)"
                  />
                </CustomerFormField>

                <CustomerFormField label="Provinsi" :errors="[fieldError(block.key, 'province_id')]">
                  <Combobox
                    :model-value="draft[block.key].province_id"
                    :options="regions[block.key].provinceOptions.value"
                    placeholder="Cari Provinsi"
                    :loading="regions[block.key].loadingProvinces.value"
                    :invalid="Boolean(fieldError(block.key, 'province_id'))"
                    @update:model-value="onProvinceChange(block.key, String($event ?? ''))"
                  />
                </CustomerFormField>

                <CustomerFormField label="Kota/Kabupaten" :errors="[fieldError(block.key, 'regency_id')]">
                  <Combobox
                    :model-value="draft[block.key].regency_id"
                    :options="regions[block.key].regencyOptions.value"
                    :placeholder="draft[block.key].province_id ? 'Cari Kabupaten/Kota' : '-- Pilih Provinsi dulu --'"
                    :disabled="!draft[block.key].province_id"
                    :loading="regions[block.key].loadingRegencies.value"
                    :invalid="Boolean(fieldError(block.key, 'regency_id'))"
                    @update:model-value="onRegencyChange(block.key, String($event ?? ''))"
                  />
                </CustomerFormField>

                <CustomerFormField label="Kecamatan" :errors="[fieldError(block.key, 'district_id')]">
                  <Combobox
                    :model-value="draft[block.key].district_id"
                    :options="regions[block.key].districtOptions.value"
                    :placeholder="draft[block.key].regency_id ? 'Cari Kecamatan' : '-- Pilih Kabupaten/Kota dulu --'"
                    :disabled="!draft[block.key].regency_id"
                    :loading="regions[block.key].loadingDistricts.value"
                    :invalid="Boolean(fieldError(block.key, 'district_id'))"
                    @update:model-value="onDistrictChange(block.key, String($event ?? ''))"
                  />
                </CustomerFormField>

                <CustomerFormField label="Kelurahan" :errors="[fieldError(block.key, 'village_id')]">
                  <Combobox
                    :model-value="draft[block.key].village_id"
                    :options="regions[block.key].villageOptions.value"
                    :placeholder="draft[block.key].district_id ? 'Cari Kelurahan/Desa' : '-- Pilih Kecamatan dulu --'"
                    :disabled="!draft[block.key].district_id"
                    :loading="regions[block.key].loadingVillages.value"
                    :invalid="Boolean(fieldError(block.key, 'village_id'))"
                    @update:model-value="onVillageChange(block.key, String($event ?? ''))"
                  />
                </CustomerFormField>

                <CustomerFormField
                  label="Kode Pos"
                  :for-id="`address-${block.key}-postal-code`"
                  :errors="[fieldError(block.key, 'postal_code')]"
                >
                  <FormInput
                    :id="`address-${block.key}-postal-code`"
                    :model-value="draft[block.key].postal_code"
                    placeholder="cth. 40111"
                    :class="fieldError(block.key, 'postal_code') ? 'input-error' : ''"
                    @update:model-value="onTextFieldInput(block.key, 'postal_code', $event as string)"
                  />
                </CustomerFormField>
              </div>

              <div v-else class="rounded-lg border border-dashed border-line-strong bg-subtle px-3 py-2.5">
                <p class="text-body-strong">Mengikuti alamat Kantor Pusat</p>
                <p v-if="headOfficeSummary" class="mt-0.5 line-clamp-2 text-caption">{{ headOfficeSummary }}</p>
              </div>
            </div>
          </div>
        </div>
      </div>

      <DetailList v-else :items="addressRows" :columns="1" collapse-empty />
    </CardSection>
  </div>
</template>

<script setup lang="ts">
import { computed, ref, watch } from "vue";

import Button from "@/components/Base/Button";
import { FormCheck, FormInput, FormTextarea } from "@/components/Base/Form";
import Lucide from "@/components/Base/Lucide";
import Badge from "@/components/SystemDesign/Data/Badge.vue";
import DetailList from "@/components/SystemDesign/Data/DetailList.vue";
import Combobox from "@/components/SystemDesign/Form/Combobox.vue";
import CardSection from "@/components/SystemDesign/Page/CardSection.vue";
import { useRegionCascade, type RegionOption } from "@/composables/useRegionCascade";
import { buildDraftFromCustomer, formatDocumentAddress } from "@/utils/customer-document";
import type { CustomerAddressDraft } from "@/types";

import CustomerFormField from "./CustomerFormField.vue";

type AddressBlock = "head_office" | "npwp";

const props = defineProps<{
  draft: { head_office: CustomerAddressDraft; npwp: CustomerAddressDraft } | null;
  customer: any;
  readonly: boolean;
  open: boolean;
  dirty: boolean;
  errors: Record<string, string>;
  errorCount: number;
  revision: number;
}>();

const emit = defineEmits<{
  (e: "update:open", value: boolean): void;
  (e: "reset"): void;
  (e: "focus-section"): void;
  (e: "blur-section"): void;
}>();

const regions = { head_office: useRegionCascade(), npwp: useRegionCascade() };

const blocks: { key: AddressBlock; title: string }[] = [
  { key: "head_office", title: "Kantor Pusat" },
  { key: "npwp", title: "NPWP" },
];

const sameAddressFields = [
  "address_line",
  "province_id",
  "regency_id",
  "district_id",
  "village_id",
  "postal_code",
  "province_name",
  "regency_name",
  "district_name",
  "village_name",
] as const satisfies readonly (keyof CustomerAddressDraft)[];

const sameAsHeadOffice = ref(deriveSameAsHeadOffice());
const hydratingCount = ref(0);
const hydratedOnce = ref(false);
const provincesLoaded = ref(false);
const loadedKeys = {
  head_office: { province_id: "", regency_id: "", district_id: "" },
  npwp: { province_id: "", regency_id: "", district_id: "" },
};
const hydrateRuns: Record<AddressBlock, number> = { head_office: 0, npwp: 0 };
let provincesPromise: Promise<void> | null = null;

const isReadMode = computed(() => props.readonly || !props.draft);

const isHydrating = computed(() => hydratingCount.value > 0);

const hasHeadOfficeAddress = computed(() => {
  const headOffice = props.draft?.head_office;
  if (!headOffice) return false;
  return !!(headOffice.address_line.trim() || headOffice.province_id);
});

const sameAsDisabled = computed(() => !hasHeadOfficeAddress.value && !sameAsHeadOffice.value);

const headOfficeSummary = computed(() => formatDocumentAddress(props.draft?.head_office ?? null));

const savedAddress = computed(() => buildDraftFromCustomer(props.customer).address);

const addressRows = computed(() => [
  { label: "Kantor Pusat", value: formatDocumentAddress(savedAddress.value.head_office) || null },
  { label: "NPWP", value: formatDocumentAddress(savedAddress.value.npwp) || null },
]);

watch(
  [() => props.open, isReadMode],
  ([isOpen, readMode]) => {
    if (isOpen && !readMode && !hydratedOnce.value) {
      hydratedOnce.value = true;
      hydrateAll();
    }
  },
  { immediate: true },
);

watch(
  () => props.revision,
  () => {
    sameAsHeadOffice.value = deriveSameAsHeadOffice();
    if (hydratedOnce.value) rehydrateStaleBlocks();
  },
);

watch(
  () => !!props.draft,
  () => {
    sameAsHeadOffice.value = deriveSameAsHeadOffice();
  },
);

function ensureProvincesLoaded(): Promise<void> {
  if (provincesLoaded.value) return Promise.resolve();

  if (!provincesPromise) {
    provincesPromise = (async () => {
      try {
        await regions.head_office.fetchProvinces();
        regions.npwp.provinces.value = [...regions.head_office.provinces.value];
        provincesLoaded.value = regions.head_office.provinces.value.length > 0;
      } finally {
        provincesPromise = null;
      }
    })();
  }

  return provincesPromise;
}

function rehydrateStaleBlocks(): void {
  const staleBlocks = blocks
    .map((block) => block.key)
    .filter((key) => !(key === "npwp" && sameAsHeadOffice.value) && isBlockStale(key));
  if (staleBlocks.length === 0) return;

  hydratingCount.value++;
  ensureProvincesLoaded()
    .then(() => Promise.all(staleBlocks.map(hydrateBlock)))
    .finally(() => {
      hydratingCount.value--;
    });
}

async function hydrateAll(): Promise<void> {
  hydratingCount.value++;
  try {
    await ensureProvincesLoaded();
    await Promise.all([hydrateBlock("head_office"), hydrateBlock("npwp")]);
  } finally {
    hydratingCount.value--;
  }
}

async function hydrateBlock(block: AddressBlock): Promise<void> {
  const current = props.draft?.[block];
  if (!current) return;

  const { province_id, regency_id, district_id } = current;
  const region = regions[block];
  const run = ++hydrateRuns[block];

  hydratingCount.value++;
  try {
    await region.fetchRegencies(province_id);
    if (run !== hydrateRuns[block]) return;
    await region.fetchDistricts(regency_id);
    if (run !== hydrateRuns[block]) return;
    await region.fetchVillages(district_id);
    if (run !== hydrateRuns[block]) return;
    loadedKeys[block] = { province_id, regency_id, district_id };
  } finally {
    hydratingCount.value--;
  }
}

async function onProvinceChange(block: AddressBlock, id: string): Promise<void> {
  const current = props.draft?.[block];
  if (!current || isHydrating.value || id === current.province_id) return;

  const region = regions[block];
  current.province_id = id;
  current.province_name = nameOf(region.provinces.value, id);
  current.regency_id = "";
  current.regency_name = "";
  current.district_id = "";
  current.district_name = "";
  current.village_id = "";
  current.village_name = "";
  region.districts.value = [];
  region.villages.value = [];
  hydrateRuns[block]++;
  loadedKeys[block] = { province_id: id, regency_id: "", district_id: "" };
  mirrorHeadOffice(block);
  await region.fetchRegencies(id);
}

async function onRegencyChange(block: AddressBlock, id: string): Promise<void> {
  const current = props.draft?.[block];
  if (!current || isHydrating.value || id === current.regency_id) return;

  const region = regions[block];
  current.regency_id = id;
  current.regency_name = nameOf(region.regencies.value, id);
  current.district_id = "";
  current.district_name = "";
  current.village_id = "";
  current.village_name = "";
  region.villages.value = [];
  loadedKeys[block] = { province_id: current.province_id, regency_id: id, district_id: "" };
  mirrorHeadOffice(block);
  await region.fetchDistricts(id);
}

async function onDistrictChange(block: AddressBlock, id: string): Promise<void> {
  const current = props.draft?.[block];
  if (!current || isHydrating.value || id === current.district_id) return;

  const region = regions[block];
  current.district_id = id;
  current.district_name = nameOf(region.districts.value, id);
  current.village_id = "";
  current.village_name = "";
  loadedKeys[block] = { province_id: current.province_id, regency_id: current.regency_id, district_id: id };
  mirrorHeadOffice(block);
  await region.fetchVillages(id);
}

function onVillageChange(block: AddressBlock, id: string): void {
  const current = props.draft?.[block];
  if (!current || isHydrating.value || id === current.village_id) return;

  current.village_id = id;
  const matched = regions[block].villages.value.find((village) => village.id === id);
  current.village_name = matched?.name ?? "";
  if (matched?.postal_code) current.postal_code = matched.postal_code;
  mirrorHeadOffice(block);
}

function onTextFieldInput(block: AddressBlock, field: "address_line" | "postal_code", value: string): void {
  const current = props.draft?.[block];
  if (!current) return;

  current[field] = value;
  mirrorHeadOffice(block);
}

function mirrorHeadOffice(block: AddressBlock): void {
  if (block === "head_office" && sameAsHeadOffice.value) copyHeadOfficeToNpwp();
}

function copyHeadOfficeToNpwp(): void {
  if (!props.draft) return;

  Object.assign(props.draft.npwp, { ...props.draft.head_office });
}

function clearNpwp(): void {
  if (!props.draft) return;

  Object.assign(props.draft.npwp, {
    address_line: "",
    province_id: "",
    regency_id: "",
    district_id: "",
    village_id: "",
    postal_code: "",
    province_name: "",
    regency_name: "",
    district_name: "",
    village_name: "",
  });
  regions.npwp.regencies.value = [];
  regions.npwp.districts.value = [];
  regions.npwp.villages.value = [];
  hydrateRuns.npwp++;
  loadedKeys.npwp = { province_id: "", regency_id: "", district_id: "" };
}

function onSameAsHeadOfficeChange(checked: boolean): void {
  sameAsHeadOffice.value = checked;
  if (checked) copyHeadOfficeToNpwp();
  else clearNpwp();
}

function fieldError(block: AddressBlock, field: string): string | undefined {
  return props.errors[`${block}.${field}`];
}

function nameOf(options: RegionOption[], id: string): string {
  return options.find((option) => option.id === id)?.name ?? "";
}

function npwpMatchesHeadOffice(): boolean {
  if (!props.draft) return false;

  const { head_office, npwp } = props.draft;
  return sameAddressFields.every((field) => head_office[field] === npwp[field]);
}

function deriveSameAsHeadOffice(): boolean {
  const headOffice = props.draft?.head_office;
  if (!headOffice) return false;

  return !!(headOffice.address_line.trim() || headOffice.province_id) && npwpMatchesHeadOffice();
}

function isBlockStale(block: AddressBlock): boolean {
  const current = props.draft?.[block];
  if (!current) return false;

  const loaded = loadedKeys[block];
  return (
    current.province_id !== loaded.province_id ||
    current.regency_id !== loaded.regency_id ||
    current.district_id !== loaded.district_id
  );
}
</script>
