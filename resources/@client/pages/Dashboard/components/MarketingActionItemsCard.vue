<template>
  <CardSection v-if="visibleItems.length > 0" title="Tindak lanjut" flush>
    <template #action>
      <Badge variant="soft-dark" size="sm">
        {{ visibleItems.length }}
      </Badge>
    </template>

    <div class="divide-y divide-line">
      <RouterLink
        v-for="item in presentedItems"
        :key="item.quotationId"
        :to="{ name: 'quotations.show', params: { id: item.quotationId } }"
        class="flex min-h-row-lg items-center gap-3 px-4 py-3 transition hover:bg-subtle focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-focus/40"
      >
        <div class="flex min-w-0 flex-1 flex-col gap-1.5 lg:flex-row lg:items-center lg:gap-4">
          <div class="flex flex-wrap items-center justify-between gap-x-2 gap-y-1 lg:contents">
            <div
              class="min-w-0 max-w-full font-mono text-body-strong break-words lg:order-1 lg:w-52 lg:shrink-0"
              :title="item.quotationNumber"
            >
              {{ item.quotationNumber }}
            </div>

            <div class="max-w-full shrink-0 lg:order-3">
              <Badge :variant="item.badgeVariant" v-bind="item.badgeMarker" size="sm" class="max-w-full">
                {{ item.badgeLabel }}
              </Badge>
            </div>
          </div>

          <div class="min-w-0 lg:order-2 lg:flex-1">
            <div class="break-words text-body-strong lg:truncate" :title="item.customerName">
              {{ item.customerName }}
            </div>

            <div class="mt-0.5 flex items-start gap-1.5 text-caption text-ink-secondary">
              <span class="flex h-[1lh] shrink-0 items-center">
                <Lucide icon="MapPin" class="size-icon-xs text-ink-tertiary" aria-hidden="true" />
              </span>
              <span v-if="item.locationText" class="break-words lg:truncate" :title="item.locationText">
                {{ item.locationText }}
              </span>
              <span v-else class="break-words italic text-ink-tertiary lg:truncate">
                Titik serah terima belum diisi
              </span>
            </div>
          </div>

          <div class="num-sm whitespace-nowrap lg:order-4 lg:w-36 lg:shrink-0 lg:text-right">
            {{ item.dppText }}
          </div>
        </div>

        <Lucide icon="ChevronRight" class="h-4 w-4 shrink-0 text-ink-tertiary" aria-hidden="true" />
      </RouterLink>
    </div>
  </CardSection>
</template>

<script setup lang="ts">
import { computed } from "vue";
import { RouterLink } from "vue-router";

import Lucide, { type Icon } from "@/components/Base/Lucide/Lucide.vue";
import Badge from "@/components/SystemDesign/Data/Badge.vue";
import type { BadgeVariant } from "@/components/SystemDesign/Data/badge";
import CardSection from "@/components/SystemDesign/Page/CardSection.vue";
import { formatCurrency, formatDate } from "@/utils/format";
import type { MarketingActionItem } from "@/types";
import {
  QUOTATION_PERIOD_EXPIRED_LABEL,
  QUOTATION_STATUS,
  quotationDisplayStatusBadgeVariant,
  quotationStatusLabel,
  quotationStatusMarker,
} from "../../Quotation/status";
import { formatRelativeTime } from "../relativeTime";

interface ReasonBadgePresentation {
  label: string;
  variant: BadgeVariant;
  marker: { icon?: Icon; dot?: boolean };
}

interface ActionItemPresentation {
  quotationId: number;
  quotationNumber: string;
  customerName: string;
  locationText: string;
  dppText: string;
  badgeLabel: string;
  badgeVariant: BadgeVariant;
  badgeMarker: { icon?: Icon; dot?: boolean };
}

const MAX_ACTION_ITEMS = 6;

const props = defineProps<{ items: MarketingActionItem[] }>();

const visibleItems = computed(() => props.items.slice(0, MAX_ACTION_ITEMS));

const presentedItems = computed<ActionItemPresentation[]>(() => visibleItems.value.map(presentActionItem));

function presentActionItem(item: MarketingActionItem): ActionItemPresentation {
  const badge = buildReasonBadge(item);

  return {
    quotationId: item.quotation_id,
    quotationNumber: item.nomor_penawaran?.trim() || `#${item.quotation_id}`,
    customerName: item.customer_name?.trim() || "-",
    locationText: item.keterangan?.trim() || "",
    dppText: formatCurrency(item.dpp),
    badgeLabel: badge.label,
    badgeVariant: badge.variant,
    badgeMarker: badge.marker,
  };
}

function buildReasonBadge(item: MarketingActionItem): ReasonBadgePresentation {
  if (item.reason === "expiring") {
    const label =
      item.days_left === 0
        ? `${QUOTATION_PERIOD_EXPIRED_LABEL} hari ini`
        : typeof item.days_left === "number" && item.days_left > 0
          ? `${QUOTATION_PERIOD_EXPIRED_LABEL} ${item.days_left} hari lagi`
          : QUOTATION_PERIOD_EXPIRED_LABEL;

    return { label, variant: "soft-danger", marker: { icon: "Clock" } };
  }

  if (item.reason === "rejected") {
    const statusLabel = quotationStatusLabel(QUOTATION_STATUS.Rejected);
    const relativeTime = item.occurred_at ? formatRelativeTime(item.occurred_at) : "";
    const label = relativeTime && relativeTime !== "-" ? `${statusLabel} · ${relativeTime}` : statusLabel;

    return { label, variant: "soft-warning", marker: quotationStatusMarker(QUOTATION_STATUS.Rejected) };
  }

  const statusLabel = quotationStatusLabel(QUOTATION_STATUS.Draft);
  const validUntil = item.sampai_dengan ? formatDate(item.sampai_dengan) : "";
  const label = validUntil && validUntil !== "-" ? `${statusLabel} · berlaku s/d ${validUntil}` : statusLabel;

  return {
    label,
    variant: quotationDisplayStatusBadgeVariant(QUOTATION_STATUS.Draft),
    marker: quotationStatusMarker(QUOTATION_STATUS.Draft),
  };
}
</script>
