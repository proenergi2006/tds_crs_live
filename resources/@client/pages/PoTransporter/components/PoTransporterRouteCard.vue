<template>
  <CardSection title="Rute">
    <ol class="flex flex-col">
      <li v-for="(stop, index) in originStops" :key="stop.key" class="flex gap-3">
        <div class="flex flex-col items-center w-9 shrink-0">
          <span
            class="flex justify-center items-center bg-primary/10 border border-primary/30 rounded-full w-9 h-9 text-primary"
          >
            <Lucide icon="Container" class="w-4 h-4" />
          </span>
          <span class="flex-1 mt-1 border-primary/30 border-l-2 border-dashed min-h-[16px]"></span>
          <Lucide
            v-if="index === originStops.length - 1"
            icon="ChevronDown"
            class="-mt-1.5 mb-0.5 w-4 h-4 text-primary/60"
          />
        </div>

        <div class="pt-0.5 pb-5 min-w-0">
          <div class="text-overline">Muat</div>
          <div v-if="stop.group === null" class="!text-ink-tertiary text-body">Belum ada Delivery Order</div>
          <template v-else>
            <div class="text-body-strong break-words">{{ stop.group.supplier }}</div>
            <div v-if="groups.length > 1" class="text-caption">
              {{ stop.group.orderCount }} DO · {{ formatVolume(stop.group.volume) }}
            </div>
            <template v-if="stop.group.address !== undefined">
              <div v-if="!stop.group.address" class="!text-warning-text text-caption">Alamat belum diisi</div>
              <details v-else>
                <summary class="text-caption !text-primary cursor-pointer list-none">Alamat lengkap</summary>
                <p class="mt-1 text-caption break-words">{{ stop.group.address }}</p>
              </details>
            </template>
          </template>
        </div>
      </li>

      <li class="flex gap-3">
        <div class="flex flex-col items-center w-9 shrink-0">
          <span
            class="flex justify-center items-center bg-primary shadow-sm rounded-full ring-4 ring-primary/10 w-9 h-9 text-ink-on-solid"
          >
            <Lucide icon="MapPin" class="w-4 h-4" />
          </span>
        </div>
        <div class="pt-0.5 min-w-0">
          <div class="text-overline">Bongkar</div>
          <div class="text-body-strong break-words">{{ destination.siteName ?? "Lokasi belum ditentukan" }}</div>
          <details v-if="destination.address">
            <summary class="text-caption !text-primary cursor-pointer list-none">Alamat lengkap</summary>
            <p class="mt-1 text-caption break-words">{{ destination.address }}</p>
          </details>
        </div>
      </li>
    </ol>
  </CardSection>
</template>

<script setup lang="ts">
import { computed } from "vue";

import Lucide from "@/components/Base/Lucide";
import CardSection from "@/components/SystemDesign/Page/CardSection.vue";
import { formatVolume } from "@/utils/format";
import type { PoTransporterRouteDestination, PoTransporterRouteGroup } from "@/types";

const props = defineProps<{ groups: PoTransporterRouteGroup[]; destination: PoTransporterRouteDestination }>();

const originStops = computed(() =>
  props.groups.length === 0
    ? [{ key: "empty", group: null }]
    : props.groups.map((group) => ({ key: group.key, group })),
);
</script>
