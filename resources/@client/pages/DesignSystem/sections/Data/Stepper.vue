<script setup lang="ts">
import Stepper, { type StepItem } from "@/components/SystemDesign/Stepper/Stepper.vue";
import PropsTable from "../../components/PropsTable.vue";
import ShowcaseSection from "../../components/ShowcaseSection.vue";

const sizes = ["sm", "md", "lg"] as const;

const steps: StepItem[] = [
  { title: "Diajukan", description: "Marketing", timestamp: "10 Des 2026", status: "completed" },
  { title: "Review Finance", description: "Admin Finance", status: "active", note: "Menunggu dokumen pendukung." },
  { title: "Persetujuan BM", status: "pending" },
  { title: "Ditolak CEO", status: "rejected", note: "Margin di bawah batas.", noteTone: "danger" },
];

const detailedSteps: StepItem[] = [
  {
    title: "Diajukan",
    status: "completed",
    label: "TAHAP 1",
    statusText: "SELESAI",
    note: "Diajukan oleh Marketing.",
    noteTone: "success",
  },
  { title: "Kontrak ditandatangani", status: "completed", milestone: true, note: "Milestone tercapai." },
  { title: "Menunggu pengiriman", status: "active", icon: "Truck", tooltip: "Tooltip pada penanda" },
  { title: "Selesai", status: "pending" },
];

const propRows = [
  {
    name: "steps",
    type: "StepItem[]",
    description:
      "title, status, description, timestamp, note, noteTone, milestone, icon, label, statusText, tooltip (wajib)",
  },
  { name: "direction", type: '"vertical" | "horizontal"', default: '"vertical"', description: "Arah susunan" },
  { name: "size", type: '"sm" | "md" | "lg"', default: '"md"', description: "Ukuran penanda dan teks" },
  { name: "showStatusBadge", type: "boolean", default: "false", description: "Badge status tiap langkah" },
  { name: "showLabel", type: "boolean", default: "false", description: "Label kecil di atas judul (bawaan STEP n)" },
];

const slotRows = [
  {
    name: "popover",
    description: "Isi popover pada penanda horizontal; muncul untuk langkah ber-note. Menerima step dan index",
  },
];
</script>

<template>
  <ShowcaseSection id="data-stepper" title="Stepper" source="components/SystemDesign/Stepper/Stepper.vue" :usage="13">
    <div class="space-y-6">
      <div>
        <h3 class="mb-2 text-form-label">Vertikal, empat status (completed, active, pending, rejected)</h3>
        <Stepper :steps="steps" />
      </div>

      <div>
        <h3 class="mb-2 text-form-label">Vertikal, showStatusBadge dan showLabel</h3>
        <Stepper :steps="steps" show-status-badge show-label />
      </div>

      <div>
        <h3 class="mb-2 text-form-label">Vertikal, ikon kustom, milestone, noteTone, dan statusText</h3>
        <Stepper :steps="detailedSteps" show-status-badge show-label />
      </div>

      <div class="grid gap-6 md:grid-cols-3">
        <div v-for="size in sizes" :key="size">
          <h3 class="mb-2 text-form-label">size {{ size }}</h3>
          <Stepper :steps="steps" :size="size" />
        </div>
      </div>

      <div>
        <h3 class="mb-2 text-form-label">Horizontal dengan slot popover (arahkan kursor ke penanda ber-note)</h3>
        <Stepper :steps="steps" direction="horizontal" show-status-badge>
          <template #popover="{ step }">
            <div class="max-w-xs rounded-md bg-surface p-2 text-body shadow-sm">{{ step.note }}</div>
          </template>
        </Stepper>
      </div>

      <div>
        <h3 class="mb-2 text-form-label">Horizontal, showLabel, tooltip</h3>
        <Stepper :steps="detailedSteps" direction="horizontal" show-label size="sm" />
      </div>
    </div>

    <template #props>
      <PropsTable :props="propRows" :slots="slotRows" />
    </template>
  </ShowcaseSection>
</template>
