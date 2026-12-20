<template>
  <div class="space-y-5">
    <div class="grid grid-cols-1 items-start gap-2 sm:grid-cols-12 sm:gap-4">
      <label class="text-form-label sm:col-span-3 sm:pt-2">
        <FormLabel>Jenis Usaha Site</FormLabel>
      </label>
      <div class="sm:col-span-9">
        <div class="rounded-lg border border-line p-4">
          <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
            <FormCheck v-for="(opt, idx) in typeBusinessOptions" :key="opt">
              <FormCheck.Input
                :id="'site-business-type-' + idx"
                v-model="form.site_business_type"
                type="radio"
                :value="opt"
              />
              <FormCheck.Label :htmlFor="'site-business-type-' + idx">{{ opt }}</FormCheck.Label>
            </FormCheck>
            <FormCheck>
              <FormCheck.Input
                id="site-business-type-other"
                v-model="form.site_business_type"
                type="radio"
                value="other"
              />
              <FormCheck.Label htmlFor="site-business-type-other">Lainnya</FormCheck.Label>
            </FormCheck>
          </div>
          <FormInput
            v-if="form.site_business_type === 'other'"
            v-model="form.site_business_type_other"
            placeholder="cth. Perkebunan Kelapa Sawit"
            class="mt-3"
          />
        </div>
      </div>
    </div>

    <div class="grid grid-cols-1 items-start gap-2 sm:grid-cols-12 sm:gap-4">
      <label class="text-form-label sm:col-span-3 sm:pt-2">
        <FormLabel>Lingkungan Site</FormLabel>
      </label>
      <div class="sm:col-span-9">
        <div class="rounded-lg border border-line p-4">
          <div class="grid grid-cols-1 gap-3 sm:grid-cols-3">
            <FormCheck v-for="opt in LCR_SITE_ENVIRONMENT_OPTIONS" :key="opt.value">
              <FormCheck.Input
                :id="'site-environment-' + opt.value"
                v-model="form.site_environment"
                type="radio"
                :value="opt.value"
              />
              <FormCheck.Label :htmlFor="'site-environment-' + opt.value">{{ opt.label }}</FormCheck.Label>
            </FormCheck>
            <FormCheck>
              <FormCheck.Input id="site-environment-other" v-model="form.site_environment" type="radio" value="other" />
              <FormCheck.Label htmlFor="site-environment-other">Lainnya</FormCheck.Label>
            </FormCheck>
          </div>
          <FormInput
            v-if="form.site_environment === 'other'"
            v-model="form.site_environment_other"
            placeholder="cth. Kawasan Pergudangan"
            class="mt-3"
          />
        </div>
      </div>
    </div>

    <div class="grid grid-cols-1 items-start gap-2 sm:grid-cols-12 sm:gap-4">
      <label class="text-form-label sm:col-span-3 sm:pt-2">
        <FormLabel>Catatan Lingkungan</FormLabel>
      </label>
      <div class="sm:col-span-9">
        <FormTextarea
          v-model="form.site_environment_notes"
          rows="2"
          placeholder="cth. Berada di kawasan industri, akses jalan besar"
        />
      </div>
    </div>

    <div class="grid grid-cols-1 items-start gap-2 sm:grid-cols-12 sm:gap-4">
      <label class="text-form-label sm:col-span-3 sm:pt-2">
        <FormLabel>Catatan Survey</FormLabel>
      </label>
      <div class="sm:col-span-9">
        <FormTextarea
          v-model="form.survey_notes"
          rows="2"
          placeholder="cth. Kondisi site secara umum baik, akses mudah dijangkau"
        />
      </div>
    </div>

    <div class="grid grid-cols-1 items-start gap-2 sm:grid-cols-12 sm:gap-4">
      <label class="text-form-label sm:col-span-3 sm:pt-2">
        <FormLabel>Kompetitor</FormLabel>
      </label>
      <div class="sm:col-span-9">
        <FormTextarea
          v-model="form.competitors"
          rows="2"
          placeholder="Nama kompetitor, pisahkan dengan koma kalau lebih dari satu"
        />
      </div>
    </div>

    <div class="grid grid-cols-1 items-start gap-2 sm:grid-cols-12 sm:gap-4">
      <label class="text-form-label sm:col-span-3 sm:pt-2">
        <FormLabel>Jam Operasional</FormLabel>
      </label>
      <div class="sm:col-span-9">
        <FormTextarea
          v-model="form.operating_hours"
          rows="2"
          placeholder="cth. Senin-Jumat 08:00-16:00, Sabtu 08:00-12:00"
        />
      </div>
    </div>

    <div class="grid grid-cols-1 items-start gap-2 sm:grid-cols-12 sm:gap-4">
      <div class="flex flex-col items-start gap-2 text-form-label sm:col-span-3 sm:pt-2">
        <FormLabel>Produk &amp; Volume/Bulan</FormLabel>
        <Button
          v-if="!readonly"
          size="sm"
          variant="outline-secondary"
          class="max-md:min-h-11"
          @click="emit('add-product-volume')"
        >
          <Lucide icon="Plus" class="mr-1 h-4 w-4" />
          Tambah
        </Button>
      </div>
      <div class="overflow-x-auto sm:col-span-9">
        <Table>
          <Table.Thead>
            <Table.Tr>
              <Table.Th>Produk</Table.Th>
              <Table.Th>Volume/Bulan</Table.Th>
              <Table.Th v-if="!readonly" class="text-center">Aksi</Table.Th>
            </Table.Tr>
          </Table.Thead>
          <Table.Tbody>
            <Table.Tr v-for="(row, i) in form.product_volume" :key="i">
              <Table.Td>
                <FormInput v-model="row.produk" placeholder="cth. Batu Split 2-3 cm" />
              </Table.Td>
              <Table.Td>
                <FormInput v-model="row.volume_bulan" placeholder="cth. 5000 Ton" />
              </Table.Td>
              <Table.Td v-if="!readonly" class="text-center">
                <Button
                  size="sm"
                  variant="soft-danger"
                  class="max-md:h-11 max-md:w-11"
                  :disabled="form.product_volume.length === 1"
                  @click="emit('remove-product-volume', i)"
                >
                  <Lucide icon="X" class="h-4 w-4" />
                </Button>
              </Table.Td>
            </Table.Tr>
          </Table.Tbody>
        </Table>
      </div>
    </div>
  </div>
</template>

<script setup lang="ts">
import Button from "@/components/Base/Button";
import Lucide from "@/components/Base/Lucide";
import Table from "@/components/Base/Table";
import { FormCheck, FormInput, FormLabel, FormTextarea } from "@/components/Base/Form";
import { typeBusinessOptions } from "@/pages/CustomerOnboarding/optionSets";

import { LCR_SITE_ENVIRONMENT_OPTIONS, type LcrFormState } from "../../composables/useLcrWizard";

defineProps<{ form: LcrFormState; readonly: boolean }>();

const emit = defineEmits<{ (e: "add-product-volume"): void; (e: "remove-product-volume", index: number): void }>();
</script>
