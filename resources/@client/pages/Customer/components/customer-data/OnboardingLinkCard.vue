<template>
  <div class="flex items-center justify-between gap-2 rounded-lg border border-line bg-surface px-3 py-2 shadow-sm">
    <div class="min-w-0">
      <div class="text-body-strong">Formulir onboarding</div>
      <div class="truncate text-caption text-ink-tertiary">Tautan publik untuk customer</div>
    </div>

    <div v-if="canGenerateLink" class="flex shrink-0 items-center gap-1.5">
      <template v-if="hasActiveToken">
        <Button
          size="sm"
          variant="outline-primary"
          class="inline-flex max-md:min-h-11 items-center gap-1"
          @click="visitLink"
        >
          <Lucide icon="ExternalLink" class="h-4 w-4" />
          Kunjungan
        </Button>
        <Button
          size="sm"
          variant="outline-secondary"
          title="Salin tautan"
          aria-label="Salin tautan"
          class="!h-11 !w-11 !p-0 md:!h-8 md:!w-8"
          @click="copyActiveLink"
        >
          <Lucide icon="Copy" class="h-4 w-4" />
        </Button>
      </template>

      <Button
        v-else
        size="sm"
        variant="outline-primary"
        class="inline-flex max-md:min-h-11 items-center gap-1"
        :disabled="generatingLink"
        @click="generateLink"
      >
        <Lucide v-if="generatingLink" icon="Loader2" class="h-4 w-4 animate-spin" />
        <Lucide v-else icon="Link" class="h-4 w-4" />
        Buat tautan
      </Button>
    </div>

    <ConfirmDialog
      :open="linkResultOpen"
      :title="linkResultTitle"
      :description="linkResultDescription"
      confirm-text="Salin Tautan"
      cancel-text="Tutup"
      icon="Link"
      icon-class="bg-primary-subtle text-primary-text"
      variant="primary"
      @close="closeLinkResult"
      @confirm="copyLinkResult"
    >
      <div class="mb-1 text-caption">Token</div>
      <div class="break-all rounded-lg bg-subtle p-3 font-mono text-sm text-ink-secondary">
        {{ linkResult.token }}
      </div>
      <div class="mb-1 mt-3 text-caption">Tautan Onboarding</div>
      <div class="break-all rounded-lg bg-subtle p-3 font-mono text-sm text-ink-secondary">
        {{ linkResult.link }}
      </div>
      <div class="mt-2 text-caption text-ink-tertiary">Berlaku sampai {{ formatExpiresAt(linkResult.expiresAt) }}</div>
    </ConfirmDialog>
  </div>
</template>

<script setup lang="ts">
import { computed, reactive, ref, watch } from "vue";
import axios from "axios";

import Button from "@/components/Base/Button";
import Lucide from "@/components/Base/Lucide";
import ConfirmDialog from "@/components/SystemDesign/Dialog/ConfirmDialog.vue";
import { useNotification } from "@/components/SystemDesign/Notification/useNotification";
import { useAuthStore } from "@/stores/auth";
import { copyToClipboard } from "@/utils/clipboard";
import type { ApiResponse, CustomerOnboardingLink } from "@/types";

const props = defineProps<{ idCustomer: number; customer: any; readonly: boolean }>();

const auth = useAuthStore();
const { success, error: notifyError } = useNotification();

const generatingLink = ref(false);
const linkResultOpen = ref(false);
const linkResult = reactive({ token: "", link: "", expiresAt: "", alreadyExists: false });
const activeToken = ref(props.customer?.onboarding_token ?? "");
const activeTokenExpiresAt = ref(props.customer?.token_expired_at ?? "");

watch(
  () => [props.customer?.onboarding_token, props.customer?.token_expired_at] as const,
  ([token, expiresAt]) => {
    if (token !== undefined) activeToken.value = token ?? "";
    if (expiresAt !== undefined) activeTokenExpiresAt.value = expiresAt ?? "";
  },
);

const canGenerateLink = computed(
  () =>
    auth.can("customer.manage") &&
    (auth.can("customer.viewAny") || Number(props.customer?.id_user) === Number(auth.user?.id)),
);

const hasActiveToken = computed(() => {
  if (!activeToken.value) return false;
  if (!activeTokenExpiresAt.value) return true;
  return new Date(activeTokenExpiresAt.value) > new Date();
});

const activeLink = computed(() =>
  activeToken.value ? `${window.location.origin}/customer-onboarding/${activeToken.value}` : "",
);

const linkResultTitle = computed(() => (linkResult.alreadyExists ? "Tautan Sudah Ada" : "Tautan Dibuat"));
const linkResultDescription = computed(() =>
  linkResult.alreadyExists
    ? "Tautan onboarding untuk customer ini masih aktif dan belum kedaluwarsa."
    : "Tautan onboarding baru berhasil dibuat untuk customer ini.",
);

function formatExpiresAt(value: string): string {
  if (!value) return "-";
  try {
    return new Date(value).toLocaleString("id-ID", {
      day: "2-digit",
      month: "short",
      year: "numeric",
      hour: "2-digit",
      minute: "2-digit",
    });
  } catch {
    return value;
  }
}

async function generateLink(): Promise<void> {
  if (props.readonly || generatingLink.value) return;

  generatingLink.value = true;
  try {
    const { data } = await axios.post<ApiResponse<CustomerOnboardingLink>>(
      `/api/customers/${props.idCustomer}/onboarding-link`,
    );
    const result = data.data;
    linkResult.token = result?.token ?? "-";
    linkResult.link = result?.link ?? "";
    linkResult.expiresAt = result?.expires_at ?? "";
    linkResult.alreadyExists = !!result?.already_exists;
    linkResultOpen.value = true;
    activeToken.value = result?.token ?? "";
    activeTokenExpiresAt.value = result?.expires_at ?? "";
  } catch (e: any) {
    notifyError("Gagal", e.response?.data?.message ?? "Gagal membuat tautan onboarding.");
  } finally {
    generatingLink.value = false;
  }
}

function visitLink(): void {
  if (!activeLink.value) return;
  window.open(activeLink.value, "_blank");
}

async function copyActiveLink(): Promise<void> {
  const copied = await copyToClipboard(activeLink.value);
  if (copied) {
    success("Tautan disalin", "Tautan onboarding berhasil disalin ke clipboard.");
  } else {
    notifyError("Gagal menyalin", "Tautan tidak berhasil disalin otomatis. Silakan salin manual.");
  }
}

async function copyLinkResult(): Promise<void> {
  const copied = await copyToClipboard(linkResult.link);
  if (copied) {
    linkResultOpen.value = false;
    success("Tautan disalin", "Tautan onboarding berhasil disalin ke clipboard.");
  } else {
    notifyError("Gagal menyalin", "Tautan tidak berhasil disalin otomatis. Silakan salin manual dari kotak di atas.");
  }
}

function closeLinkResult(): void {
  linkResultOpen.value = false;
}
</script>
