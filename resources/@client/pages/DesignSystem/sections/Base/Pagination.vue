<script setup lang="ts">
import { computed, ref } from "vue";
import Lucide from "@/components/Base/Lucide";
import Pagination from "@/components/Base/Pagination";
import PropsTable from "../../components/PropsTable.vue";
import ShowcaseSection from "../../components/ShowcaseSection.vue";

const totalPages = 5;
const currentPage = ref(2);

const pages = computed(() => Array.from({ length: totalPages }, (_, index) => index + 1));

function goToPage(page: number) {
  currentPage.value = Math.min(Math.max(page, 1), totalPages);
}

const linkProps = [
  { name: "active", type: "boolean", default: "false", description: "Halaman aktif (Pagination.Link)" },
  {
    name: "as",
    type: "string | object",
    default: '"a"',
    description: "Elemen atau komponen yang dirender (Pagination.Link)",
  },
];

const slotRows = [{ name: "default", description: "Deretan Pagination.Link" }];
</script>

<template>
  <ShowcaseSection id="base-pagination" title="Pagination" source="components/Base/Pagination" :usage="1">
    <Pagination>
      <Pagination.Link :disabled="currentPage === 1" @click="goToPage(currentPage - 1)">
        <Lucide icon="ChevronLeft" />
      </Pagination.Link>
      <Pagination.Link v-for="page in pages" :key="page" :active="page === currentPage" @click="goToPage(page)">
        {{ page }}
      </Pagination.Link>
      <Pagination.Link :disabled="currentPage === totalPages" @click="goToPage(currentPage + 1)">
        <Lucide icon="ChevronRight" />
      </Pagination.Link>
    </Pagination>

    <template #props>
      <PropsTable :props="linkProps" :slots="slotRows" />
    </template>
  </ShowcaseSection>
</template>
