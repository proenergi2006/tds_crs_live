export const LCR_WIZARD_STEPS = [
  { title: "Identitas & Lokasi" },
  { title: "Profil Bisnis & Operasional" },
  { title: "Akses & Rute" },
  { title: "Unloading & Storage" },
  { title: "Verifikasi Quality/Quantity" },
  { title: "Vessel Info" },
  { title: "Dokumentasi Foto" },
];

export const LCR_STORAGE_TYPE_OPTIONS = [
  { value: "indoor", label: "Indoor" },
  { value: "outdoor", label: "Outdoor" },
];

export const LCR_SITE_ENVIRONMENT_OPTIONS = [
  { value: "industrial", label: "Industri" },
  { value: "residential", label: "Pemukiman" },
];

export const LCR_QUALITY_CHECKING_OPTIONS = [{ value: "lab_test", label: "Lab Test" }];

export const LCR_VESSEL_QUALITY_CHECKING_OPTIONS = [{ value: "lab_test", label: "Lab Test" }];

export const LCR_QUANTITY_CHECKING_OPTIONS = [
  { value: "weighbridge_truck_scale", label: "Weighbridge (Truck Scale)" },
  { value: "platform_scale", label: "Platform Scale" },
  { value: "volume_measurement", label: "Volume Measurement" },
  { value: "truck_counting", label: "Truck Counting" },
  { value: "delivery_order_verification", label: "Delivery Order Verification" },
  { value: "net_weight_verification", label: "Net Weight Verification" },
  { value: "sampling", label: "Sampling" },
];

export const LCR_VESSEL_TYPE_OPTIONS = [
  { value: "bulk_carrier", label: "Bulk Carrier" },
  { value: "barge", label: "Tongkang (Barge)" },
  { value: "self_propelled_barge", label: "Self-Propelled Barge (SPOB)" },
  { value: "other", label: "Lainnya" },
];

export const LCR_VESSEL_UNLOADING_METHOD_OPTIONS = [
  { value: "grab_crane", label: "Grab Crane" },
  { value: "conveyor_belt", label: "Conveyor Belt" },
  { value: "floating_crane", label: "Floating Crane" },
  { value: "other", label: "Lainnya" },
];

export const LCR_VESSEL_QUANTITY_CHECKING_METHOD_OPTIONS = [
  { value: "draft_survey", label: "Draft Survey" },
  { value: "weighbridge_after_unload", label: "Weighbridge Setelah Bongkar" },
  { value: "loadmaster_certificate", label: "Loadmaster Certificate" },
  { value: "other", label: "Lainnya" },
];

export function createDefaultLcrForm() {
  return {
    site_name: "",
    address_line: "",
    province_id: "",
    regency_id: "",
    district_id: "",
    village_id: "",
    postal_code: "",
    survey_date: "",
    surveyor_names: "",
    site_business_type: "",
    site_business_type_other: "",
    site_environment: "",
    site_environment_other: "",
    site_environment_notes: "",
    competitors: "",
    operating_hours: "",
    product_volume: [{ produk: "", volume_bulan: "" }] as { produk: string; volume_bulan: string }[],
    survey_notes: "",
    contact: { id_contact: null, full_name: "", position: "", mobile: "", email: "" } as {
      id_contact: number | null;
      full_name: string;
      position: string;
      mobile: string;
      email: string;
    },
    id_wil_oa: "",
    supports_vessel_delivery: false,

    max_truck_capacity_min: null as number | null,
    max_truck_capacity_max: null as number | null,
    access_notes: "",
    route_costs: [{ cost_type: "", amount: null as number | null, notes: "" }],
    distance_from_depot: "",
    min_vol_kirim: "",
    rute_lokasi: "",
    note_lokasi: "",

    unloading_method: "",
    max_trucks_per_day: null as number | null,
    unloading_notes: "",

    storage_type: "",
    storage_type_other: "",
    storage_capacity: "",
    storage_notes: "",

    quality_checking_method: [] as string[],
    quality_checking_method_other: "",
    quality_checking_notes: "",
    quantity_checking_method: [] as string[],
    quantity_checking_method_other: "",
    quantity_checking_notes: "",

    vessel_type: "",
    vessel_type_other: "",
    vessel_cargo_capacity: "",
    vessel_unloading_method: "",
    vessel_unloading_method_other: "",
    vessel_quantity_checking_method: [] as string[],
    vessel_quantity_checking_method_other: "",
    vessel_quantity_checking_notes: "",
    vessel_quality_checking_method: [] as string[],
    vessel_quality_checking_method_other: "",
    vessel_quality_checking_notes: "",
    jetty_type: "",
    max_loa: null as number | null,
    min_pbl: null as number | null,
    draft_lws: null as number | null,
    jetty_capacity_dwt: null as number | null,
    jetty_permit_info: "",
    document_requirements: "",

    latitude: null as number | null,
    longitude: null as number | null,
    google_maps_link: "",
  };
}

export type LcrFormState = ReturnType<typeof createDefaultLcrForm>;

export function mapSiteToLcrForm(site: any): LcrFormState {
  return {
    ...createDefaultLcrForm(),
    site_name: site.site_name ?? "",
    address_line: site.address?.address_line ?? "",
    postal_code: site.address?.postal_code ?? "",
    survey_date: site.survey_date ?? "",
    surveyor_names: site.surveyor_names ?? "",
    site_business_type: site.site_business_type ?? "",
    site_business_type_other: site.site_business_type_other ?? "",
    site_environment: site.site_environment ?? "",
    site_environment_other: site.site_environment_other ?? "",
    site_environment_notes: site.site_environment_notes ?? "",
    competitors: site.competitors ?? "",
    operating_hours: site.operating_hours ?? "",
    product_volume: site.product_volume?.length
      ? site.product_volume.map((p: any) => ({ produk: p.produk ?? "", volume_bulan: p.volume_bulan ?? "" }))
      : [{ produk: "", volume_bulan: "" }],
    survey_notes: site.survey_notes ?? "",
    contact: site.contact
      ? {
          id_contact: site.contact.id_contact ?? null,
          full_name: site.contact.full_name ?? "",
          position: site.contact.position ?? "",
          mobile: site.contact.mobile ?? "",
          email: site.contact.email ?? "",
        }
      : { id_contact: null, full_name: "", position: "", mobile: "", email: "" },
    id_wil_oa: site.id_wil_oa !== null && site.id_wil_oa !== undefined ? String(site.id_wil_oa) : "",
    supports_vessel_delivery: !!site.supports_vessel_delivery,

    max_truck_capacity_min: site.max_truck_capacity_min ?? null,
    max_truck_capacity_max: site.max_truck_capacity_max ?? null,
    access_notes: site.access_notes ?? "",
    route_costs: site.route_costs?.length
      ? site.route_costs.map((r: any) => ({
          cost_type: r.cost_type ?? "",
          amount: r.amount ?? null,
          notes: r.notes ?? "",
        }))
      : [{ cost_type: "", amount: null, notes: "" }],
    distance_from_depot: site.distance_from_depot ?? "",
    min_vol_kirim: site.min_vol_kirim ?? "",
    rute_lokasi: site.rute_lokasi ?? "",
    note_lokasi: site.note_lokasi ?? "",

    unloading_method: site.unloading_method ?? "",
    max_trucks_per_day: site.max_trucks_per_day ?? null,
    unloading_notes: site.unloading_notes ?? "",

    storage_type: site.storage_type ?? "",
    storage_type_other: site.storage_type_other ?? "",
    storage_capacity: site.storage_capacity ?? "",
    storage_notes: site.storage_notes ?? "",

    quality_checking_method: Array.isArray(site.quality_checking_method) ? site.quality_checking_method : [],
    quality_checking_method_other: site.quality_checking_method_other ?? "",
    quality_checking_notes: site.quality_checking_notes ?? "",
    quantity_checking_method: Array.isArray(site.quantity_checking_method) ? site.quantity_checking_method : [],
    quantity_checking_method_other: site.quantity_checking_method_other ?? "",
    quantity_checking_notes: site.quantity_checking_notes ?? "",

    vessel_type: site.vessel_type ?? "",
    vessel_type_other: site.vessel_type_other ?? "",
    vessel_cargo_capacity: site.vessel_cargo_capacity ?? "",
    vessel_unloading_method: site.vessel_unloading_method ?? "",
    vessel_unloading_method_other: site.vessel_unloading_method_other ?? "",
    vessel_quantity_checking_method: Array.isArray(site.vessel_quantity_checking_method)
      ? site.vessel_quantity_checking_method
      : [],
    vessel_quantity_checking_method_other: site.vessel_quantity_checking_method_other ?? "",
    vessel_quantity_checking_notes: site.vessel_quantity_checking_notes ?? "",
    vessel_quality_checking_method: Array.isArray(site.vessel_quality_checking_method)
      ? site.vessel_quality_checking_method
      : [],
    vessel_quality_checking_method_other: site.vessel_quality_checking_method_other ?? "",
    vessel_quality_checking_notes: site.vessel_quality_checking_notes ?? "",
    jetty_type: site.jetty_type ?? "",
    max_loa: site.max_loa ?? null,
    min_pbl: site.min_pbl ?? null,
    draft_lws: site.draft_lws ?? null,
    jetty_capacity_dwt: site.jetty_capacity_dwt ?? null,
    jetty_permit_info: site.jetty_permit_info ?? "",
    document_requirements: site.document_requirements ?? "",

    latitude: site.latitude_lokasi ?? null,
    longitude: site.longitude_lokasi ?? null,
    google_maps_link: site.link_google_maps ?? "",
  };
}

export function parseCoordsFromMapsLink(link: string): { lat: number; lng: number } | null {
  const patterns = [
    /[?&]query=(-?\d+\.?\d*),(-?\d+\.?\d*)/,
    /@(-?\d+\.?\d*),(-?\d+\.?\d*)/,
    /\/maps\/search\/(-?\d+\.?\d*),\+?(-?\d+\.?\d*)/,
  ];
  for (const pattern of patterns) {
    const match = link.match(pattern);
    if (match) {
      const lat = Number.parseFloat(match[1]);
      const lng = Number.parseFloat(match[2]);
      if (Number.isFinite(lat) && Number.isFinite(lng)) return { lat, lng };
    }
  }
  return null;
}
