<template>
  <CardSection title="Ringkasan PO Customer">
    <dl class="grid grid-cols-2 gap-4 sm:grid-cols-4">
      <div v-for="cell in metaCells" :key="cell.key" class="min-w-0">
        <dt class="text-overline">{{ cell.label }}</dt>
        <dd class="mt-0.5 min-w-0">
          <a
            v-if="cell.href"
            :href="cell.href"
            target="_blank"
            rel="noopener"
            class="inline-flex max-w-full items-center gap-1.5 text-body-strong !text-primary-text hover:underline"
          >
            <Lucide icon="Paperclip" class="h-3.5 w-3.5 shrink-0" />
            <span class="truncate">{{ cell.value }}</span>
          </a>
          <span v-else class="text-body-strong" :class="cell.muted ? '!font-normal !text-ink-tertiary' : ''">
            {{ cell.value }}
          </span>
        </dd>
      </div>
    </dl>

    <template v-if="steps.length > 0" #footer>
      <ol ref="listEl" class="flex w-full items-center overflow-x-auto py-1" aria-label="Tahapan PO Customer">
        <template v-for="(step, index) in steps" :key="step.key">
          <li class="shrink-0">
            <span
              class="inline-flex items-center gap-1.5 whitespace-nowrap rounded-full py-1 pl-1 pr-2.5 text-caption"
              :class="[PILL_CLASS[step.state], step.state === 'todo' ? '' : 'font-semibold']"
              :title="stepDetail(step)"
              :aria-current="step.state === 'current' ? 'step' : undefined"
            >
              <span
                class="flex h-[18px] w-[18px] items-center justify-center rounded-full num-micro"
                :class="DOT_CLASS[step.state]"
              >
                <Lucide v-if="step.state === 'done'" icon="Check" class="h-3 w-3" />
                <template v-else>{{ index + 1 }}</template>
              </span>
              {{ step.label }}
            </span>
          </li>
          <li
            v-if="index < steps.length - 1"
            aria-hidden="true"
            role="presentation"
            class="mx-1 h-0.5 min-w-3.5 flex-1 rounded"
            :class="step.state === 'done' ? 'bg-success' : 'bg-line'"
          ></li>
        </template>
      </ol>
    </template>
  </CardSection>
</template>

<script setup lang="ts">
import { computed, nextTick, onMounted, ref, watch } from "vue";

import Lucide from "@/components/Base/Lucide";
import CardSection from "@/components/SystemDesign/Page/CardSection.vue";
import { formatDate } from "@/utils/format";
import type { PoCustomerDetail, PoCustomerProgressStep } from "@/types";

const props = defineProps<{ poCustomer: PoCustomerDetail }>();

const PILL_CLASS: Record<PoCustomerProgressStep["state"], string> = {
  done: "bg-success-subtle border border-success-border !text-success-text",
  current: "bg-primary !text-ink-on-solid",
  todo: "bg-subtle border border-line !text-ink-tertiary",
};

const DOT_CLASS: Record<PoCustomerProgressStep["state"], string> = {
  done: "bg-success text-ink-on-solid",
  current: "bg-surface text-primary-text",
  todo: "bg-muted text-ink-tertiary",
};

const listEl = ref<HTMLOListElement | null>(null);

const steps = computed<PoCustomerProgressStep[]>(() => props.poCustomer.progress.steps);

const metaCells = computed<{ key: string; label: string; value: string; href?: string; muted?: boolean }[]>(() => {
  const order = props.poCustomer;
  const paymentLabel = order.payment_type_label ?? order.payment_type;
  const payment =
    paymentLabel && order.payment_type === "CREDIT" && order.payment_term_days
      ? `${paymentLabel} · ${order.payment_term_days} hari`
      : paymentLabel;

  const file: { key: string; label: string; value: string; href?: string; muted?: boolean } = {
    key: "file",
    label: "File PO customer",
    value: "Belum diunggah",
    muted: true,
  };

  if (order.customer_po_file_path) {
    file.value = order.customer_po_file_name || "Lihat file";
    file.href = `/storage/${order.customer_po_file_path}`;
    file.muted = false;
  }

  return [
    {
      key: "date",
      label: "Tanggal PO customer",
      value: order.customer_po_date ? formatDate(order.customer_po_date) : "-",
    },
    { key: "method", label: "Metode kirim", value: order.quotation?.metode || "-" },
    { key: "payment", label: "Pembayaran", value: payment || "-" },
    file,
  ];
});

watch(steps, scrollActiveIntoView);

onMounted(scrollActiveIntoView);

function stepDetail(step: PoCustomerProgressStep): string {
  if (step.detail) return step.detail;

  return step.state === "current" ? "Belum tersedia" : "Belum dimulai";
}

function scrollActiveIntoView(): void {
  nextTick(() => {
    const list = listEl.value;
    const pill = list?.querySelector<HTMLElement>('[aria-current="step"]');
    if (!list || !pill || list.scrollWidth <= list.clientWidth) return;

    const offsetLeft = pill.getBoundingClientRect().left - list.getBoundingClientRect().left + list.scrollLeft;
    list.scrollLeft = offsetLeft - (list.clientWidth - pill.offsetWidth) / 2;
  });
}
</script>
