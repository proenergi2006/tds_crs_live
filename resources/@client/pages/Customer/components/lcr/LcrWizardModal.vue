<template>
  <FormWizardModal
    :open="open"
    :title="title"
    :description="description"
    :steps="LCR_WIZARD_STEPS"
    :current-step="currentStep"
    :loading="saving"
    :error="error"
    size="xl"
    :submit-text="isEditing ? 'Simpan Perubahan' : 'Simpan'"
    :hide-submit="readonly"
    :cancel-text="readonly ? 'Tutup' : 'Batal'"
    static-backdrop
    @close="emit('close')"
    @back="emit('back')"
    @next="emit('next')"
    @submit="emit('submit')"
  >
    <template v-if="!readonly" #footer-start>
      <Button
        type="button"
        variant="outline-secondary"
        class="inline-flex max-md:min-h-11 items-center gap-2"
        :disabled="!customerLogistik"
        title="Muat data dari profil logistik customer (hasil onboarding)"
        @click="emit('open-claim')"
      >
        <Lucide icon="MousePointerSquare" class="h-4 w-4" />
        Muat data klaim customer
      </Button>

      <LcrLogisticClaimModal
        :open="claimModalOpen"
        :customer-logistik="customerLogistik"
        @close="emit('close-claim')"
        @load="emit('load-claim')"
      />
    </template>

    <fieldset :disabled="readonly" class="contents">
      <LcrStepIdentityLocation
        v-if="currentStep === 0"
        :form="form"
        :readonly="readonly"
        :site-name-error="siteNameError"
        :region="region"
        :wilayah-oa-options="wilayahOaOptions"
        :map-preview-url="mapPreviewUrl"
        :resolving-maps-link="resolvingMapsLink"
        @touch-site-name="emit('touch-site-name')"
        @maps-link-blur="emit('maps-link-blur')"
      />
      <LcrStepBusinessOperations
        v-else-if="currentStep === 1"
        :form="form"
        :readonly="readonly"
        @add-product-volume="emit('add-product-volume')"
        @remove-product-volume="emit('remove-product-volume', $event)"
      />
      <LcrStepAccessRoute
        v-else-if="currentStep === 2"
        :form="form"
        :readonly="readonly"
        @add-route-cost="emit('add-route-cost')"
        @remove-route-cost="emit('remove-route-cost', $event)"
      />
      <LcrStepUnloadingStorage v-else-if="currentStep === 3" :form="form" />
      <LcrStepQualityQuantity v-else-if="currentStep === 4" :form="form" />
      <LcrStepVesselInfo v-else-if="currentStep === 5" :form="form" />
      <LcrStepPhotos
        v-else
        :form="form"
        :readonly="readonly"
        :photo-model-value="photoModelValue"
        :photo-existing-files="photoExistingFiles"
        @photo-change="(field, value) => emit('photo-change', field, value)"
        @remove-existing="(field, file) => emit('remove-existing-photo', field, file)"
        @caption-change="(field, file, caption) => emit('photo-caption-change', field, file, caption)"
        @photo-error="emit('photo-error', $event)"
      />
    </fieldset>
  </FormWizardModal>
</template>

<script setup lang="ts">
import Button from "@/components/Base/Button";
import Lucide from "@/components/Base/Lucide";
import type { SelectOption } from "@/components/SystemDesign/Form/Combobox.vue";
import FormWizardModal from "@/components/SystemDesign/Form/FormWizardModal.vue";
import type { useRegionCascade } from "@/composables/useRegionCascade";

import type { PhotoField } from "../../composables/useLcrPhotos";
import { LCR_WIZARD_STEPS, type LcrFormState } from "../../composables/useLcrWizard";
import LcrLogisticClaimModal from "./LcrLogisticClaimModal.vue";
import LcrStepAccessRoute from "./LcrStepAccessRoute.vue";
import LcrStepBusinessOperations from "./LcrStepBusinessOperations.vue";
import LcrStepIdentityLocation from "./LcrStepIdentityLocation.vue";
import LcrStepPhotos from "./LcrStepPhotos.vue";
import LcrStepQualityQuantity from "./LcrStepQualityQuantity.vue";
import LcrStepUnloadingStorage from "./LcrStepUnloadingStorage.vue";
import LcrStepVesselInfo from "./LcrStepVesselInfo.vue";

defineProps<{
  open: boolean;
  title: string;
  description: string;
  currentStep: number;
  saving: boolean;
  error: string | null;
  isEditing: boolean;
  readonly: boolean;
  customerLogistik: Record<string, any> | null;
  claimModalOpen: boolean;
  form: LcrFormState;
  siteNameError: string;
  region: ReturnType<typeof useRegionCascade>;
  wilayahOaOptions: SelectOption[];
  mapPreviewUrl: string;
  resolvingMapsLink: boolean;
  photoModelValue: (field: PhotoField) => File[];
  photoExistingFiles: (field: PhotoField) => { id: number; name: string; url: string }[];
}>();

const emit = defineEmits<{
  (e: "close"): void;
  (e: "back"): void;
  (e: "next"): void;
  (e: "submit"): void;
  (e: "open-claim"): void;
  (e: "close-claim"): void;
  (e: "load-claim"): void;
  (e: "touch-site-name"): void;
  (e: "maps-link-blur"): void;
  (e: "add-product-volume"): void;
  (e: "remove-product-volume", index: number): void;
  (e: "add-route-cost"): void;
  (e: "remove-route-cost", index: number): void;
  (e: "photo-change", field: PhotoField, value: File | File[] | null): void;
  (e: "remove-existing-photo", field: PhotoField, file: { id?: string | number; name: string; url: string }): void;
  (
    e: "photo-caption-change",
    field: PhotoField,
    file: File | { id?: string | number; name: string; url: string },
    caption: string,
  ): void;
  (e: "photo-error", message: string): void;
}>();
</script>
