<template>
  <div data-identity-banner role="status" class="shrink-0 overflow-hidden">
    <div class="flex items-start gap-3 border-b border-amber-200 bg-amber-50 px-4 py-2.5 md:px-6">
      <span class="impersonation-banner__dot mt-1.5 h-2 w-2 shrink-0 rounded-full bg-amber-500" aria-hidden="true"></span>
      <p class="text-body !text-amber-900">
        Mode impersonate: Anda bertindak sebagai <strong>{{ userName }}</strong>{{ roleSuffix }}. Aksi tercatat atas
        nama {{ userName }}, dan log aktivitas juga mencatat Anda sebagai pelaku impersonate.
      </p>
    </div>
  </div>
</template>

<script setup lang="ts">
import { computed } from "vue";
import { useAuthStore } from "@/stores/auth";

const auth = useAuthStore();

const userName = computed(() => auth.user?.name ?? "");
const roleSuffix = computed(() => (auth.user?.primary_role ? ` (${auth.user.primary_role.name})` : ""));
</script>

<style scoped>
@media (prefers-reduced-motion: no-preference) {
  .impersonation-banner__dot {
    animation: impersonation-pulse 1.8s infinite;
  }
}

@keyframes impersonation-pulse {
  from {
    box-shadow: 0 0 0 0 rgb(245 158 11 / 60%);
  }

  to {
    box-shadow: 0 0 0 8px rgb(245 158 11 / 0%);
  }
}
</style>
