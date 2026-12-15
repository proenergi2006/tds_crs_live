<script setup lang="ts">
import { ref } from "vue";
import { FormCheck, FormInput, FormLabel, FormSelect, FormSwitch, FormTextarea } from "@/components/Base/Form";
import PropsTable from "../../components/PropsTable.vue";
import ShowcaseSection from "../../components/ShowcaseSection.vue";

const textValue = ref("PT Contoh Abadi");
const smallValue = ref("");
const largeValue = ref("");
const amountValue = ref("1500000");
const weightValue = ref("25");
const textareaValue = ref("Catatan pengiriman.");
const autoResizeValue = ref("Kotak ini menyesuaikan tinggi dengan isinya.");
const selectValue = ref("2");
const checkboxValue = ref(true);
const radioValue = ref("a");
const switchValue = ref(true);

const inputProps = [
  {
    name: "modelValue",
    type: "string | number",
    description: "Nilai v-model; dipakai bila ada, jika tidak memakai value",
  },
  { name: "value", type: "string | number", description: "Nilai awal tanpa v-model" },
  { name: "formInputSize", type: '"sm" | "lg"', description: "Ukuran input" },
  { name: "rounded", type: "boolean", description: "Bentuk pil" },
  { name: "prefix", type: "string", default: '""', description: "Teks tetap di kiri nilai" },
  { name: "suffix", type: "string", default: '""', description: "Teks tetap di kanan nilai" },
];

const textareaProps = [
  { name: "modelValue", type: "string | number", description: "Nilai v-model" },
  { name: "formTextareaSize", type: '"sm" | "lg"', description: "Ukuran teks" },
  { name: "rounded", type: "boolean", description: "Bentuk pil" },
  { name: "autoResize", type: "boolean", description: "Tinggi mengikuti isi" },
];

const selectProps = [
  { name: "modelValue", type: "string | number", description: "Nilai v-model" },
  { name: "formSelectSize", type: '"sm" | "lg"', description: "Ukuran select" },
];

const checkProps = [
  { name: "type", type: '"radio" | "checkbox"', description: "Prop FormCheck.Input; FormSwitch.Input hanya checkbox" },
  { name: "modelValue", type: "string", description: "Nilai v-model pada FormCheck.Input dan FormSwitch.Input" },
];

const emitRows = [{ name: "update:modelValue", description: "Nilai baru dari input, textarea, select, atau cek" }];
</script>

<template>
  <ShowcaseSection id="base-form" title="Form" source="components/Base/Form" :usage="110">
    <div class="grid gap-x-6 gap-y-5 md:grid-cols-2">
      <div>
        <FormLabel for="ds-form-text" class="text-form-label">FormInput</FormLabel>
        <FormInput id="ds-form-text" v-model="textValue" type="text" placeholder="Nama perusahaan" />
      </div>

      <div>
        <FormLabel for="ds-form-disabled" class="text-form-label">FormInput nonaktif</FormLabel>
        <FormInput id="ds-form-disabled" type="text" model-value="Tidak bisa diubah" disabled />
      </div>

      <div>
        <FormLabel for="ds-form-small" class="text-form-label">FormInput sm</FormLabel>
        <FormInput id="ds-form-small" v-model="smallValue" type="text" form-input-size="sm" placeholder="Ukuran sm" />
      </div>

      <div>
        <FormLabel for="ds-form-large" class="text-form-label">FormInput lg</FormLabel>
        <FormInput id="ds-form-large" v-model="largeValue" type="text" form-input-size="lg" placeholder="Ukuran lg" />
      </div>

      <div>
        <FormLabel for="ds-form-prefix" class="text-form-label">FormInput prefix</FormLabel>
        <FormInput id="ds-form-prefix" v-model="amountValue" type="text" prefix="Rp" />
      </div>

      <div>
        <FormLabel for="ds-form-suffix" class="text-form-label">FormInput suffix</FormLabel>
        <FormInput id="ds-form-suffix" v-model="weightValue" type="text" suffix="Ton" />
      </div>

      <div>
        <FormLabel for="ds-form-error" class="text-form-label">Status galat</FormLabel>
        <FormInput id="ds-form-error" type="text" model-value="" class="input-error" placeholder="Wajib diisi" />
        <small class="input-error-text block">Isian ini wajib diisi.</small>
      </div>

      <div>
        <FormLabel for="ds-form-select" class="text-form-label">FormSelect</FormLabel>
        <FormSelect id="ds-form-select" v-model="selectValue">
          <option value="1">Cabang Jakarta</option>
          <option value="2">Cabang Surabaya</option>
          <option value="3">Cabang Makassar</option>
        </FormSelect>
      </div>

      <div>
        <FormLabel for="ds-form-textarea" class="text-form-label">FormTextarea</FormLabel>
        <FormTextarea id="ds-form-textarea" v-model="textareaValue" rows="3" />
      </div>

      <div>
        <FormLabel for="ds-form-autoresize" class="text-form-label">FormTextarea autoResize</FormLabel>
        <FormTextarea id="ds-form-autoresize" v-model="autoResizeValue" rows="1" auto-resize />
      </div>

      <div>
        <p class="mb-2 text-form-label">FormCheck (checkbox)</p>
        <FormCheck>
          <FormCheck.Input id="ds-form-check" v-model="checkboxValue" type="checkbox" />
          <FormCheck.Label for="ds-form-check" class="text-body">Setujui syarat dan ketentuan</FormCheck.Label>
        </FormCheck>
      </div>

      <div>
        <p class="mb-2 text-form-label">FormCheck (radio)</p>
        <div class="flex flex-wrap gap-4">
          <FormCheck>
            <FormCheck.Input id="ds-form-radio-a" v-model="radioValue" type="radio" value="a" />
            <FormCheck.Label for="ds-form-radio-a" class="text-body">Pilihan A</FormCheck.Label>
          </FormCheck>
          <FormCheck>
            <FormCheck.Input id="ds-form-radio-b" v-model="radioValue" type="radio" value="b" />
            <FormCheck.Label for="ds-form-radio-b" class="text-body">Pilihan B</FormCheck.Label>
          </FormCheck>
        </div>
      </div>

      <div>
        <p class="mb-2 text-form-label">FormSwitch</p>
        <FormSwitch>
          <FormSwitch.Input id="ds-form-switch" v-model="switchValue" type="checkbox" />
          <FormSwitch.Label for="ds-form-switch" class="text-body">{{
            switchValue ? "Aktif" : "Nonaktif"
          }}</FormSwitch.Label>
        </FormSwitch>
      </div>
    </div>

    <template #props>
      <div class="space-y-5">
        <div>
          <h3 class="mb-2 text-form-label">FormInput</h3>
          <PropsTable :props="inputProps" :emits="emitRows" />
        </div>
        <div>
          <h3 class="mb-2 text-form-label">FormTextarea</h3>
          <PropsTable :props="textareaProps" :emits="emitRows" />
        </div>
        <div>
          <h3 class="mb-2 text-form-label">FormSelect</h3>
          <PropsTable
            :props="selectProps"
            :emits="emitRows"
            :slots="[{ name: 'default', description: 'Elemen option' }]"
          />
        </div>
        <div>
          <h3 class="mb-2 text-form-label">FormCheck dan FormSwitch</h3>
          <PropsTable :props="checkProps" :emits="emitRows" />
        </div>
      </div>
    </template>
  </ShowcaseSection>
</template>
