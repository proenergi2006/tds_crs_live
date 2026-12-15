<script setup lang="ts">
import { onBeforeUnmount, ref } from "vue";
import Button from "@/components/Base/Button";
import type { Icon } from "@/components/Base/Lucide/Lucide.vue";
import ConfirmDialog from "@/components/SystemDesign/Dialog/ConfirmDialog.vue";
import PropsTable from "../../components/PropsTable.vue";
import ShowcaseSection from "../../components/ShowcaseSection.vue";

type DialogVariant = "primary" | "danger" | "success" | "warning";
type DemoKey = DialogVariant | "loading" | "single" | "disabled";

interface DemoConfig {
  label: string;
  title: string;
  description: string;
  confirmText: string;
  icon: Icon;
  iconClass: string;
  variant: DialogVariant;
  loading?: boolean;
  showCancel?: boolean;
  confirmDisabled?: boolean;
}

const demos: Record<DemoKey, DemoConfig> = {
  primary: {
    label: "primary",
    title: "Kirim penawaran?",
    description: "Penawaran akan dikirim ke customer.",
    confirmText: "Ya, kirim",
    icon: "Send",
    iconClass: "bg-primary-subtle text-primary-text",
    variant: "primary",
  },
  danger: {
    label: "danger",
    title: "Tolak penawaran?",
    description: "Penawaran akan ditandai ditolak.",
    confirmText: "Ya, tolak",
    icon: "XCircle",
    iconClass: "bg-danger-subtle text-danger-text",
    variant: "danger",
  },
  success: {
    label: "success",
    title: "Setujui penawaran?",
    description: "Penawaran akan disetujui dan dapat dilanjutkan.",
    confirmText: "Ya, setujui",
    icon: "CheckCircle",
    iconClass: "bg-success-subtle text-success-text",
    variant: "success",
  },
  warning: {
    label: "warning",
    title: "Ajukan ulang?",
    description: "Pengajuan sebelumnya akan digantikan.",
    confirmText: "Ya, ajukan ulang",
    icon: "AlertTriangle",
    iconClass: "bg-warning-subtle text-warning-text",
    variant: "warning",
  },
  loading: {
    label: "loading",
    title: "Memproses",
    description: "Tombol konfirmasi menampilkan spinner dan dinonaktifkan.",
    confirmText: "Memproses",
    icon: "Loader2",
    iconClass: "bg-primary-subtle text-primary-text",
    variant: "primary",
    loading: true,
  },
  single: {
    label: "showCancel dimatikan",
    title: "Sesi berakhir",
    description: "Dialog ini hanya bisa ditutup lewat tombol konfirmasi.",
    confirmText: "Mengerti",
    icon: "Info",
    iconClass: "bg-primary-subtle text-primary-text",
    variant: "primary",
    showCancel: false,
  },
  disabled: {
    label: "confirmDisabled",
    title: "Syarat belum lengkap",
    description: "Tombol konfirmasi tidak aktif sampai syarat terpenuhi.",
    confirmText: "Lanjutkan",
    icon: "Lock",
    iconClass: "bg-warning-subtle text-warning-text",
    variant: "warning",
    confirmDisabled: true,
  },
};

const demoKeys = Object.keys(demos) as DemoKey[];
const activeKey = ref<DemoKey | null>(null);
const shownKey = ref<DemoKey>("primary");
const loadingTimer = ref<ReturnType<typeof setTimeout> | null>(null);

function openDemo(key: DemoKey): void {
  activeKey.value = key;
  shownKey.value = key;

  if (key === "loading") {
    loadingTimer.value = setTimeout(closeDemo, 1500);
  }
}

function closeDemo(): void {
  if (loadingTimer.value) clearTimeout(loadingTimer.value);

  loadingTimer.value = null;
  activeKey.value = null;
}

onBeforeUnmount(() => {
  if (loadingTimer.value) clearTimeout(loadingTimer.value);
});

const propRows = [
  { name: "open", type: "boolean", description: "Menampilkan dialog" },
  { name: "title", type: "string", default: '"Konfirmasi"' },
  { name: "description", type: "string", default: '"Apakah Anda yakin?"' },
  { name: "confirmText", type: "string", default: '"Ya, lanjutkan"' },
  { name: "cancelText", type: "string", default: '"Batal"' },
  { name: "icon", type: "Icon", default: '"AlertCircle"', description: "Nama ikon Lucide di lingkaran atas" },
  {
    name: "iconClass",
    type: "string",
    default: '"bg-primary-subtle text-primary-text"',
    description: "Kelas warna lingkaran ikon",
  },
  {
    name: "variant",
    type: '"primary" | "danger" | "success" | "warning"',
    default: '"primary"',
    description: "Warna tombol konfirmasi",
  },
  { name: "loading", type: "boolean", default: "false", description: "Spinner dan menonaktifkan tombol" },
  { name: "confirmDisabled", type: "boolean", default: "false" },
  { name: "showCancel", type: "boolean", default: "true" },
  { name: "staticBackdrop", type: "boolean", default: "false", description: "Klik luar dan ESC tidak menutup dialog" },
];

const slotRows = [{ name: "default", description: "Isi tambahan di bawah deskripsi, rata kiri" }];

const emitRows = [
  { name: "close", description: "Pengguna membatalkan atau menutup dialog" },
  { name: "confirm", description: "Pengguna menekan tombol konfirmasi" },
];
</script>

<template>
  <ShowcaseSection
    id="dialog-confirm-dialog"
    title="ConfirmDialog"
    source="components/SystemDesign/Dialog/ConfirmDialog.vue"
    :usage="33"
  >
    <div class="flex flex-wrap gap-2">
      <Button v-for="key in demoKeys" :key="key" type="button" variant="outline-secondary" @click="openDemo(key)">
        {{ demos[key].label }}
      </Button>
    </div>

    <ConfirmDialog
      :open="activeKey !== null"
      :title="demos[shownKey].title"
      :description="demos[shownKey].description"
      :confirm-text="demos[shownKey].confirmText"
      :icon="demos[shownKey].icon"
      :icon-class="demos[shownKey].iconClass"
      :variant="demos[shownKey].variant"
      :loading="demos[shownKey].loading ?? false"
      :show-cancel="demos[shownKey].showCancel ?? true"
      :confirm-disabled="demos[shownKey].confirmDisabled ?? false"
      @close="closeDemo"
      @confirm="closeDemo"
    >
      <p v-if="shownKey === 'primary'" class="text-caption">Contoh isi slot default.</p>
    </ConfirmDialog>

    <template #props>
      <PropsTable :props="propRows" :slots="slotRows" :emits="emitRows" />
    </template>
  </ShowcaseSection>
</template>
