<script setup lang="ts">
import { ref } from "vue";
import NumberField from "@/components/SystemDesign/Form/NumberField.vue";
import PropsTable from "../../components/PropsTable.vue";
import ShowcaseSection from "../../components/ShowcaseSection.vue";

const quantity = ref<number | string | null>(1250.5);
const amount = ref<number | string | null>(15000000);
const weight = ref<number | string | null>(24);
const discount = ref<number | string | null>(null);
const withError = ref<number | string | null>(0);
const disabledValue = ref<number | string | null>(500000);
const readonlyValue = ref<number | string | null>(75);

const propRows = [
  {
    name: "modelValue",
    type: "number | string | null",
    description: "Nilai v-model; string API seperti 1000.00 dibaca 1000",
  },
  {
    name: "format",
    type: '"number" | "currency"',
    default: '"number"',
    description: "currency: bilangan bulat, prefix Rp",
  },
  {
    name: "nullable",
    type: "boolean",
    default: "false",
    description: "Kosong tetap kosong (emit null) dan 0 tampil 0; tanpa ini kosong dianggap 0",
  },
  { name: "label", type: "string", default: '""', description: "Label di atas field" },
  { name: "placeholder", type: "string", default: '"0"' },
  { name: "error", type: "string", default: '""', description: "Pesan galat; field diberi gaya input-error" },
  { name: "required", type: "boolean", default: "false", description: "Menambah RequiredAsterisk pada label" },
  { name: "disabled", type: "boolean", default: "false" },
  { name: "readonly", type: "boolean", default: "false" },
  { name: "prefix", type: "string", default: '""', description: "Teks tetap di kiri nilai" },
  { name: "suffix", type: "string", default: '""', description: "Teks tetap di kanan nilai" },
  { name: "min", type: "number", description: "Batas bawah, diterapkan saat blur bila clamp aktif" },
  { name: "max", type: "number", description: "Batas atas, diterapkan saat blur bila clamp aktif" },
  { name: "decimals", type: "number", default: "2", description: "Maksimum angka desimal (currency selalu 0)" },
  { name: "clamp", type: "boolean", default: "true", description: "Memotong nilai ke min dan max saat blur" },
];

const emitRows = [{ name: "update:modelValue", description: "Angka baru; null pada mode nullable saat dikosongkan" }];
</script>

<template>
  <ShowcaseSection
    id="form-number-field"
    title="NumberField"
    source="components/SystemDesign/Form/NumberField.vue"
    :usage="20"
  >
    <div class="grid gap-4 md:grid-cols-2">
      <NumberField v-model="quantity" label="Kuantitas" suffix="MT" :decimals="2" />
      <NumberField v-model="amount" format="currency" label="Nominal (currency)" required />
      <NumberField v-model="weight" label="Muatan (min 0, max 30)" :min="0" :max="30" suffix="ton" />
      <NumberField v-model="discount" label="Diskon (nullable)" nullable suffix="%" placeholder="Kosong" />
      <NumberField v-model="withError" label="Dengan galat" error="Nilai harus lebih dari 0." />
      <NumberField v-model="disabledValue" format="currency" label="Disabled" disabled />
      <NumberField v-model="readonlyValue" label="Readonly" readonly prefix="No." />
    </div>

    <template #props>
      <PropsTable :props="propRows" :emits="emitRows" />
    </template>
  </ShowcaseSection>
</template>
