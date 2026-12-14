<script setup lang="ts">
import { computed } from "vue";
import Lucide from "@/components/Base/Lucide";
import Popover from "@/components/Base/Headless/Popover";
import { useSystemNotificationStore, type SystemNotificationTone } from "@/stores/systemNotification";

const store = useSystemNotificationStore();

const badgeLabel = computed(() => (store.unreadCount > 9 ? "9+" : String(store.unreadCount)));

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
  <Popover>
    <Popover.Button
      type="button"
      class="relative flex h-9 w-9 items-center justify-center rounded-full text-ink-secondary transition hover:bg-muted hover:text-ink"
      :aria-label="store.unreadCount ? `Notifikasi, ${store.unreadCount} belum dibaca` : 'Notifikasi'"
    >
      <Lucide icon="Bell" class="h-5 w-5" />
      <span
        v-if="store.unreadCount"
        class="absolute -right-0.5 -top-0.5 flex h-4 min-w-4 items-center justify-center rounded-full bg-danger px-1 text-[10px] font-semibold leading-none text-ink-on-solid ring-2 ring-canvas"
      >
        {{ badgeLabel }}
      </span>
    </Popover.Button>

    <Popover.Panel placement="bottom-end" class="w-80 p-0">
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

      <ul v-else class="max-h-96 divide-y divide-line overflow-y-auto">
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
    </Popover.Panel>
  </Popover>
</template>
