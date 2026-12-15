<script setup lang="ts">
import Lucide from "@/components/Base/Lucide";
import { useSystemNotificationStore, type SystemNotificationTone } from "@/stores/systemNotification";

defineProps<{
  listClass?: string;
}>();

const store = useSystemNotificationStore();

const toneIcon: Record<SystemNotificationTone, string> = {
  info: "Info",
  success: "CheckCircle2",
  warning: "AlertTriangle",
  danger: "XCircle",
};

const toneClass: Record<SystemNotificationTone, string> = {
  info: "bg-info-subtle text-info-text",
  success: "bg-success-subtle text-success-text",
  warning: "bg-warning-subtle text-warning-text",
  danger: "bg-danger-subtle text-danger-text",
};
</script>

<template>
  <div class="flex items-center justify-between border-b border-line px-4 py-3">
    <span class="text-body-strong">Notifikasi</span>
    <button
      v-if="store.unreadCount"
      type="button"
      class="text-xs text-primary-text hover:underline"
      @click="store.markAllRead()"
    >
      Tandai semua dibaca
    </button>
  </div>

  <div v-if="!store.items.length" class="flex flex-col items-center gap-2 px-4 py-8 text-center">
    <Lucide icon="BellOff" class="h-6 w-6 text-ink-tertiary" />
    <p class="text-body text-ink-secondary">Belum ada notifikasi</p>
  </div>

  <ul v-else class="divide-y divide-line overflow-y-auto" :class="listClass ?? 'max-h-96'">
    <li v-for="item in store.items" :key="item.id">
      <button
        type="button"
        class="flex w-full items-start gap-3 px-4 py-3 text-left hover:bg-subtle"
        @click="store.markRead(item.id)"
      >
        <span class="mt-0.5 flex h-8 w-8 shrink-0 items-center justify-center rounded-full" :class="toneClass[item.tone]">
          <Lucide :icon="toneIcon[item.tone] as any" class="h-4 w-4" />
        </span>
        <span class="min-w-0 flex-1">
          <span class="block text-body-strong" :class="item.read && '!font-normal'">{{ item.title }}</span>
          <span v-if="item.message" class="block text-body text-ink-secondary">{{ item.message }}</span>
        </span>
        <span v-if="!item.read" class="mt-2 h-2 w-2 shrink-0 rounded-full bg-primary" aria-hidden="true"></span>
      </button>
    </li>
  </ul>
</template>
