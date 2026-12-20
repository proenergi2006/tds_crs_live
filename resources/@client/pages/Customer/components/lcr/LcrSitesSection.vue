<template>
  <CardSection title="Site LCR">
    <template #meta>
      <span class="text-caption">Lokasi survei LCR customer</span>
    </template>

    <template v-if="!readonly" #action>
      <Button
        size="sm"
        variant="outline-primary"
        class="inline-flex max-md:min-h-11 items-center gap-2"
        @click="emit('create')"
      >
        <Lucide icon="Plus" class="h-4 w-4" />
        Tambah Site
      </Button>
    </template>

    <div v-if="loading" class="flex min-h-[120px] items-center justify-center gap-3 text-ink-secondary">
      <Lucide icon="Loader2" class="h-5 w-5 animate-spin" />
      <span class="text-body">Memuat site LCR...</span>
    </div>

    <div
      v-else-if="sites.length === 0"
      class="flex flex-col items-center gap-2 rounded-lg border border-dashed border-line-strong bg-subtle px-6 py-10 text-center"
    >
      <Lucide icon="Inbox" class="h-8 w-8 text-ink-tertiary" />
      <div class="text-body">Belum ada site LCR yang ditambahkan.</div>
    </div>

    <template v-else>
      <div class="hidden overflow-x-auto rounded-xl border border-line md:block">
        <table class="w-full min-w-[960px] table-fixed divide-y divide-line">
          <colgroup>
            <col style="width: 4%" />
            <col style="width: 26%" />
            <col style="width: 16%" />
            <col style="width: 14%" />
            <col style="width: 18%" />
            <col style="width: 12%" />
            <col style="width: 10%" />
          </colgroup>
          <thead class="bg-subtle">
            <tr>
              <th class="px-3 py-2 text-center text-form-label">No</th>
              <th class="px-3 py-2 text-left text-form-label">Site</th>
              <th class="px-3 py-2 text-left text-form-label">Survei &amp; PIC</th>
              <th class="px-3 py-2 text-left text-form-label">Moda</th>
              <th class="px-3 py-2 text-left text-form-label">Kapasitas</th>
              <th class="px-3 py-2 text-left text-form-label">Status</th>
              <th class="table-frozen-edge sticky right-0 z-10 bg-subtle px-3 py-2 text-center text-form-label">
                Aksi
              </th>
            </tr>
          </thead>

          <tbody class="divide-y divide-line bg-surface">
            <tr v-for="(site, index) in sites" :key="site.id_lcr" class="group transition hover:bg-subtle">
              <td class="num-sm px-3 py-2 text-center align-top">{{ index + 1 }}.</td>
              <td class="px-3 py-2 align-top">
                <div class="line-clamp-2 text-body-strong" :title="site.site_name">{{ site.site_name || "-" }}</div>
                <div
                  v-if="siteAddressLine(site)"
                  class="line-clamp-2 text-caption text-ink-tertiary"
                  :title="siteAddressLine(site) ?? undefined"
                >
                  {{ siteAddressLine(site) }}
                </div>
                <div v-if="siteRegionLine(site)" class="text-caption text-ink-tertiary">{{ siteRegionLine(site) }}</div>
              </td>
              <td class="px-3 py-2 align-top">
                <div class="text-body">{{ formatDate(site.survey_date) }}</div>
                <div v-if="sitePicLines(site).surveyor" class="text-caption text-ink-tertiary">
                  {{ sitePicLines(site).surveyor }}
                </div>
                <div v-if="sitePicLines(site).pic" class="text-caption text-ink-tertiary">
                  {{ sitePicLines(site).pic }}
                </div>
                <div v-if="sitePicLines(site).phone" class="text-caption text-ink-tertiary">
                  {{ sitePicLines(site).phone }}
                </div>
              </td>
              <td class="px-3 py-2 align-top">
                <Badge v-if="site.supports_vessel_delivery === true" variant="soft-info">Lewat kapal</Badge>
                <Badge v-else-if="site.supports_vessel_delivery === false" variant="soft-secondary">Hanya truk</Badge>
                <span v-else class="text-body">-</span>
              </td>
              <td class="px-3 py-2 align-top">
                <div class="text-body">{{ siteCapacityLines(site).primary ?? "-" }}</div>
                <div v-for="line in siteCapacityLines(site).extras" :key="line" class="text-caption text-ink-tertiary">
                  {{ line }}
                </div>
              </td>
              <td class="px-3 py-2 align-top">
                <Badge :variant="approvalBadgeVariant(site.approval?.status)">
                  {{ site.approval?.status_label ?? "Belum Diajukan" }}
                </Badge>
              </td>
              <td
                class="table-frozen-edge sticky right-0 z-10 bg-surface px-3 py-2 text-center align-top group-hover:bg-subtle"
              >
                <div class="inline-flex items-center justify-center gap-2">
                  <Button
                    v-if="readonly"
                    size="sm"
                    variant="soft-dark"
                    title="Lihat"
                    aria-label="Lihat site"
                    class="!h-8 !w-8 !p-0 !shadow-none"
                    @click="emit('view', site.id_lcr)"
                  >
                    <Lucide icon="Eye" class="h-4 w-4" />
                  </Button>
                  <template v-else>
                    <Button
                      size="sm"
                      variant="soft-warning"
                      title="Edit"
                      aria-label="Edit site"
                      class="!h-8 !w-8 !p-0 !shadow-none"
                      @click="emit('edit', site)"
                    >
                      <Lucide icon="Edit" class="h-4 w-4" />
                    </Button>
                    <Button
                      size="sm"
                      variant="soft-danger"
                      title="Hapus"
                      aria-label="Hapus site"
                      class="!h-8 !w-8 !p-0 !shadow-none"
                      @click="emit('delete', site)"
                    >
                      <Lucide icon="Trash2" class="h-4 w-4" />
                    </Button>
                  </template>
                </div>
              </td>
            </tr>
          </tbody>
        </table>
      </div>

      <div class="flex flex-col gap-3 md:hidden">
        <article
          v-for="(site, index) in sites"
          :key="site.id_lcr"
          class="flex min-w-0 flex-col gap-2.5 rounded-lg border border-line bg-surface p-4 shadow-xs"
        >
          <header class="flex items-start justify-between gap-2">
            <div class="min-w-0 flex-1">
              <div class="break-words text-body-strong">{{ index + 1 }}. {{ site.site_name || "-" }}</div>
              <div v-if="siteAddressLine(site)" class="mt-0.5 break-words text-caption text-ink-tertiary">
                {{ siteAddressLine(site) }}
              </div>
              <div v-if="siteRegionLine(site)" class="text-caption text-ink-tertiary">
                {{ siteRegionLine(site) }}
              </div>
            </div>
            <Badge size="sm" class="shrink-0" :variant="approvalBadgeVariant(site.approval?.status)">
              {{ site.approval?.status_label ?? "Belum Diajukan" }}
            </Badge>
          </header>

          <div class="flex flex-col gap-2 border-t border-line pt-2.5">
            <div class="flex flex-wrap items-center justify-between gap-2">
              <Badge v-if="site.supports_vessel_delivery === true" size="sm" variant="soft-info">Lewat kapal</Badge>
              <Badge v-else-if="site.supports_vessel_delivery === false" size="sm" variant="soft-secondary">
                Hanya truk
              </Badge>
              <span v-else class="text-caption text-ink-tertiary">-</span>
              <span class="text-body-strong">{{ siteCapacityLines(site).primary ?? "-" }}</span>
            </div>

            <div
              v-if="siteCapacityLines(site).extras.length > 0"
              class="flex flex-wrap gap-x-3 gap-y-0.5 text-caption text-ink-tertiary"
            >
              <span v-for="line in siteCapacityLines(site).extras" :key="line">{{ line }}</span>
            </div>

            <div class="border-t border-line pt-2 text-caption text-ink-tertiary">
              <div class="text-body text-ink">Survei {{ formatDate(site.survey_date) }}</div>
              <div v-if="sitePicLines(site).surveyor">{{ sitePicLines(site).surveyor }}</div>
              <div v-if="sitePicLines(site).pic">{{ sitePicLines(site).pic }}</div>
              <div v-if="sitePicLines(site).phone">{{ sitePicLines(site).phone }}</div>
            </div>
          </div>

          <footer class="flex items-center justify-end gap-2 border-t border-line pt-2.5">
            <Button
              v-if="readonly"
              size="sm"
              variant="soft-dark"
              title="Lihat"
              aria-label="Lihat site"
              class="!h-11 !w-11 !p-0 !shadow-none"
              @click="emit('view', site.id_lcr)"
            >
              <Lucide icon="Eye" class="h-4 w-4" />
            </Button>
            <template v-else>
              <Button
                size="sm"
                variant="soft-warning"
                title="Edit"
                aria-label="Edit site"
                class="!h-11 !w-11 !p-0 !shadow-none"
                @click="emit('edit', site)"
              >
                <Lucide icon="Edit" class="h-4 w-4" />
              </Button>
              <Button
                size="sm"
                variant="soft-danger"
                title="Hapus"
                aria-label="Hapus site"
                class="!h-11 !w-11 !p-0 !shadow-none"
                @click="emit('delete', site)"
              >
                <Lucide icon="Trash2" class="h-4 w-4" />
              </Button>
            </template>
          </footer>
        </article>
      </div>
    </template>
  </CardSection>
</template>

<script setup lang="ts">
import Button from "@/components/Base/Button";
import Lucide from "@/components/Base/Lucide";
import Badge from "@/components/SystemDesign/Data/Badge.vue";
import CardSection from "@/components/SystemDesign/Page/CardSection.vue";
import { formatDate, formatNumber } from "@/utils/format";

defineProps<{ sites: any[]; loading: boolean; readonly: boolean }>();

const emit = defineEmits<{
  (e: "create"): void;
  (e: "view", idLcr: number): void;
  (e: "edit", site: any): void;
  (e: "delete", site: any): void;
}>();

function approvalBadgeVariant(
  status?: string | null,
): "soft-success" | "soft-danger" | "soft-pending" | "soft-secondary" {
  switch (status) {
    case "approved":
      return "soft-success";
    case "rejected":
      return "soft-danger";
    case "in_progress":
      return "soft-pending";
    default:
      return "soft-secondary";
  }
}

function siteAddressLine(site: any): string | null {
  const address = String(site.address?.address_line ?? "").trim();
  if (!address) return null;
  if (
    address.toLowerCase() ===
    String(site.site_name ?? "")
      .trim()
      .toLowerCase()
  )
    return null;
  return address;
}

function siteRegionLine(site: any): string | null {
  const parts = [site.address?.regency?.name, site.address?.province?.name].filter(Boolean);
  return parts.length ? parts.join(", ") : null;
}

function sitePicLines(site: any): { surveyor: string | null; pic: string | null; phone: string | null } {
  const contact = site.contact;
  const name = contact?.full_name
    ? `PIC ${contact.full_name}${contact.position ? ` (${contact.position})` : ""}`
    : null;
  return {
    surveyor: site.surveyor_names ? `oleh ${site.surveyor_names}` : null,
    pic: name,
    phone: contact?.mobile || contact?.phone || null,
  };
}

function formatCapacityNumber(value: number | string): string {
  return Number.isFinite(Number(value)) ? formatNumber(value) : String(value);
}

function siteCapacityLines(site: any): { primary: string | null; extras: string[] } {
  const primaryParts: string[] = [];
  if (site.supports_vessel_delivery) {
    if (site.vessel_type_label) primaryParts.push(site.vessel_type_label);
    if (site.vessel_cargo_capacity) primaryParts.push(formatCapacityNumber(site.vessel_cargo_capacity));
    if (site.jetty_capacity_dwt) primaryParts.push(`jetty ${formatCapacityNumber(site.jetty_capacity_dwt)} DWT`);
  } else if (site.max_truck_capacity_min || site.max_truck_capacity_max) {
    const range = [site.max_truck_capacity_min, site.max_truck_capacity_max].filter(
      (v) => v !== null && v !== undefined && v !== "",
    );
    primaryParts.push(`${range.join("–")} ton`);
  }

  const extras: string[] = [];
  if (site.max_trucks_per_day) extras.push(`${site.max_trucks_per_day} truk/hari`);
  if (site.distance_from_depot) extras.push(`${site.distance_from_depot} dari depot`);
  if (site.unloading_method) extras.push(`Bongkar ${site.unloading_method}`);
  if (site.min_vol_kirim) extras.push(`min ${site.min_vol_kirim}`);

  return { primary: primaryParts.length ? primaryParts.join(" · ") : null, extras };
}
</script>
