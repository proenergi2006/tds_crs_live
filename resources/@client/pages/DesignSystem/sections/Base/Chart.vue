<script setup lang="ts">
import type { ChartData, ChartOptions } from "chart.js/auto";
import Chart from "@/components/Base/Chart";
import { getColor } from "@/utils/colors";
import PropsTable from "../../components/PropsTable.vue";
import ShowcaseSection from "../../components/ShowcaseSection.vue";

const barData: ChartData<"bar"> = {
  labels: ["Jan", "Feb", "Mar", "Apr", "Mei", "Jun"],
  datasets: [
    {
      label: "Volume (ton)",
      data: [120, 190, 150, 220, 180, 260],
      backgroundColor: getColor("primary", 0.85),
      borderRadius: 4,
    },
  ],
};

const barOptions: ChartOptions<"bar"> = { maintainAspectRatio: false, plugins: { legend: { display: false } } };

const doughnutData: ChartData<"doughnut"> = {
  labels: ["Draft", "Disetujui", "Menunggu", "Ditolak"],
  datasets: [
    {
      data: [12, 30, 8, 4],
      backgroundColor: [
        getColor("info", 0.85),
        getColor("success", 0.85),
        getColor("warning", 0.85),
        getColor("danger", 0.85),
      ],
      borderWidth: 2,
      borderColor: getColor("white"),
    },
  ],
};

const doughnutOptions: ChartOptions<"doughnut"> = {
  maintainAspectRatio: false,
  cutout: "65%",
  plugins: { legend: { position: "right" } },
};

const propRows = [
  { name: "type", type: "ChartConfiguration['type']", description: "Jenis grafik chart.js, mis. bar, line, doughnut" },
  { name: "data", type: "ChartConfiguration['data']", description: "Label dan dataset" },
  { name: "options", type: "ChartConfiguration['options']", description: "Opsi chart.js" },
  { name: "width", type: "number", description: "Lebar kanvas dalam px" },
  { name: "height", type: "number", description: "Tinggi kanvas dalam px" },
  { name: "refKey", type: "string", description: "Kunci untuk mengikat elemen kanvas lewat provide/inject" },
];
</script>

<template>
  <ShowcaseSection id="base-chart" title="Chart" source="components/Base/Chart/Chart.vue" :usage="2">
    <div class="grid gap-5 md:grid-cols-2">
      <div>
        <h3 class="mb-2 text-form-label">bar</h3>
        <div class="h-56">
          <Chart type="bar" :data="barData" :options="barOptions" />
        </div>
      </div>

      <div>
        <h3 class="mb-2 text-form-label">doughnut</h3>
        <div class="h-56">
          <Chart type="doughnut" :data="doughnutData" :options="doughnutOptions" />
        </div>
      </div>
    </div>

    <template #props>
      <PropsTable :props="propRows" />
    </template>
  </ShowcaseSection>
</template>
