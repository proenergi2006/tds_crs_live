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
      <Lucide
        icon="Bell"
        :class="
          store.unreadCount
            ? 'h-5 w-5 [&>path:first-of-type]:fill-danger/20'
            : 'h-5 w-5 [&>path:first-of-type]:fill-primary-text/20'
        "
      />
      <Transition
        enter-active-class="transition-[transform,opacity] duration-motion-normal ease-[cubic-bezier(0.34,1.56,0.64,1)] motion-reduce:transition-none motion-reduce:duration-0"
        enter-from-class="scale-50 opacity-0"
        enter-to-class="scale-100 opacity-100"
        leave-active-class="transition-[transform,opacity] duration-motion-fast ease-motion-in motion-reduce:transition-none motion-reduce:duration-0"
        leave-from-class="scale-100 opacity-100"
        leave-to-class="scale-75 opacity-0"
      >
        <span
          v-if="store.unreadCount"
          class="absolute -right-0.5 -top-0.5 flex h-4 min-w-4 items-center justify-center rounded-full bg-danger px-1 text-[10px] font-semibold leading-none text-ink-on-solid ring-2 ring-canvas"
        >
          {{ badgeLabel }}
        </span>
      </Transition>
    </Popover.Button>

    <Popover.Panel placement="bottom-end" class="w-80 p-0">
      <NotificationList />
    </Popover.Panel>
  </Popover>
</template>
