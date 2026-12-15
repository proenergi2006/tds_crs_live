<script setup lang="ts">
import Button from "@/components/Base/Button";
import Lucide from "@/components/Base/Lucide";
import Tippy from "@/components/Base/Tippy";
import TippyContent from "@/components/Base/TippyContent";
import PropsTable from "../../components/PropsTable.vue";
import ShowcaseSection from "../../components/ShowcaseSection.vue";

const tippyProps = [
  { name: "content", type: "string", description: "Teks tooltip" },
  { name: "as", type: "string | object", default: '"span"', description: "Elemen pemicu" },
  { name: "disable", type: "boolean", default: "false", description: "Menonaktifkan tooltip" },
  { name: "options", type: "Partial<Props>", description: "Opsi tippy.js, mis. placement" },
  { name: "refKey", type: "string", description: "Kunci untuk mengikat instance lewat provide/inject" },
];

const tippyContentProps = [
  { name: "to", type: "string", description: "Nilai atribut data-tooltip pada elemen pemicu" },
  { name: "options", type: "Partial<Props>", description: "Opsi tippy.js; bawaan trigger klik dan tema light" },
  { name: "refKey", type: "string", description: "Kunci untuk mengikat instance lewat provide/inject" },
];

const slotRows = [{ name: "default", description: "Pemicu pada Tippy; isi tooltip berupa HTML pada TippyContent" }];
</script>

<template>
  <ShowcaseSection id="base-tippy" title="Tippy dan TippyContent" source="components/Base/Tippy" :usage="11">
    <div class="space-y-5">
      <div>
        <h3 class="mb-2 text-form-label">Tippy</h3>
        <div class="flex flex-wrap items-center gap-4">
          <Tippy content="Tooltip di atas" class="inline-flex items-center gap-1 text-body">
            <Lucide icon="Info" class="h-4 w-4" />
            Default
          </Tippy>
          <Tippy
            content="Tooltip di kanan"
            :options="{ placement: 'right' }"
            class="inline-flex items-center gap-1 text-body"
          >
            <Lucide icon="Info" class="h-4 w-4" />
            Placement kanan
          </Tippy>
          <Tippy content="Tooltip dinonaktifkan" disable class="inline-flex items-center gap-1 text-body">
            <Lucide icon="Info" class="h-4 w-4" />
            Disable
          </Tippy>
        </div>
      </div>

      <div>
        <h3 class="mb-2 text-form-label">TippyContent</h3>
        <span class="inline-block" data-tooltip="design-system-tippy-content">
          <Button type="button" variant="outline-primary">Klik untuk membuka</Button>
        </span>
        <div class="tooltip-content">
          <TippyContent to="design-system-tippy-content" :options="{ placement: 'right', interactive: true }">
            <div class="w-60">
              <p class="text-card-title">Isi tooltip</p>
              <p class="mt-1 text-body">Berisi HTML bebas dan tetap terbuka saat disorot.</p>
            </div>
          </TippyContent>
        </div>
      </div>
    </div>

    <template #props>
      <div class="space-y-5">
        <div>
          <h3 class="mb-2 text-form-label">Tippy</h3>
          <PropsTable :props="tippyProps" :slots="slotRows" />
        </div>
        <div>
          <h3 class="mb-2 text-form-label">TippyContent</h3>
          <PropsTable :props="tippyContentProps" />
        </div>
      </div>
    </template>
  </ShowcaseSection>
</template>
