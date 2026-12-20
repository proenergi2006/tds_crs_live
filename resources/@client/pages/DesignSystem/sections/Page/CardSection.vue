<script setup lang="ts">
import { ref } from "vue";
import Button from "@/components/Base/Button";
import SimpleTable from "@/components/SystemDesign/Data/SimpleTable.vue";
import CardSection from "@/components/SystemDesign/Page/CardSection.vue";
import PropsTable from "../../components/PropsTable.vue";
import ShowcaseSection from "../../components/ShowcaseSection.vue";

const controlledOpen = ref(true);

const propRows = [
  {
    name: "title",
    type: "string",
    description: "Judul di header; tanpa title, header hanya muncul bila ada slot atau collapsible",
  },
  { name: "description", type: "string", description: "Teks pendukung satu atau dua kalimat di bawah judul" },
  { name: "flush", type: "boolean", default: "false", description: "Menghilangkan padding isi (untuk tabel)" },
  { name: "contentClass", type: "string", description: "Kelas tambahan untuk wadah isi" },
  { name: "collapsible", type: "boolean", default: "false", description: "Header dapat diklik untuk melipat" },
  { name: "defaultOpen", type: "boolean", default: "true", description: "Status awal bila collapsible" },
  { name: "open", type: "boolean", description: "Mengontrol status buka dari luar (v-model:open)" },
];

const slotRows = [
  { name: "default", description: "Isi kartu" },
  { name: "meta", description: "Baris kecil di bawah judul dan description" },
  { name: "action", description: "Aksi di kanan header; klik tidak melipat kartu" },
  { name: "footer", description: "Strip bawah kartu" },
];

const emitRows = [{ name: "update:open", description: "Status buka berubah" }];
</script>

<template>
  <ShowcaseSection
    id="card-section"
    title="CardSection"
    source="components/SystemDesign/Page/CardSection.vue"
    :usage="57"
  >
    <div class="space-y-5">
      <div>
        <h3 class="mb-2 text-form-label">Standar dengan description, meta, action, dan footer</h3>
        <CardSection title="Informasi Customer" description="Data utama customer pada penawaran ini.">
          <template #meta>
            <span class="text-caption">Diperbarui 12 Des 2026</span>
          </template>
          <template #action>
            <Button variant="outline-secondary" size="sm" type="button">Ubah</Button>
          </template>
          <p class="text-body">PT Batu Jaya Mandiri, Jakarta.</p>
          <template #footer>
            <span class="text-caption">Footer kartu</span>
          </template>
        </CardSection>
      </div>

      <div class="grid gap-4 md:grid-cols-2">
        <div>
          <h3 class="mb-2 text-form-label">Collapsible, terbuka awal</h3>
          <CardSection title="Catatan" collapsible>
            <p class="text-body">Isi dapat dilipat.</p>
          </CardSection>
        </div>
        <div>
          <h3 class="mb-2 text-form-label">Collapsible, tertutup awal</h3>
          <CardSection title="Lampiran" collapsible :default-open="false">
            <p class="text-body">Isi tersembunyi sampai dibuka.</p>
          </CardSection>
        </div>
      </div>

      <div>
        <h3 class="mb-2 text-form-label">Dikontrol dari luar (v-model:open)</h3>
        <div class="mb-2">
          <Button variant="outline-secondary" size="sm" type="button" @click="controlledOpen = !controlledOpen">
            {{ controlledOpen ? "Tutup" : "Buka" }}
          </Button>
        </div>
        <CardSection v-model:open="controlledOpen" title="Dikontrol" collapsible>
          <p class="text-body">Status buka mengikuti tombol di atas.</p>
        </CardSection>
      </div>

      <div>
        <h3 class="mb-2 text-form-label">Flush dengan tabel</h3>
        <CardSection title="Item" flush>
          <SimpleTable>
            <template #head>
              <tr>
                <th class="text-left">Produk</th>
                <th class="text-right">Volume</th>
              </tr>
            </template>
            <tr>
              <td class="text-body">Batu Split 1/2</td>
              <td class="num-sm text-right">1.250</td>
            </tr>
            <tr>
              <td class="text-body">Abu Batu</td>
              <td class="num-sm text-right">980</td>
            </tr>
          </SimpleTable>
        </CardSection>
      </div>
    </div>

    <template #props>
      <PropsTable :props="propRows" :slots="slotRows" :emits="emitRows" />
    </template>
  </ShowcaseSection>
</template>
