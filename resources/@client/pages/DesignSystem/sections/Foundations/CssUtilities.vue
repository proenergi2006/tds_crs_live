<script setup lang="ts">
import { ref } from "vue";
import Button from "@/components/Base/Button";
import { FormInput } from "@/components/Base/Form";
import Table from "@/components/Base/Table";
import coverImage from "@/assets/images/bg-quary.png";
import ShowcaseSection from "../../components/ShowcaseSection.vue";

const introReplayKey = ref(0);

const richTextHtml =
  "<p>Paragraf pembuka dengan <strong>teks tebal</strong>.</p>" +
  "<ul><li>Butir pertama</li><li>Butir kedua</li></ul>" +
  "<ol><li>Langkah satu</li><li>Langkah dua</li></ol>" +
  "<p>Paragraf penutup.</p>";

const scrollItems = Array.from({ length: 12 }, (_, index) => `Baris ${index + 1}`);

const frozenRows = [
  { code: "P-001", name: "Batu Split 1/2", note: "Ukuran 10-20 mm" },
  { code: "P-002", name: "Batu Split 2/3", note: "Ukuran 20-30 mm" },
  { code: "P-003", name: "Abu Batu", note: "Ukuran 0-5 mm" },
];

function replayIntro() {
  introReplayKey.value += 1;
}
</script>

<template>
  <ShowcaseSection id="css-utilities" title="Utilitas CSS" source="assets/css/components/base">
    <div class="space-y-8">
      <div>
        <h3 class="mb-1 font-mono text-card-title">box</h3>
        <p class="mb-3 text-caption">Kartu putih dengan border slate-200 dan bayangan tipis.</p>
        <div class="box p-4 text-body">Isi kartu</div>
      </div>

      <div>
        <h3 class="mb-1 font-mono text-card-title">box box--stacked</h3>
        <p class="mb-3 text-caption">Kartu dengan lapisan bayangan di belakangnya.</p>
        <div class="isolate pb-6">
          <div class="box box--stacked p-4 text-body">Isi kartu bertumpuk</div>
        </div>
      </div>

      <div>
        <h3 class="mb-1 font-mono text-card-title">image-fit</h3>
        <p class="mb-3 text-caption">Wadah relatif; gambar di dalamnya memenuhi wadah dengan object-fit cover.</p>
        <div class="image-fit h-24 w-40 overflow-hidden rounded-md">
          <img :src="coverImage" alt="Contoh image-fit" />
        </div>
      </div>

      <div>
        <div class="mb-1 flex flex-wrap items-center gap-3">
          <h3 class="font-mono text-card-title">intro-x, -intro-x, intro-y, -intro-y</h3>
          <Button type="button" variant="outline-secondary" size="sm" @click="replayIntro">Putar ulang</Button>
        </div>
        <p class="mb-3 text-caption">
          Animasi masuk anak langsung dari kontainer, bergiliran menurut urutan. Tombol memasang ulang elemen.
        </p>
        <div :key="introReplayKey" class="grid gap-4 sm:grid-cols-2">
          <div class="space-y-2 overflow-hidden">
            <div class="intro-x box p-3 text-body">intro-x 1</div>
            <div class="intro-x box p-3 text-body">intro-x 2</div>
            <div class="intro-x box p-3 text-body">intro-x 3</div>
          </div>
          <div class="space-y-2 overflow-hidden">
            <div class="-intro-x box p-3 text-body">-intro-x 1</div>
            <div class="-intro-x box p-3 text-body">-intro-x 2</div>
            <div class="-intro-x box p-3 text-body">-intro-x 3</div>
          </div>
          <div class="space-y-2 overflow-hidden">
            <div class="intro-y box p-3 text-body">intro-y 1</div>
            <div class="intro-y box p-3 text-body">intro-y 2</div>
            <div class="intro-y box p-3 text-body">intro-y 3</div>
          </div>
          <div class="space-y-2 overflow-hidden">
            <div class="-intro-y box p-3 text-body">-intro-y 1</div>
            <div class="-intro-y box p-3 text-body">-intro-y 2</div>
            <div class="-intro-y box p-3 text-body">-intro-y 3</div>
          </div>
        </div>
      </div>

      <div>
        <h3 class="mb-1 font-mono text-card-title">rich-text-content</h3>
        <p class="mb-3 text-caption">
          Mengembalikan gaya daftar dan paragraf pada HTML hasil editor yang ditampilkan read-only.
        </p>
        <div class="rich-text-content text-body" v-html="richTextHtml" />
      </div>

      <div>
        <h3 class="mb-1 font-mono text-card-title">scrollbar-hidden</h3>
        <p class="mb-3 text-caption">Menyembunyikan scrollbar WebKit; area tetap bisa digulir.</p>
        <div
          class="scrollbar-hidden h-24 overflow-y-auto rounded-md border border-slate-200 p-2 dark:border-darkmode-400"
        >
          <p v-for="item in scrollItems" :key="item" class="text-body">{{ item }}</p>
        </div>
      </div>

      <div>
        <h3 class="mb-1 font-mono text-card-title">table-frozen-edge</h3>
        <p class="mb-3 text-caption">
          Bayangan di tepi kiri kolom lekat; dipakai pada kolom Aksi tabel yang bisa digulir.
        </p>
        <div class="overflow-x-auto rounded-md border border-slate-200 dark:border-darkmode-400">
          <Table class="min-w-[720px]">
            <Table.Thead>
              <Table.Tr>
                <Table.Th>Kode</Table.Th>
                <Table.Th>Nama</Table.Th>
                <Table.Th class="min-w-[320px]">Keterangan</Table.Th>
                <Table.Th class="table-frozen-edge sticky right-0 z-10 w-36 bg-slate-50 text-center">Aksi</Table.Th>
              </Table.Tr>
            </Table.Thead>
            <Table.Tbody>
              <Table.Tr v-for="row in frozenRows" :key="row.code">
                <Table.Td class="text-body">{{ row.code }}</Table.Td>
                <Table.Td class="text-body">{{ row.name }}</Table.Td>
                <Table.Td class="text-body">{{ row.note }}</Table.Td>
                <Table.Td class="table-frozen-edge sticky right-0 z-10 bg-white text-center text-body">Detail</Table.Td>
              </Table.Tr>
            </Table.Tbody>
          </Table>
        </div>
      </div>

      <div>
        <h3 class="mb-1 font-mono text-card-title">typing-dots</h3>
        <p class="mb-3 text-caption">Tiga titik berkedip bergantian; setiap titik adalah elemen span.</p>
        <div class="typing-dots flex items-center gap-1">
          <span class="h-2 w-2 rounded-full bg-slate-500" />
          <span class="h-2 w-2 rounded-full bg-slate-500" />
          <span class="h-2 w-2 rounded-full bg-slate-500" />
        </div>
      </div>

      <div>
        <h3 class="mb-1 font-mono text-card-title">zoom-in</h3>
        <p class="mb-3 text-caption">Membesar dengan bayangan saat disorot kursor.</p>
        <div class="zoom-in box w-40 p-4 text-center text-body">Arahkan kursor</div>
      </div>

      <div>
        <h3 class="mb-1 font-mono text-card-title">input-error, input-error-text</h3>
        <p class="mb-3 text-caption">Status galat seragam untuk field input; pesan galat memakai input-error-text.</p>
        <div class="max-w-sm">
          <FormInput type="text" class="input-error" model-value="Nilai tidak valid" />
          <small class="input-error-text block">Isian ini wajib diisi.</small>
        </div>
      </div>
    </div>
  </ShowcaseSection>
</template>
