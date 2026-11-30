<template>
  <RouterView />
  <RouteLoading />
  <LoginTransition />
  <IdentitySwitchOverlay />
  <AppNotification />
  <ConfirmDialog
    :open="auth.sessionExpiredDialog.open"
    :title="auth.sessionExpiredDialog.reason === 'impersonation_expired' ? 'Impersonasi berakhir' : 'Logged out'"
    :description="auth.sessionExpiredDialog.message"
    icon="AlertTriangle"
    icon-class="bg-orange-100 text-orange-500"
    variant="warning"
    confirm-text="OK"
    :show-cancel="false"
    :static-backdrop="true"
    @confirm="auth.confirmSessionExpired()"
  />
</template>


<script setup lang="ts">
import RouteLoading from '@/components/RouteLoading.vue'
import LoginTransition from '@/components/Brand/LoginTransition.vue'
import IdentitySwitchOverlay from '@/components/Impersonation/IdentitySwitchOverlay.vue'
import AppNotification from '@/components/SystemDesign/Notification/AppNotification.vue'
import ConfirmDialog from '@/components/SystemDesign/Dialog/ConfirmDialog.vue'
import { useAuthStore } from '@/stores/auth'

const auth = useAuthStore()
</script>
