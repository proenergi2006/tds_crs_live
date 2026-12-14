<script setup lang="ts">
import { FormLabel } from "@/components/Base/Form";
import RequiredAsterisk from "@/components/SystemDesign/Form/RequiredAsterisk.vue";
import ShowcaseSection from "../../components/ShowcaseSection.vue";
</script>

<template>
  <ShowcaseSection
    id="form-required-asterisk"
    title="RequiredAsterisk"
    source="components/SystemDesign/Form/RequiredAsterisk.vue"
    :usage="47"
  >
    <div class="space-y-3">
      <FormLabel>
        Nama customer
        <RequiredAsterisk />
      </FormLabel>
      <p class="text-body">
        Tanda bintang merah setelah teks label untuk field wajib. Komponen ini tanpa props dan tanpa slot.
      </p>
    </div>
  </ShowcaseSection>
</template>
