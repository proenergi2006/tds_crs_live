<template>
  <div
    role="region"
    aria-label="Pilihan DO"
    class="sticky bottom-0 z-header flex flex-wrap items-center justify-between gap-3 rounded-xl border border-line bg-surface px-4 py-3 shadow-md"
  >
    <div class="flex min-w-0 flex-wrap items-center gap-x-3 gap-y-1" aria-live="polite">
      <span class="text-body-strong">{{ count }} DO dipilih</span>
      <span class="text-caption">{{ context }}</span>
    </div>

    <div class="flex flex-wrap items-center gap-2">
      <Button type="button" variant="outline-secondary" size="sm" @click="emit('clear')">Batal pilih</Button>
      <Button type="button" variant="outline-secondary" size="sm" @click="emit('issue', 'single')">
        Terbitkan per DO
      </Button>
      <Tippy as="span" :content="groupBlockedReason" :disable="canIssueGroup">
        <Button type="button" variant="primary" size="sm" :disabled="!canIssueGroup" @click="emit('issue', 'group')">
          Terbitkan sebagai kelompok
        </Button>
      </Tippy>
    </div>
  </div>
</template>

<script setup lang="ts">
import Button from "@/components/Base/Button";
import Tippy from "@/components/Base/Tippy";
import type { IssueMode } from "../types";

defineProps<{ count: number; context: string; canIssueGroup: boolean; groupBlockedReason: string }>();

const emit = defineEmits<{ (e: "clear"): void; (e: "issue", mode: IssueMode): void }>();
</script>
