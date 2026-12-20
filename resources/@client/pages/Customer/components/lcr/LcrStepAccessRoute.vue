<template>
  <div class="space-y-5">
    <div class="grid grid-cols-1 items-start gap-2 sm:grid-cols-12 sm:gap-4">
      <label class="text-form-label sm:col-span-3 sm:pt-2">
        <FormLabel>Kapasitas Truk (Ton)</FormLabel>
      </label>
      <div class="grid grid-cols-1 gap-4 sm:col-span-9 sm:grid-cols-2">
        <NumberField v-model="form.max_truck_capacity_min" prefix="Min" :decimals="2" placeholder="8" />
        <NumberField v-model="form.max_truck_capacity_max" prefix="Max" :decimals="2" placeholder="12" />
      </div>
    </div>

    <div class="grid grid-cols-1 items-start gap-2 sm:grid-cols-12 sm:gap-4">
      <label class="text-form-label sm:col-span-3 sm:pt-2">
        <FormLabel>Catatan Akses</FormLabel>
      </label>
      <div class="sm:col-span-9">
        <FormTextarea
          v-model="form.access_notes"
          rows="2"
          placeholder="cth. Jalan sempit, hanya bisa dilalui truk kecil"
        />
      </div>
    </div>

    <div class="grid grid-cols-1 items-start gap-2 sm:grid-cols-12 sm:gap-4">
      <label class="text-form-label sm:col-span-3 sm:pt-2">
        <FormLabel>Jarak dari Depot</FormLabel>
      </label>
      <div class="sm:col-span-9">
        <FormInput v-model="form.distance_from_depot" placeholder="cth. 39,1 KM" />
      </div>
    </div>

    <div class="grid grid-cols-1 items-start gap-2 sm:grid-cols-12 sm:gap-4">
      <label class="text-form-label sm:col-span-3 sm:pt-2">
        <FormLabel>Minimal Volume Kirim</FormLabel>
      </label>
      <div class="sm:col-span-9">
        <FormInput v-model="form.min_vol_kirim" placeholder="cth. 5 m³" />
      </div>
    </div>

    <div class="grid grid-cols-1 items-start gap-2 sm:grid-cols-12 sm:gap-4">
      <label class="text-form-label sm:col-span-3 sm:pt-2">
        <FormLabel>Rute Lokasi</FormLabel>
      </label>
      <div class="sm:col-span-9">
        <FormTextarea
          v-model="form.rute_lokasi"
          rows="3"
          placeholder="cth. Dari depot lurus ke arah Cikarang, belok kanan di pertigaan pasar"
        />
      </div>
    </div>

    <div class="grid grid-cols-1 items-start gap-2 sm:grid-cols-12 sm:gap-4">
      <label class="text-form-label sm:col-span-3 sm:pt-2">
        <FormLabel>Catatan Lokasi</FormLabel>
      </label>
      <div class="sm:col-span-9">
        <FormTextarea v-model="form.note_lokasi" rows="3" placeholder="Catatan tambahan mengenai lokasi" />
      </div>
    </div>

    <div class="grid grid-cols-1 items-start gap-2 sm:grid-cols-12 sm:gap-4">
      <label class="text-form-label sm:col-span-3 sm:pt-2">
        <FormLabel>Biaya Rute</FormLabel>
      </label>
      <div class="overflow-x-auto sm:col-span-9">
        <Table>
          <Table.Thead>
            <Table.Tr>
              <Table.Th>Jenis Biaya</Table.Th>
              <Table.Th>Nominal</Table.Th>
              <Table.Th>Catatan</Table.Th>
              <Table.Th v-if="!readonly" class="text-center">Aksi</Table.Th>
            </Table.Tr>
          </Table.Thead>
          <Table.Tbody>
            <Table.Tr v-for="(row, i) in form.route_costs" :key="i">
              <Table.Td>
                <FormInput v-model="row.cost_type" placeholder="cth. Tol, Parkir" />
              </Table.Td>
              <Table.Td>
                <NumberField v-model="row.amount" :decimals="0" placeholder="cth. 150.000" />
              </Table.Td>
              <Table.Td>
                <FormInput v-model="row.notes" placeholder="cth. Tol Jakarta-Cikampek PP" />
              </Table.Td>
              <Table.Td v-if="!readonly" class="text-center">
                <div class="inline-flex items-center gap-2">
                  <Button
                    size="sm"
                    variant="outline-secondary"
                    class="max-md:h-11 max-md:w-11"
                    @click="emit('add-route-cost')"
                  >
                    <Lucide icon="Plus" class="h-4 w-4" />
                  </Button>
                  <Button
                    size="sm"
                    variant="soft-danger"
                    class="max-md:h-11 max-md:w-11"
                    :disabled="form.route_costs.length === 1"
                    @click="emit('remove-route-cost', i)"
                  >
                    <Lucide icon="X" class="h-4 w-4" />
                  </Button>
                </div>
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
import { FormInput, FormLabel, FormTextarea } from "@/components/Base/Form";
import NumberField from "@/components/SystemDesign/Form/NumberField.vue";

import type { LcrFormState } from "../../composables/useLcrWizard";

defineProps<{ form: LcrFormState; readonly: boolean }>();

const emit = defineEmits<{ (e: "add-route-cost"): void; (e: "remove-route-cost", index: number): void }>();
</script>
