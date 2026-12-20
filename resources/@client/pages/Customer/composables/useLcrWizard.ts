import { computed, reactive, ref, watch, type Ref } from "vue";
import { useVuelidate } from "@vuelidate/core";
import { helpers, required } from "@vuelidate/validators";
import axios from "axios";

import type { SelectOption } from "@/components/SystemDesign/Form/Combobox.vue";
import { useNotification } from "@/components/SystemDesign/Notification/useNotification";
import { useRegionCascade } from "@/composables/useRegionCascade";
import { useAuthStore } from "@/stores/auth";
import { createResourceApi } from "@/utils/resourceApi";

import {
  createDefaultLcrForm,
  LCR_WIZARD_STEPS,
  mapSiteToLcrForm,
  parseCoordsFromMapsLink,
  type LcrFormState,
} from "./lcrFormConfig";
import { useLcrPhotos } from "./useLcrPhotos";

export * from "./lcrFormConfig";

export function useLcrWizard(options: {
  idCustomer: number;
  readonly: Ref<boolean>;
  customerLogistik: Ref<Record<string, any> | null>;
  fetchSites: () => Promise<void>;
  onSaved: () => void;
}) {
  const { success, error: notifyError } = useNotification();
  const auth = useAuthStore();
  const api = createResourceApi(`/customers/${options.idCustomer}/lcr-sites`);
  const region = useRegionCascade();

  const wilayahOaOptions = ref<any[]>([]);
  const wizardOpen = ref(false);
  const wizardError = ref<string | null>(null);
  const saving = ref(false);
  const currentStep = ref(0);
  const editingSite = ref<any | null>(null);
  const isHydratingRegion = ref(false);
  const logisticClaimModalOpen = ref(false);
  const resolvingMapsLink = ref(false);

  const form = reactive<LcrFormState>(createDefaultLcrForm());

  const isEditMode = computed(() => !!editingSite.value);
  const editingSiteIdLcr = computed<number | null>(() => editingSite.value?.id_lcr ?? null);

  const photos = useLcrPhotos(options.idCustomer, { readonly: options.readonly, isEditMode, editingSiteIdLcr });

  const wilayahOaComboboxOptions = computed<SelectOption[]>(() =>
    wilayahOaOptions.value.map((w) => {
      const prov = w.province?.name || w.provinsi?.nama_provinsi || "";
      const reg = w.regency?.name || w.kabupaten?.nama_kabupaten || "";
      return { value: String(w.id), label: [prov, reg, w.name].filter(Boolean).join(" - ") };
    }),
  );

  const requiredMsg = (label: string) => helpers.withMessage(`${label} wajib diisi.`, required);
  const wizardRules = {
    site_name: { required: requiredMsg("Nama lokasi") },
    address_line: { required: requiredMsg("Alamat site") },
    province_id: { required: requiredMsg("Provinsi") },
    regency_id: { required: requiredMsg("Kabupaten/Kota") },
    district_id: { required: requiredMsg("Kecamatan") },
    village_id: { required: requiredMsg("Kelurahan/Desa") },
    latitude: { required: requiredMsg("Koordinat lokasi (link Google Maps)") },
    longitude: { required: requiredMsg("Koordinat lokasi (link Google Maps)") },
    id_wil_oa: { required: requiredMsg("Wilayah OA") },
    survey_date: { required: requiredMsg("Tanggal survey") },
    surveyor_names: { required: requiredMsg("Nama surveyor") },
  };
  const v$ = useVuelidate(wizardRules, form);
  const siteNameError = computed(() => v$.value.site_name?.$errors[0]?.$message?.toString() || "");

  const mapPreviewUrl = computed(() => {
    if (form.latitude === null || form.longitude === null) return "";
    return `https://maps.google.com/maps?q=${encodeURIComponent(`${form.latitude},${form.longitude}`)}&z=15&output=embed`;
  });

  const wizardTitle = computed(() => {
    if (options.readonly.value) return "Detail Site LCR";
    return editingSite.value ? "Edit Site LCR" : "Tambah Site LCR";
  });

  const wizardDescription = computed(() =>
    options.readonly.value ? "Data survei lokasi LCR." : "Isi data survei lokasi LCR secara bertahap.",
  );

  watch(
    () => form.province_id,
    async (newProv) => {
      if (isHydratingRegion.value) return;
      form.regency_id = "";
      await region.fetchRegencies(newProv || null);
    },
  );

  watch(
    () => form.regency_id,
    async (newRegency) => {
      if (isHydratingRegion.value) return;
      form.district_id = "";
      await region.fetchDistricts(newRegency || null);
    },
  );

  watch(
    () => form.district_id,
    async (newDistrict) => {
      if (isHydratingRegion.value) return;
      form.village_id = "";
      await region.fetchVillages(newDistrict || null);
    },
  );

  watch(
    () => form.village_id,
    (newVillage) => {
      if (isHydratingRegion.value || !newVillage) return;
      const matched = region.villages.value.find((v) => v.id === newVillage);
      if (matched?.postal_code) {
        form.postal_code = matched.postal_code;
      }
    },
  );

  async function fetchWilayahOaOptions(): Promise<void> {
    try {
      const { data } = await createResourceApi("/transport-areas").getAll({ as_list: true });
      wilayahOaOptions.value = data.data;
    } catch {
      wilayahOaOptions.value = [];
    }
  }

  async function resolveMapsLinkViaBackend(link: string): Promise<void> {
    resolvingMapsLink.value = true;
    try {
      const { data } = await axios.get("/api/maps-link/resolve", { params: { url: link } });
      form.latitude = data.lat;
      form.longitude = data.lng;
      success("Berhasil", "Koordinat berhasil diambil dari link.");
    } catch (e: any) {
      notifyError(
        "Gagal",
        e.response?.data?.message ??
          "Link Google Maps tidak dikenali. Pakai link lengkap atau isi Latitude/Longitude manual.",
      );
    } finally {
      resolvingMapsLink.value = false;
    }
  }

  async function handleMapsLinkBlur(): Promise<void> {
    if (options.readonly.value) return;

    const link = form.google_maps_link.trim();
    if (!link) return;

    const coords = parseCoordsFromMapsLink(link);
    if (coords) {
      form.latitude = coords.lat;
      form.longitude = coords.lng;
      return;
    }

    await resolveMapsLinkViaBackend(link);
  }

  function addProductVolumeRow(): void {
    if (options.readonly.value) return;
    form.product_volume.push({ produk: "", volume_bulan: "" });
  }

  function removeProductVolumeRow(index: number): void {
    if (options.readonly.value) return;
    if (form.product_volume.length > 1) form.product_volume.splice(index, 1);
    else form.product_volume.splice(index, 1, { produk: "", volume_bulan: "" });
  }

  function addRouteCostRow(): void {
    if (options.readonly.value) return;
    form.route_costs.push({ cost_type: "", amount: null, notes: "" });
  }

  function removeRouteCostRow(index: number): void {
    if (options.readonly.value) return;
    if (form.route_costs.length > 1) form.route_costs.splice(index, 1);
    else form.route_costs.splice(index, 1, { cost_type: "", amount: null, notes: "" });
  }

  function openCreateWizard(): void {
    if (options.readonly.value) return;

    editingSite.value = null;
    wizardError.value = null;
    v$.value.$reset();
    Object.assign(form, createDefaultLcrForm());
    form.surveyor_names = auth.user?.name ?? "";
    photos.resetPhotoState();
    currentStep.value = 0;
    wizardOpen.value = true;
  }

  async function openEditWizard(site: any): Promise<void> {
    editingSite.value = site;
    wizardError.value = null;
    v$.value.$reset();
    photos.resetPhotoState();
    Object.assign(form, mapSiteToLcrForm(site));

    if (site.address?.province_id) {
      isHydratingRegion.value = true;
      try {
        form.province_id = String(site.address.province_id);
        await region.fetchRegencies(form.province_id);
        form.regency_id = site.address.regency_id ? String(site.address.regency_id) : "";
        if (form.regency_id) {
          await region.fetchDistricts(form.regency_id);
          form.district_id = site.address.district_id ? String(site.address.district_id) : "";
          if (form.district_id) {
            await region.fetchVillages(form.district_id);
            form.village_id = site.address.village_id ? String(site.address.village_id) : "";
          }
        }
      } finally {
        isHydratingRegion.value = false;
      }
    }

    await photos.fetchLcrDocuments(site.id_lcr);

    currentStep.value = 0;
    wizardOpen.value = true;
  }

  function closeWizard(): void {
    if (saving.value) return;
    wizardOpen.value = false;
  }

  function hasValidPic(): boolean {
    return form.contact.full_name.trim().length > 0;
  }

  async function goNext(): Promise<void> {
    wizardError.value = null;
    if (currentStep.value === 0 && !options.readonly.value) {
      const valid = await v$.value.$validate();
      if (!valid) {
        const firstError = v$.value.$errors[0]?.$message?.toString();
        notifyError("Gagal", firstError ?? "Lengkapi seluruh field wajib di step ini sebelum lanjut.");
        return;
      }
      if (!hasValidPic()) {
        notifyError("Gagal", "Minimal satu Penanggung Jawab (PIC) dengan nama wajib diisi.");
        return;
      }
    }
    if (currentStep.value < LCR_WIZARD_STEPS.length - 1) currentStep.value += 1;
  }

  function goBack(): void {
    wizardError.value = null;
    if (currentStep.value > 0) currentStep.value -= 1;
  }

  function loadFromLogisticClaims(): void {
    if (options.readonly.value) return;

    const claim = options.customerLogistik.value;
    if (!claim) return;

    Object.assign(form, {
      site_environment: claim.site_environment ?? form.site_environment,
      site_environment_other: claim.site_environment_other ?? form.site_environment_other,
      site_environment_notes: claim.site_environment_notes ?? form.site_environment_notes,
      storage_type: claim.storage_type ?? form.storage_type,
      storage_type_other: claim.storage_type_other ?? form.storage_type_other,
      storage_notes: claim.storage_notes ?? form.storage_notes,
      quality_checking_notes: claim.quality_checking_notes ?? form.quality_checking_notes,
      quantity_checking_notes: claim.quantity_checking_notes ?? form.quantity_checking_notes,
      max_truck_capacity_min: claim.max_truck_capacity_min ?? form.max_truck_capacity_min,
      max_truck_capacity_max: claim.max_truck_capacity_max ?? form.max_truck_capacity_max,
      supports_vessel_delivery: !!claim.supports_vessel_delivery,
    });

    logisticClaimModalOpen.value = false;
    success("Berhasil", "Data dari profil logistik customer dimuat ke form.");
  }

  function buildPayload(): Record<string, any> {
    const { address_line, province_id, regency_id, district_id, village_id, postal_code, contact, ...rest } = form;
    const payload: Record<string, any> = {
      ...rest,
      product_volume: form.product_volume.filter((p) => p.produk.trim() || p.volume_bulan.trim()),
      contact,
      route_costs: form.route_costs.filter((r) => r.cost_type.trim() || r.amount !== null || r.notes.trim()),
      vessel_type: form.vessel_type || null,
      vessel_unloading_method: form.vessel_unloading_method || null,
    };

    if (address_line.trim()) {
      payload.address = { address_line, province_id, regency_id, district_id, village_id, postal_code };
    }

    return payload;
  }

  async function submitWizard(): Promise<void> {
    if (options.readonly.value) return;

    if (!hasValidPic()) {
      notifyError("Gagal", "Minimal satu Penanggung Jawab (PIC) dengan nama wajib diisi (Step 1).");
      currentStep.value = 0;
      return;
    }

    if (!photos.hasAnyPhoto()) {
      notifyError(
        "Gagal",
        "Minimal 1 foto lampiran wajib diunggah (foto kantor, foto jalan, atau kategori lainnya) sebelum menyimpan.",
      );
      return;
    }

    wizardError.value = null;
    saving.value = true;
    try {
      const payload = buildPayload();
      const wasEditing = !!editingSite.value;
      const response = editingSite.value
        ? await api.update(editingSite.value.id_lcr, payload)
        : await api.store(payload);

      if (response.data?.contact) {
        form.contact = {
          id_contact: response.data.contact.id_contact ?? null,
          full_name: response.data.contact.full_name ?? "",
          position: response.data.contact.position ?? "",
          mobile: response.data.contact.mobile ?? "",
          email: response.data.contact.email ?? "",
        };
      }

      if (wasEditing) {
        wizardOpen.value = false;
        await options.fetchSites();
        success("Berhasil", "Site LCR berhasil diperbarui.");
      } else {
        const newIdLcr = response.data.id_lcr;
        editingSite.value = response.data;
        const failedCategories = await photos.uploadPendingPhotos(newIdLcr);
        await options.fetchSites();

        if (failedCategories.length > 0) {
          notifyError(
            "Sebagian foto gagal diunggah",
            `Kategori: ${failedCategories.join(", ")}. Site LCR sudah tersimpan, silakan unggah ulang foto yang gagal.`,
          );
        } else {
          wizardOpen.value = false;
          success("Berhasil", "Site LCR berhasil ditambahkan.");
        }
      }
      options.onSaved();
    } catch (e: any) {
      if (e.response?.status === 422) {
        const errors = e.response?.data?.errors || {};
        wizardError.value = (Object.values(errors)[0] as string[] | undefined)?.[0] ?? "Periksa kembali input Anda.";
      } else {
        wizardError.value = e.response?.data?.message ?? "Gagal menyimpan site LCR.";
      }
    } finally {
      saving.value = false;
    }
  }

  return {
    form,
    v$,
    siteNameError,
    region,
    wilayahOaComboboxOptions,
    wizardOpen,
    wizardError,
    wizardTitle,
    wizardDescription,
    saving,
    currentStep,
    editingSite,
    logisticClaimModalOpen,
    mapPreviewUrl,
    resolvingMapsLink,
    photos,
    fetchProvinces: region.fetchProvinces,
    fetchWilayahOaOptions,
    handleMapsLinkBlur,
    addProductVolumeRow,
    removeProductVolumeRow,
    addRouteCostRow,
    removeRouteCostRow,
    openCreateWizard,
    openEditWizard,
    closeWizard,
    goNext,
    goBack,
    loadFromLogisticClaims,
    submitWizard,
  };
}
