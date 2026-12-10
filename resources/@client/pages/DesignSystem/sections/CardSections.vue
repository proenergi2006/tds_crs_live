<script setup lang="ts">
import { ref } from "vue";

import Button from "@/components/Base/Button";
import Lucide from "@/components/Base/Lucide";
import Table from "@/components/Base/Table";
import Badge from "@/components/SystemDesign/Data/Badge.vue";
import CardSection from "@/components/SystemDesign/Page/CardSection.vue";
import ShowcaseSection from "../components/ShowcaseSection.vue";

const controlledOpen = ref(false);

const sampleItems = [
  { id: 1, product: "HSD B40", volume: "16.000 L" },
  { id: 2, product: "MFO 180", volume: "8.000 L" },
];
</script>

<template>
  <ShowcaseSection id="card-section" title="Card Section"
    description="CardSection (SystemDesign/Page) — kartu berjudul untuk mengelompokkan isi halaman Detail dan Form.">
    <div class="items-start gap-6 grid grid-cols-1 xl:grid-cols-2">
      <div>
        <h3 class="mb-3 text-overline">Dasar — title</h3>
        <CardSection title="Detail alamat">
          <p class="text-body">Jl. Raya Industri No. 12, Cikarang, Jawa Barat.</p>
        </CardSection>
      </div>

      <div>
        <h3 class="mb-3 text-overline">Tanpa header</h3>
        <CardSection>
          <p class="text-body">Tanpa title, slot meta, slot action, dan collapsible, header tidak dirender.</p>
        </CardSection>
      </div>

      <div>
        <h3 class="mb-3 text-overline">description — tooltip di samping judul</h3>
        <CardSection title="Stok per supplier" description="Di mana material berada, dan berapa yang masih dalam pesanan.">
          <p class="text-body">Arahkan kursor ke ikon info untuk membaca deskripsi.</p>
        </CardSection>
      </div>

      <div>
        <h3 class="mb-3 text-overline">Slot meta & action</h3>
        <CardSection title="Goods Receipt">
          <template #meta>
            <span class="text-caption">2 dokumen · terakhir diterima 28 Nov 2026</span>
          </template>
          <template #action>
            <Button variant="outline-secondary" size="sm" class="inline-flex items-center gap-1.5">
              <Lucide icon="Plus" class="w-4 h-4" />
              Tambah
            </Button>
          </template>
          <p class="text-body">Klik pada slot action tidak ikut membuka atau menutup kartu.</p>
        </CardSection>
      </div>

      <div>
        <h3 class="mb-3 text-overline">flush — isi menempel ke tepi kartu</h3>
        <CardSection title="Item" flush>
          <Table>
            <Table.Thead>
              <Table.Tr>
                <Table.Th>Produk</Table.Th>
                <Table.Th class="w-32 text-right">Volume</Table.Th>
              </Table.Tr>
            </Table.Thead>
            <Table.Tbody>
              <Table.Tr v-for="item in sampleItems" :key="item.id">
                <Table.Td>{{ item.product }}</Table.Td>
                <Table.Td class="text-right">{{ item.volume }}</Table.Td>
              </Table.Tr>
            </Table.Tbody>
          </Table>
        </CardSection>
      </div>

      <div>
        <h3 class="mb-3 text-overline">Slot footer</h3>
        <CardSection title="Rincian biaya">
          <p class="text-body">Biaya angkut untuk 2 Delivery Order.</p>
          <template #footer>
            <div class="flex justify-between items-center gap-3">
              <span class="text-body">Total</span>
              <span class="text-body-strong">Rp 12.500.000</span>
            </div>
          </template>
        </CardSection>
      </div>

      <div>
        <h3 class="mb-3 text-overline">collapsible — terbuka (default)</h3>
        <CardSection title="Person In Charge" collapsible>
          <p class="text-body">Klik header untuk menutup. Footer, bila ada, ikut tertutup.</p>
        </CardSection>
      </div>

      <div>
        <h3 class="mb-3 text-overline">collapsible — :default-open="false"</h3>
        <CardSection title="Dokumen lampiran" collapsible :default-open="false">
          <template #action>
            <Badge variant="soft-secondary">3 file</Badge>
          </template>
          <p class="text-body">NPWP, NIB, dan akta perusahaan.</p>
        </CardSection>
      </div>

      <div>
        <h3 class="mb-3 text-overline">Controlled — v-model:open</h3>
        <Button variant="outline-secondary" size="sm" class="mb-3" @click="controlledOpen = !controlledOpen">
          {{ controlledOpen ? "Tutup dari luar" : "Buka dari luar" }}
        </Button>
        <CardSection v-model:open="controlledOpen" title="Corporate details" collapsible>
          <p class="text-body">Status buka-tutup dipegang oleh parent.</p>
        </CardSection>
      </div>

      <div>
        <h3 class="mb-3 text-overline">content-class — class tambahan pada body</h3>
        <CardSection title="Item" content-class="opacity-60">
          <p class="text-body">Contoh: meredupkan isi selama Quotation belum dipilih.</p>
        </CardSection>
      </div>
    </div>
  </ShowcaseSection>
</template>
