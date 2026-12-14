<script setup lang="ts">
import { computed } from "vue";
import { formatRatio } from "../tokenColors";
import type { PairResult, PairStatus } from "../tokenColors";

const props = defineProps<{ results: PairResult[] }>();

const reasons = computed(() => [
  ...new Set(props.results.map((result) => result.reason).filter((reason): reason is string => Boolean(reason))),
]);

const statusClass: Record<PairStatus, string> = {
  ok: "text-success-text",
  fail: "text-danger-text",
  exception: "text-warning-text",
};

function statusLabel(result: PairResult): string {
  if (result.status === "ok") return "lolos";
  if (result.status === "exception") return "pengecualian";

  return `di bawah ${formatRatio(result.min)}`;
}
</script>

<template>
  <ul v-if="results.length" class="mt-2 space-y-0.5">
    <li v-for="result in results" :key="result.againstName" class="flex items-baseline gap-2">
      <span class="min-w-0 flex-1 truncate text-caption">di atas {{ result.againstName }}</span>
      <span class="num-micro text-ink-secondary">{{ result.ratio === null ? "-" : formatRatio(result.ratio) }}:1</span>
      <span :class="['w-24 text-right text-caption', statusClass[result.status]]">
        {{ statusLabel(result) }}
      </span>
    </li>
    <li v-for="reason in reasons" :key="reason">
      <p class="text-caption">{{ reason }}</p>
    </li>
  </ul>
</template>
