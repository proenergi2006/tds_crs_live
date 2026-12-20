<template>
  <Tab.Group>
    <div class="border-line border-b overflow-x-auto">
      <Tab.List variant="link-tabs" class="flex-nowrap gap-1 min-w-max">
        <Tab v-for="t in TAB_ITEMS" :key="t.label" :full-width="false" v-slot="{ selected }">
          <Tab.Button
            class="flex items-center gap-2 px-4 py-2.5 text-body whitespace-nowrap"
            :class="
              selected
                ? 'text-primary-text border-b-primary font-medium'
                : 'text-ink-tertiary border-b-transparent hover:text-ink-secondary hover:border-b-line-strong'
            "
          >
            <span>{{ t.label }}</span>
          </Tab.Button>
        </Tab>
      </Tab.List>
    </div>

    <Tab.Panels class="mt-4">
      <Tab.Panel>
        <div class="space-y-6 p-6 box">
          <div class="gap-4 grid grid-cols-1 lg:grid-cols-2">
            <div class="space-y-4">
              <div class="p-4 border border-line rounded-lg">
                <h3 class="flex items-center gap-1.5 mb-3 pb-2 border-line border-b text-overline">
                  <Lucide icon="Info" class="w-3.5 h-3.5 shrink-0" />
                  Identitas Umum
                </h3>
                <div class="gap-x-6 gap-y-3 grid grid-cols-1 sm:grid-cols-2">
                  <div class="sm:col-span-2">
                    <div class="text-form-label">Wilayah Angkut</div>
                    <div class="mt-1 text-body-strong">{{ wilayahAngkutName }}</div>
                  </div>
                  <div>
                    <div class="text-form-label">Tanggal Survei</div>
                    <div class="mt-1 text-body-strong">{{ formatDate(detail.survey_date) }}</div>
                  </div>
                  <div>
                    <div class="text-form-label">Surveyor</div>
                    <div class="mt-1 text-body-strong">{{ detail.surveyor_names || "-" }}</div>
                  </div>
                </div>
              </div>

              <div class="p-4 border border-line rounded-lg">
                <h3 class="flex items-center gap-1.5 mb-3 pb-2 border-line border-b text-overline">
                  <Lucide icon="Info" class="w-3.5 h-3.5 shrink-0" />
                  Kontak Site
                </h3>
                <div v-if="detail.contact" class="gap-x-6 gap-y-3 grid grid-cols-1 sm:grid-cols-2">
                  <div>
                    <div class="text-form-label">Nama</div>
                    <div class="mt-1 text-body-strong">{{ detail.contact.full_name || "-" }}</div>
                  </div>
                  <div>
                    <div class="text-form-label">Jabatan</div>
                    <div class="mt-1 text-body-strong">{{ detail.contact.position || "-" }}</div>
                  </div>
                  <div>
                    <div class="text-form-label">Telepon / HP</div>
                    <div class="mt-1 text-body-strong">{{ detail.contact.phone || detail.contact.mobile || "-" }}</div>
                  </div>
                  <div>
                    <div class="text-form-label">Email</div>
                    <div class="mt-1 text-body-strong">{{ detail.contact.email || "-" }}</div>
                  </div>
                </div>
                <div v-else class="text-body text-ink-tertiary">Belum ada kontak site.</div>
              </div>

              <div class="p-4 border border-line rounded-lg">
                <h3 class="flex items-center gap-1.5 mb-3 pb-2 border-line border-b text-overline">
                  <Lucide icon="Info" class="w-3.5 h-3.5 shrink-0" />
                  Lokasi
                </h3>
                <div class="gap-4 grid">
                  <div>
                    <div class="text-form-label">Alamat</div>
                    <div class="mt-1 text-body-strong">
                      {{
                        [
                          detail.address?.address_line,
                          detail.address?.village?.name,
                          detail.address?.district?.name,
                          detail.address?.regency?.name,
                          detail.address?.province?.name,
                          detail.address?.postal_code,
                        ]
                          .filter(Boolean)
                          .join(", ") || "-"
                      }}
                    </div>

                    <div class="gap-x-6 gap-y-3 grid grid-cols-2 mt-3">
                      <div>
                        <div class="text-form-label">Latitude</div>
                        <div class="mt-1 text-body-strong">{{ detail.latitude_lokasi ?? "-" }}</div>
                      </div>
                      <div>
                        <div class="text-form-label">Longitude</div>
                        <div class="mt-1 text-body-strong">{{ detail.longitude_lokasi ?? "-" }}</div>
                      </div>
                    </div>

                    <a
                      v-if="detail.link_google_maps"
                      :href="detail.link_google_maps"
                      target="_blank"
                      rel="noopener"
                      class="inline-flex items-center gap-2 mt-3 text-primary-text underline"
                    >
                      <Lucide icon="Map" class="w-4 h-4" />
                      Buka di Google Maps
                    </a>

                    <div v-if="mapUrl" class="mt-3 border border-line rounded-lg overflow-hidden">
                      <iframe :src="mapUrl" class="w-full h-64 lg:h-full" loading="lazy"></iframe>
                    </div>
                    <div
                      v-else
                      class="mt-3 flex justify-center items-center bg-subtle border border-line-strong border-dashed rounded-lg h-64 lg:h-full text-body text-ink-tertiary"
                    >
                      Koordinat belum tersedia.
                    </div>
                  </div>
                </div>
              </div>
            </div>

            <div class="space-y-4">
              <div class="p-4 border border-line rounded-lg">
                <div class="space-y-3">
                  <h3 class="flex items-center gap-1.5 mb-3 pb-2 border-line border-b text-overline">
                    <Lucide icon="Info" class="w-3.5 h-3.5 shrink-0" />
                    Profil Bisnis & Operasional
                  </h3>
                  <div>
                    <div class="text-form-label">Jenis Usaha</div>
                    <div class="mt-1 text-body-strong">
                      {{ detail.site_business_type || "-" }}
                      <template v-if="detail.site_business_type_other">
                        &mdash; {{ detail.site_business_type_other }}
                      </template>
                    </div>
                  </div>
                  <div>
                    <div class="text-form-label">Lingkungan</div>
                    <div class="mt-1 text-body-strong">
                      {{ detail.site_environment_label || "-" }}
                      <template v-if="detail.site_environment_other">
                        &mdash; {{ detail.site_environment_other }}
                      </template>
                    </div>
                  </div>

                  <div>
                    <div class="text-form-label">Catatan Survei</div>
                    <div class="mt-1 text-body-strong whitespace-pre-line">{{ detail.survey_notes || "-" }}</div>
                  </div>
                  <div>
                    <div class="text-form-label">Catatan Lingkungan</div>
                    <div class="mt-1 text-body-strong whitespace-pre-line">
                      {{ detail.site_environment_notes || "-" }}
                    </div>
                  </div>

                  <div>
                    <div class="text-form-label">Kompetitor</div>
                    <div class="mt-1 text-body-strong">{{ detail.competitors || "-" }}</div>
                  </div>
                  <div>
                    <div class="text-form-label">Jam Operasional</div>
                    <div class="mt-1 text-body-strong">{{ detail.operating_hours || "-" }}</div>
                  </div>
                </div>
              </div>

              <div class="p-4 border border-line rounded-lg">
                <h3 class="flex items-center gap-1.5 mb-3 pb-2 border-line border-b text-overline">
                  <Lucide icon="Info" class="w-3.5 h-3.5 shrink-0" />
                  Kebutuhan Produk & Volume/Bulan
                </h3>
                <div
                  v-if="Array.isArray(detail.product_volume) && detail.product_volume.length"
                  class="border border-line rounded-lg overflow-x-auto"
                >
                  <Table bordered class="text-body">
                    <Table.Thead class="bg-subtle text-form-label">
                      <Table.Tr>
                        <Table.Th>Produk</Table.Th>
                        <Table.Th>Volume / Bulan</Table.Th>
                      </Table.Tr>
                    </Table.Thead>
                    <Table.Tbody class="bg-surface">
                      <Table.Tr v-for="(item, i) in detail.product_volume" :key="i">
                        <Table.Td class="text-body-strong">{{ item.produk || "-" }}</Table.Td>
                        <Table.Td class="text-body-strong">{{ item.volume_bulan || "-" }}</Table.Td>
                      </Table.Tr>
                    </Table.Tbody>
                  </Table>
                </div>
                <div v-else class="text-body">Belum ada data produk & volume.</div>
              </div>
            </div>
          </div>
        </div>
      </Tab.Panel>

      <Tab.Panel>
        <div class="space-y-6 p-6 box">
          <div class="gap-4 grid grid-cols-1 lg:grid-cols-2">
            <div class="space-y-4">
              <div class="p-4 border border-line rounded-lg">
                <h3 class="flex items-center gap-1.5 mb-3 pb-2 border-line border-b text-overline">
                  <Lucide icon="Info" class="w-3.5 h-3.5 shrink-0" />
                  Kapasitas Transport
                </h3>
                <div class="gap-3 grid grid-cols-1 sm:grid-cols-3">
                  <div class="bg-subtle p-3 border border-line rounded-lg">
                    <div class="text-caption text-ink-tertiary">Kapasitas Truk</div>
                    <div class="num-md">
                      {{ num(detail.max_truck_capacity_min) }}&ndash;{{ num(detail.max_truck_capacity_max) }}
                    </div>
                  </div>
                  <div class="bg-subtle p-3 border border-line rounded-lg">
                    <div class="text-caption text-ink-tertiary">Volume Kirim Minimum</div>
                    <div class="num-md">{{ num(detail.min_vol_kirim) }}</div>
                  </div>
                  <div class="bg-subtle p-3 border border-line rounded-lg">
                    <div class="text-caption text-ink-tertiary">Jarak dari Depot</div>
                    <div class="num-md">{{ num(detail.distance_from_depot) }}</div>
                  </div>
                </div>
              </div>

              <div class="p-4 border border-line rounded-lg">
                <h3 class="flex items-center gap-1.5 mb-3 pb-2 border-line border-b text-overline">
                  <Lucide icon="Info" class="w-3.5 h-3.5 shrink-0" />
                  Rute
                </h3>
                <div class="space-y-3">
                  <div>
                    <div class="text-form-label">Rute Lokasi</div>
                    <div class="mt-1 text-body-strong whitespace-pre-line">{{ detail.rute_lokasi || "-" }}</div>
                  </div>
                  <div>
                    <div class="text-form-label">Catatan Lokasi</div>
                    <div class="mt-1 text-body-strong whitespace-pre-line">{{ detail.note_lokasi || "-" }}</div>
                  </div>
                  <div>
                    <div class="text-form-label">Catatan Akses</div>
                    <div class="mt-1 text-body-strong whitespace-pre-line">{{ detail.access_notes || "-" }}</div>
                  </div>
                </div>
              </div>

              <div class="p-4 border border-line rounded-lg">
                <h3 class="flex items-center gap-1.5 mb-3 pb-2 border-line border-b text-overline">
                  <Lucide icon="Info" class="w-3.5 h-3.5 shrink-0" />
                  Biaya Rute
                </h3>
                <div
                  v-if="Array.isArray(detail.route_costs) && detail.route_costs.length"
                  class="border border-line rounded-lg overflow-x-auto"
                >
                  <Table bordered class="text-body">
                    <Table.Thead class="bg-subtle text-form-label">
                      <Table.Tr>
                        <Table.Th>Jenis Biaya</Table.Th>
                        <Table.Th>Nominal</Table.Th>
                        <Table.Th>Catatan</Table.Th>
                      </Table.Tr>
                    </Table.Thead>
                    <Table.Tbody class="bg-surface">
                      <Table.Tr v-for="(item, i) in detail.route_costs" :key="i">
                        <Table.Td class="text-body-strong">{{ item.cost_type || "-" }}</Table.Td>
                        <Table.Td class="text-body-strong">{{ num(item.amount) }}</Table.Td>
                        <Table.Td class="text-body-strong">{{ item.notes || "-" }}</Table.Td>
                      </Table.Tr>
                    </Table.Tbody>
                  </Table>
                </div>
                <div v-else class="text-body">Belum ada data biaya rute.</div>
              </div>
            </div>

            <div class="space-y-4">
              <div class="p-4 border border-line rounded-lg">
                <h3 class="flex items-center gap-1.5 mb-3 pb-2 border-line border-b text-overline">
                  <Lucide icon="Info" class="w-3.5 h-3.5 shrink-0" />
                  Bongkar Muat
                </h3>
                <div class="gap-x-6 gap-y-3 grid grid-cols-1 sm:grid-cols-2">
                  <div>
                    <div class="text-form-label">Metode Bongkar</div>
                    <div class="mt-1 text-body-strong">{{ detail.unloading_method || "-" }}</div>
                  </div>
                  <div>
                    <div class="text-form-label">Maks Truk / Hari</div>
                    <div class="mt-1 text-body-strong">{{ num(detail.max_trucks_per_day) }}</div>
                  </div>
                </div>
                <div class="mt-3">
                  <div class="text-form-label">Catatan Bongkar</div>
                  <div class="mt-1 text-body-strong whitespace-pre-line">{{ detail.unloading_notes || "-" }}</div>
                </div>
              </div>

              <div class="p-4 border border-line rounded-lg">
                <h3 class="flex items-center gap-1.5 mb-3 pb-2 border-line border-b text-overline">
                  <Lucide icon="Info" class="w-3.5 h-3.5 shrink-0" />
                  Penyimpanan
                </h3>
                <div class="gap-x-6 gap-y-3 grid grid-cols-1 sm:grid-cols-2">
                  <div>
                    <div class="text-form-label">Jenis Penyimpanan</div>
                    <div class="mt-1 text-body-strong">
                      {{ detail.storage_type_label || "-" }}
                      <template v-if="detail.storage_type_other">&mdash; {{ detail.storage_type_other }}</template>
                    </div>
                  </div>
                  <div>
                    <div class="text-form-label">Kapasitas Penyimpanan</div>
                    <div class="mt-1 text-body-strong">{{ rawText(detail.storage_capacity) }}</div>
                  </div>
                </div>
                <div class="mt-3">
                  <div class="text-form-label">Catatan Penyimpanan</div>
                  <div class="mt-1 text-body-strong whitespace-pre-line">{{ detail.storage_notes || "-" }}</div>
                </div>
              </div>

              <div class="p-4 border border-line rounded-lg">
                <h3 class="flex items-center gap-1.5 mb-3 pb-2 border-line border-b text-overline">
                  <Lucide icon="Info" class="w-3.5 h-3.5 shrink-0" />
                  Cek Kualitas
                </h3>
                <div class="mb-1 text-form-label">Metode</div>
                <div
                  v-if="methodChips(detail.quality_checking_method_labels, detail.quality_checking_method_other).length"
                  class="flex flex-wrap gap-1.5"
                >
                  <Badge
                    v-for="chip in methodChips(
                      detail.quality_checking_method_labels,
                      detail.quality_checking_method_other,
                    )"
                    :key="chip"
                    variant="soft-dark"
                  >
                    {{ chip }}
                  </Badge>
                </div>
                <div v-else class="text-body-strong">-</div>
                <div class="mt-3">
                  <div class="text-form-label">Catatan</div>
                  <div class="mt-1 text-body-strong whitespace-pre-line">
                    {{ detail.quality_checking_notes || "-" }}
                  </div>
                </div>
              </div>

              <div class="p-4 border border-line rounded-lg">
                <h3 class="flex items-center gap-1.5 mb-3 pb-2 border-line border-b text-overline">
                  <Lucide icon="Info" class="w-3.5 h-3.5 shrink-0" />
                  Cek Kuantitas
                </h3>
                <div class="mb-1 text-form-label">Metode</div>
                <div
                  v-if="
                    methodChips(detail.quantity_checking_method_labels, detail.quantity_checking_method_other).length
                  "
                  class="flex flex-wrap gap-1.5"
                >
                  <Badge
                    v-for="chip in methodChips(
                      detail.quantity_checking_method_labels,
                      detail.quantity_checking_method_other,
                    )"
                    :key="chip"
                    variant="soft-dark"
                  >
                    {{ chip }}
                  </Badge>
                </div>
                <div v-else class="text-body-strong">-</div>
                <div class="mt-3">
                  <div class="text-form-label">Catatan</div>
                  <div class="mt-1 text-body-strong whitespace-pre-line">
                    {{ detail.quantity_checking_notes || "-" }}
                  </div>
                </div>
              </div>
            </div>
          </div>
        </div>
      </Tab.Panel>

      <Tab.Panel>
        <div class="p-6 box">
          <div
            v-if="!supportsVessel"
            class="flex flex-col items-center gap-2 bg-subtle px-6 py-10 border border-line-strong border-dashed rounded-lg text-center"
          >
            <Lucide icon="Anchor" class="w-6 h-6 text-ink-tertiary" />
            <div class="text-body-strong">Pengiriman Kapal</div>
            <div class="text-body text-ink-tertiary">Tidak didukung di site ini.</div>
          </div>

          <div v-else class="space-y-4">
            <div class="gap-4 grid grid-cols-1 lg:grid-cols-2">
              <div class="space-y-4">
                <div class="p-4 border border-line rounded-lg">
                  <h3 class="flex items-center gap-1.5 mb-3 pb-2 border-line border-b text-overline">
                    <Lucide icon="Info" class="w-3.5 h-3.5 shrink-0" />
                    Kapal
                  </h3>
                  <div class="gap-x-6 gap-y-3 grid grid-cols-1 sm:grid-cols-2">
                    <div>
                      <div class="text-form-label">Jenis Kapal</div>
                      <div class="mt-1 text-body-strong">
                        {{ detail.vessel_type_label || "-" }}
                        <template v-if="detail.vessel_type_other">&mdash; {{ detail.vessel_type_other }}</template>
                      </div>
                    </div>
                    <div>
                      <div class="text-form-label">Kapasitas Kargo</div>
                      <div class="mt-1 text-body-strong">{{ rawText(detail.vessel_cargo_capacity) }}</div>
                    </div>
                  </div>
                </div>

                <div class="p-4 border border-line rounded-lg">
                  <h3 class="flex items-center gap-1.5 mb-3 pb-2 border-line border-b text-overline">
                    <Lucide icon="Info" class="w-3.5 h-3.5 shrink-0" />
                    Dermaga / Jetty
                  </h3>
                  <div class="gap-x-6 gap-y-3 grid grid-cols-1 sm:grid-cols-2">
                    <div>
                      <div class="text-form-label">Jenis Jetty</div>
                      <div class="mt-1 text-body-strong">{{ detail.jetty_type || "-" }}</div>
                    </div>
                    <div>
                      <div class="text-form-label">Maks LOA</div>
                      <div class="mt-1 text-body-strong">{{ num(detail.max_loa) }}</div>
                    </div>
                    <div>
                      <div class="text-form-label">Min PBL</div>
                      <div class="mt-1 text-body-strong">{{ num(detail.min_pbl) }}</div>
                    </div>
                    <div>
                      <div class="text-form-label">Draft (LWS)</div>
                      <div class="mt-1 text-body-strong">{{ num(detail.draft_lws) }}</div>
                    </div>
                    <div class="sm:col-span-2">
                      <div class="text-form-label">Kapasitas Jetty (DWT)</div>
                      <div class="mt-1 text-body-strong">{{ num(detail.jetty_capacity_dwt) }}</div>
                    </div>
                  </div>
                </div>

                <div class="p-4 border border-line rounded-lg">
                  <h3 class="flex items-center gap-1.5 mb-3 pb-2 border-line border-b text-overline">
                    <Lucide icon="Info" class="w-3.5 h-3.5 shrink-0" />
                    Izin & Dokumen
                  </h3>
                  <div class="space-y-3">
                    <div>
                      <div class="text-form-label">Info Izin Jetty</div>
                      <div class="mt-1 text-body-strong whitespace-pre-line">{{ detail.jetty_permit_info || "-" }}</div>
                    </div>
                    <div>
                      <div class="text-form-label">Persyaratan Dokumen</div>
                      <div class="mt-1 text-body-strong whitespace-pre-line">
                        {{ detail.document_requirements || "-" }}
                      </div>
                    </div>
                  </div>
                </div>
              </div>

              <div class="space-y-4">
                <div class="p-4 border border-line rounded-lg">
                  <h3 class="flex items-center gap-1.5 mb-3 pb-2 border-line border-b text-overline">
                    <Lucide icon="Info" class="w-3.5 h-3.5 shrink-0" />
                    Penanganan Kapal
                  </h3>
                  <div class="text-form-label">Metode Bongkar Kapal</div>
                  <div class="mt-1 text-body-strong">
                    {{ detail.vessel_unloading_method_label || "-" }}
                    <template v-if="detail.vessel_unloading_method_other">
                      &mdash; {{ detail.vessel_unloading_method_other }}
                    </template>
                  </div>
                </div>

                <div class="p-4 border border-line rounded-lg">
                  <h3 class="flex items-center gap-1.5 mb-3 pb-2 border-line border-b text-overline">
                    <Lucide icon="Info" class="w-3.5 h-3.5 shrink-0" />
                    Cek Kualitas Kapal
                  </h3>
                  <div class="mb-1 text-form-label">Metode</div>
                  <div
                    v-if="
                      methodChips(
                        detail.vessel_quality_checking_method_labels,
                        detail.vessel_quality_checking_method_other,
                      ).length
                    "
                    class="flex flex-wrap gap-1.5"
                  >
                    <Badge
                      v-for="chip in methodChips(
                        detail.vessel_quality_checking_method_labels,
                        detail.vessel_quality_checking_method_other,
                      )"
                      :key="chip"
                      variant="soft-dark"
                    >
                      {{ chip }}
                    </Badge>
                  </div>
                  <div v-else class="text-body-strong">-</div>
                  <div class="mt-3">
                    <div class="text-form-label">Catatan</div>
                    <div class="mt-1 text-body-strong whitespace-pre-line">
                      {{ detail.vessel_quality_checking_notes || "-" }}
                    </div>
                  </div>
                </div>

                <div class="p-4 border border-line rounded-lg">
                  <h3 class="flex items-center gap-1.5 mb-3 pb-2 border-line border-b text-overline">
                    <Lucide icon="Info" class="w-3.5 h-3.5 shrink-0" />
                    Cek Kuantitas Kapal
                  </h3>
                  <div class="mb-1 text-form-label">Metode</div>
                  <div
                    v-if="
                      methodChips(
                        detail.vessel_quantity_checking_method_labels,
                        detail.vessel_quantity_checking_method_other,
                      ).length
                    "
                    class="flex flex-wrap gap-1.5"
                  >
                    <Badge
                      v-for="chip in methodChips(
                        detail.vessel_quantity_checking_method_labels,
                        detail.vessel_quantity_checking_method_other,
                      )"
                      :key="chip"
                      variant="soft-dark"
                    >
                      {{ chip }}
                    </Badge>
                  </div>
                  <div v-else class="text-body-strong">-</div>
                  <div class="mt-3">
                    <div class="text-form-label">Catatan</div>
                    <div class="mt-1 text-body-strong whitespace-pre-line">
                      {{ detail.vessel_quantity_checking_notes || "-" }}
                    </div>
                  </div>
                </div>
              </div>
            </div>
          </div>
        </div>
      </Tab.Panel>

      <Tab.Panel>
        <div class="p-6 box">
          <div v-if="photoCategoriesWithFiles.length" class="gap-4 grid grid-cols-1 lg:grid-cols-2">
            <div
              v-for="category in photoCategoriesWithFiles"
              :key="category.field"
              class="p-4 border border-line rounded-lg"
            >
              <h3 class="flex items-center gap-1.5 mb-3 pb-2 border-line border-b text-overline">
                <Lucide icon="Info" class="w-3.5 h-3.5 shrink-0" />
                {{ category.label }}
              </h3>
              <div class="gap-3 grid grid-cols-2 sm:grid-cols-3">
                <a
                  v-for="photo in category.files"
                  :key="photo.id"
                  :href="photo.url ?? undefined"
                  target="_blank"
                  rel="noopener"
                  class="group block border border-line rounded-lg overflow-hidden"
                >
                  <img
                    v-if="photo.url"
                    :src="photo.url"
                    :alt="photo.file_name"
                    class="group-hover:opacity-90 w-full h-28 object-cover transition"
                  />
                  <div v-else class="flex justify-center items-center bg-subtle w-full h-28">
                    <Lucide icon="FileWarning" class="w-6 h-6 text-ink-tertiary" />
                  </div>
                  <div class="px-2 py-1.5">
                    <div class="text-caption text-ink-secondary truncate">{{ photo.file_name }}</div>
                    <div v-if="photo.notes" class="text-caption truncate">{{ photo.notes }}</div>
                  </div>
                </a>
              </div>
            </div>
          </div>
          <div
            v-else
            class="flex flex-col items-center gap-2 bg-subtle px-6 py-10 border border-line-strong border-dashed rounded-lg text-center"
          >
            <Lucide icon="Inbox" class="w-6 h-6 text-ink-tertiary" />
            <div class="text-body">Belum ada foto yang diunggah.</div>
          </div>
        </div>
      </Tab.Panel>
    </Tab.Panels>
  </Tab.Group>
</template>

<script setup lang="ts">
import { computed } from "vue";

import { Tab } from "@/components/Base/Headless";
import Lucide from "@/components/Base/Lucide";
import Table from "@/components/Base/Table";
import Badge from "@/components/SystemDesign/Data/Badge.vue";
import { formatDate, formatNumber } from "@/utils/format";

const props = withDefaults(defineProps<{ detail: any; wilayahAngkutName?: string }>(), { wilayahAngkutName: "-" });

const PHOTO_CATEGORIES = [
  { field: "road_condition_photos", label: "Foto Kondisi Jalan Menuju Lokasi" },
  { field: "site_layout_photos", label: "Foto Layout Site/Pabrik" },
  { field: "unloading_layout_photos", label: "Foto Layout Area Bongkar" },
  { field: "storage_facility_photos", label: "Foto Fasilitas Penyimpanan" },
  { field: "measurement_evidence_photos", label: "Foto Alat Ukur" },
  { field: "vessel_layout_photos", label: "Foto Layout Kapal/Jetty" },
  { field: "company_office_photos", label: "Foto Kantor & Gerbang Perusahaan" },
  { field: "additional_photos", label: "Foto Tambahan" },
] as const;

const TAB_ITEMS = [
  { label: "Ringkasan" },
  { label: "Info Logistik" },
  { label: "Info Kapal" },
  { label: "Bukti Foto" },
];

const supportsVessel = computed<boolean>(() => props.detail?.supports_vessel_delivery === true);

const mapUrl = computed<string>(() => {
  const lat = parseFloat(props.detail?.latitude_lokasi);
  const lng = parseFloat(props.detail?.longitude_lokasi);
  if (!Number.isFinite(lat) || !Number.isFinite(lng)) return "";
  return `https://maps.google.com/maps?q=${encodeURIComponent(`${lat},${lng}`)}&z=14&output=embed`;
});

const photoCategoriesWithFiles = computed(() =>
  PHOTO_CATEGORIES.map((c) => ({ ...c, files: props.detail?.photos?.[c.field] ?? [] })).filter(
    (c) => c.files.length > 0,
  ),
);

function methodChips(labels?: string[] | null, other?: string | null): string[] {
  const chips = Array.isArray(labels) ? [...labels] : [];
  if (other && String(other).trim() !== "") chips.push(other);
  return chips;
}

function num(value: unknown): string {
  return value === null || value === undefined || value === "" ? "-" : formatNumber(value as number | string);
}

function rawText(value: unknown): string {
  return value === null || value === undefined || String(value).trim() === "" ? "-" : String(value);
}
</script>
