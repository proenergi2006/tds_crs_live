<template>
  <div class="grid grid-cols-1 gap-6">
    <LcrSitesSection
      :sites="sites"
      :loading="loading"
      :readonly="readonly"
      @create="wizard.openCreateWizard"
      @view="(id) => (infoSiteId = id)"
      @edit="wizard.openEditWizard"
      @delete="confirmDeleteSite"
    />

    <LcrInfoModal
      :open="infoSiteId !== null"
      :lcr-id="infoSiteId"
      :customer-id="idCustomer"
      @close="infoSiteId = null"
    />

    <LcrWizardModal
      :open="wizard.wizardOpen.value"
      :title="wizard.wizardTitle.value"
      :description="wizard.wizardDescription.value"
      :current-step="wizard.currentStep.value"
      :saving="wizard.saving.value"
      :error="wizard.wizardError.value"
      :is-editing="!!wizard.editingSite.value"
      :readonly="readonly"
      :customer-logistik="customerLogistik"
      :claim-modal-open="wizard.logisticClaimModalOpen.value"
      :form="wizard.form"
      :site-name-error="wizard.siteNameError.value"
      :region="wizard.region"
      :wilayah-oa-options="wizard.wilayahOaComboboxOptions.value"
      :map-preview-url="wizard.mapPreviewUrl.value"
      :resolving-maps-link="wizard.resolvingMapsLink.value"
      :photo-model-value="wizard.photos.photoModelValue"
      :photo-existing-files="wizard.photos.photoExistingFiles"
      @close="wizard.closeWizard"
      @back="wizard.goBack"
      @next="wizard.goNext"
      @submit="wizard.submitWizard"
      @open-claim="wizard.logisticClaimModalOpen.value = true"
      @close-claim="wizard.logisticClaimModalOpen.value = false"
      @load-claim="wizard.loadFromLogisticClaims"
      @touch-site-name="wizard.v$.value.site_name.$touch()"
      @maps-link-blur="wizard.handleMapsLinkBlur"
      @add-product-volume="wizard.addProductVolumeRow"
      @remove-product-volume="wizard.removeProductVolumeRow"
      @add-route-cost="wizard.addRouteCostRow"
      @remove-route-cost="wizard.removeRouteCostRow"
      @photo-change="wizard.photos.handlePhotoFileChange"
      @remove-existing-photo="wizard.photos.handleRemoveExistingPhoto"
      @photo-caption-change="wizard.photos.handlePhotoCaptionChange"
      @photo-error="(msg) => notifyError('Gagal', msg)"
    />

    <DeleteRecordDialog
      v-if="!readonly"
      :open="deleteDialogOpen"
      title="Hapus Site LCR"
      :description="`Site ${deleteTarget?.site_name ?? ''} akan dihapus permanen.`"
      :loading="deleteLoading"
      @close="deleteDialogOpen = false"
      @confirm="performDeleteSite"
    />
  </div>
</template>

<script setup lang="ts">
import { onMounted, ref, toRef } from "vue";

import DeleteRecordDialog from "@/components/SystemDesign/Dialog/DeleteRecordDialog.vue";
import { useNotification } from "@/components/SystemDesign/Notification/useNotification";
import { createResourceApi } from "@/utils/resourceApi";
import LcrInfoModal from "@/pages/DeliveryPlan/components/LcrInfoModal.vue";

import { useLcrWizard } from "../composables/useLcrWizard";
import LcrSitesSection from "./lcr/LcrSitesSection.vue";
import LcrWizardModal from "./lcr/LcrWizardModal.vue";

const props = withDefaults(
  defineProps<{ idCustomer: number; customerLogistik?: Record<string, any> | null; readonly?: boolean }>(),
  { customerLogistik: null, readonly: false },
);

const emit = defineEmits<{ (e: "saved"): void }>();

const { success, error: notifyError } = useNotification();
const api = createResourceApi(`/customers/${props.idCustomer}/lcr-sites`);

const sites = ref<any[]>([]);
const loading = ref(true);
const infoSiteId = ref<number | null>(null);
const deleteDialogOpen = ref(false);
const deleteLoading = ref(false);
const deleteTarget = ref<any | null>(null);

const wizard = useLcrWizard({
  idCustomer: props.idCustomer,
  readonly: toRef(props, "readonly"),
  customerLogistik: toRef(props, "customerLogistik"),
  fetchSites,
  onSaved: () => emit("saved"),
});

async function fetchSites(): Promise<void> {
  loading.value = true;
  try {
    const { data } = await api.getAll();
    sites.value = Array.isArray(data) ? data : [];
  } catch (e: any) {
    notifyError("Gagal", e.response?.data?.message ?? "Gagal memuat site LCR.");
  } finally {
    loading.value = false;
  }
}

function confirmDeleteSite(site: any): void {
  if (props.readonly) return;
  deleteTarget.value = site;
  deleteDialogOpen.value = true;
}

async function performDeleteSite(): Promise<void> {
  if (props.readonly || !deleteTarget.value) return;
  deleteLoading.value = true;
  try {
    await api.destroy(deleteTarget.value.id_lcr);
    sites.value = sites.value.filter((s) => s.id_lcr !== deleteTarget.value.id_lcr);
    success("Berhasil", "Site LCR berhasil dihapus.");
    deleteDialogOpen.value = false;
    deleteTarget.value = null;
    emit("saved");
  } catch (e: any) {
    notifyError("Gagal", e.response?.data?.message ?? "Gagal menghapus site LCR.");
  } finally {
    deleteLoading.value = false;
  }
}

onMounted(() => {
  fetchSites();
  wizard.fetchProvinces();
  wizard.fetchWilayahOaOptions();
  wizard.photos.fetchDocumentTypeMap();
});
</script>
