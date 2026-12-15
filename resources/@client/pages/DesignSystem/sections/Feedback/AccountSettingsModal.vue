<script setup lang="ts">
import ShowcaseSection from "../../components/ShowcaseSection.vue";
</script>

<template>
  <ShowcaseSection
    id="unavailable-account-settings-modal"
    title="AccountSettingsModal"
    source="components/SystemDesign/Dialog/AccountSettingsModal.vue"
    :usage="2"
  >
    <p class="text-body">
      Tidak ditampilkan. Komponen ini membutuhkan pengguna yang sudah terisi di store auth dan memanggil
      <span class="font-mono">/api/user/*</span>, sehingga tidak bisa dirender mandiri tanpa login.
    </p>
  </ShowcaseSection>
</template>
