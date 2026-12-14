<script setup lang="ts">
import { computed } from "vue";
import Lucide from "@/components/Base/Lucide";
import Popover from "@/components/Base/Headless/Popover";
import NotificationList from "@/components/SystemDesign/NotificationList.vue";
import { useSystemNotificationStore } from "@/stores/systemNotification";

const store = useSystemNotificationStore();

const badgeLabel = computed(() => (store.unreadCount > 9 ? "9+" : String(store.unreadCount)));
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
      <NotificationList />
    </Popover.Panel>
  </Popover>
</template>
