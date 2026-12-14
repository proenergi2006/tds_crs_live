<script setup lang="ts">
import { onBeforeUnmount, watch } from "vue";
import { useRoute } from "vue-router";
import NotificationList from "@/components/SystemDesign/NotificationList.vue";
import { useMobileNavStore } from "@/stores/mobileNav";

const nav = useMobileNavStore();
const route = useRoute();

const onKeydown = (event: KeyboardEvent) => {
  if (event.key === "Escape") nav.closeNotifications();
};

watch(
  () => nav.notificationsOpen,
  (open) => {
    if (open) window.addEventListener("keydown", onKeydown);
    else window.removeEventListener("keydown", onKeydown);
  },
);

watch(() => route.fullPath, () => nav.closeNotifications());

onBeforeUnmount(() => window.removeEventListener("keydown", onKeydown));
</script>

<template>
  <Teleport to="body">
    <Transition name="notification-sheet">
      <div v-if="nav.notificationsOpen" class="notification-sheet fixed inset-0 z-modal md:hidden">
        <div class="notification-sheet__scrim absolute inset-0 bg-overlay" @click="nav.closeNotifications()"></div>
        <section
          role="dialog"
          aria-label="Notifikasi"
          class="notification-sheet__panel absolute inset-x-0 bottom-0 flex max-h-[75dvh] flex-col rounded-t-2xl border border-b-0 border-line-strong bg-surface pb-[calc(5.5rem+env(safe-area-inset-bottom))] shadow-lg"
        >
          <div class="mx-auto mt-2 h-1 w-10 shrink-0 rounded-full bg-line-strong" aria-hidden="true"></div>
          <NotificationList list-class="flex-1 min-h-0" />
        </section>
      </div>
    </Transition>
  </Teleport>
</template>
