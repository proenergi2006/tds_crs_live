<script setup lang="ts">
import { computed, onBeforeUnmount, ref } from "vue";
import Button from "@/components/Base/Button";
import { FormInput, FormLabel, FormTextarea } from "@/components/Base/Form";
import FormPage from "@/components/SystemDesign/Form/FormPage.vue";
import PropsTable from "../../components/PropsTable.vue";
import ShowcaseSection from "../../components/ShowcaseSection.vue";

type PageSize = "md" | "lg" | "xl" | "full";
type PageLayout = "default" | "sidebar";
type FooterPlacement = "bottom" | "sidebar";
type PageSurface = "boxed" | "plain";

const size = ref<PageSize>("lg");
const layout = ref<PageLayout>("default");
const footerPlacement = ref<FooterPlacement>("bottom");
const surface = ref<PageSurface>("boxed");
const loading = ref(false);
const errorMessage = ref<string | null>(null);
const lastAction = ref("Belum ada aksi");
const name = ref("");
const note = ref("");
const loadingTimer = ref<ReturnType<typeof setTimeout> | null>(null);

const isPlain = computed(() => surface.value === "plain");

function handleSubmit(): void {
  loading.value = true;
  loadingTimer.value = setTimeout(() => {
    loading.value = false;
    lastAction.value = "submit diterima (tidak ada data yang dikirim)";
  }, 800);
}

function handleCancel(): void {
  lastAction.value = "cancel diterima (tidak berpindah halaman)";
}

function toggleError(): void {
  errorMessage.value = errorMessage.value ? null : "Data tidak dapat disimpan. Periksa isian Anda.";
}

onBeforeUnmount(() => {
  if (loadingTimer.value) clearTimeout(loadingTimer.value);
});

const propRows = [
  { name: "title", type: "string", description: "Judul halaman (wajib)" },
  { name: "description", type: "string", description: "Teks di bawah judul" },
  { name: "size", type: '"md" | "lg" | "xl" | "full"', default: '"lg"', description: "Lebar maksimum konten" },
  { name: "layout", type: '"default" | "sidebar"', default: '"default"', description: "sidebar menambah kolom kanan" },
  { name: "surface", type: '"boxed" | "plain"', default: '"boxed"', description: "plain tanpa kotak pembungkus" },
  {
    name: "footerPlacement",
    type: '"bottom" | "sidebar"',
    default: '"bottom"',
    description: "sidebar hanya muncul bila layout sidebar",
  },
  { name: "sidebarWidth", type: '"narrow" | "default" | "wide"', default: '"default"' },
  { name: "showSidebar", type: "boolean", default: "true" },
  { name: "loading", type: "boolean", default: "false", description: "Spinner pada tombol simpan" },
  { name: "error", type: "string | null", default: "null", description: "Kotak galat di atas isi" },
  { name: "submitText / cancelText", type: "string", default: '"Simpan" / "Batal"' },
  { name: "submitIcon / cancelIcon", type: "Icon", default: '"Save" / "X"' },
  { name: "disableSubmit / disableCancel", type: "boolean", default: "false" },
  { name: "disableEnterSubmit", type: "boolean", default: "true", description: "Enter di input tidak menyimpan" },
  { name: "showFooter", type: "boolean", default: "true" },
];

const slotRows = [
  { name: "default", description: "Isi form" },
  { name: "action", description: "Tombol di kanan judul, mis. kembali" },
  { name: "header", description: "Konteks di atas isi form" },
  { name: "sidebar", description: "Isi kolom kanan (layout sidebar)" },
  { name: "footer", description: "Mengganti tombol bawaan" },
];

const emitRows = [
  { name: "submit", description: "Form disubmit lewat tombol simpan" },
  { name: "cancel", description: "Tombol batal ditekan" },
];
</script>

<template>
  <ShowcaseSection id="page-form-page" title="FormPage" source="components/SystemDesign/Form/FormPage.vue" :usage="8">
    <div class="space-y-3">
      <div class="flex flex-wrap items-center gap-2">
        <span class="w-32 text-form-label">size</span>
        <Button
          v-for="option in ['md', 'lg', 'xl', 'full'] as PageSize[]"
          :key="option"
          type="button"
          :variant="size === option ? 'primary' : 'outline-secondary'"
          @click="size = option"
        >
          {{ option }}
        </Button>
      </div>

      <div class="flex flex-wrap items-center gap-2">
        <span class="w-32 text-form-label">layout</span>
        <Button
          v-for="option in ['default', 'sidebar'] as PageLayout[]"
          :key="option"
          type="button"
          :variant="layout === option ? 'primary' : 'outline-secondary'"
          @click="layout = option"
        >
          {{ option }}
        </Button>
      </div>

      <div class="flex flex-wrap items-center gap-2">
        <span class="w-32 text-form-label">footerPlacement</span>
        <Button
          v-for="option in ['bottom', 'sidebar'] as FooterPlacement[]"
          :key="option"
          type="button"
          :variant="footerPlacement === option ? 'primary' : 'outline-secondary'"
          @click="footerPlacement = option"
        >
          {{ option }}
        </Button>
      </div>

      <div class="flex flex-wrap items-center gap-2">
        <span class="w-32 text-form-label">surface</span>
        <Button
          v-for="option in ['boxed', 'plain'] as PageSurface[]"
          :key="option"
          type="button"
          :variant="surface === option ? 'primary' : 'outline-secondary'"
          @click="surface = option"
        >
          {{ option }}
        </Button>
      </div>

      <div class="flex flex-wrap items-center gap-2">
        <Button type="button" variant="outline-secondary" @click="toggleError">
          error: {{ errorMessage ? "aktif" : "mati" }}
        </Button>
        <span class="text-caption">Aksi terakhir: {{ lastAction }}</span>
      </div>

      <div class="overflow-x-auto rounded-md border border-slate-200 bg-slate-50">
        <FormPage
          title="Tambah produk"
          description="Contoh halaman form dengan header, sidebar, dan footer."
          :size="size"
          :layout="layout"
          :footer-placement="footerPlacement"
          :surface="surface"
          :loading="loading"
          :error="errorMessage"
          @submit="handleSubmit"
          @cancel="handleCancel"
        >
          <template #action>
            <Button type="button" variant="outline-secondary" @click="handleCancel">Kembali</Button>
          </template>

          <template #header>
            <div class="text-body-strong">Informasi utama</div>
            <p class="text-caption">Slot header tampil di atas isi form.</p>
          </template>

          <div :class="isPlain ? 'box space-y-4 p-4' : 'space-y-4'">
            <div>
              <FormLabel>Nama produk</FormLabel>
              <FormInput v-model="name" placeholder="Mis. Batu split 1/2" />
            </div>
            <div>
              <FormLabel>Catatan</FormLabel>
              <FormTextarea v-model="note" rows="3" placeholder="Catatan tambahan" />
            </div>
          </div>

          <template #sidebar>
            <div class="box p-4">
              <div class="text-card-title">Ringkasan</div>
              <p class="mt-1 text-body">Slot sidebar untuk ringkasan atau catatan. Terlihat bila layout sidebar.</p>
            </div>
          </template>
        </FormPage>
      </div>

      <p class="text-caption">
        FormPage membawa judul halaman dan padding page-content-wrapper sendiri, jadi contoh ditampilkan di dalam kotak
        bergulir. Submit dan cancel hanya memperbarui teks aksi terakhir; tidak ada navigasi dan tidak ada data
        terkirim. Kolom sidebar mengikuti lebar jendela, bukan lebar kotak. footerPlacement sidebar hanya berpengaruh
        bila layout sidebar.
      </p>
    </div>

    <template #props>
      <PropsTable :props="propRows" :slots="slotRows" :emits="emitRows" />
    </template>
  </ShowcaseSection>
</template>
