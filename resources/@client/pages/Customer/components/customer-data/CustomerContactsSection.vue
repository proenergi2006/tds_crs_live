<template>
  <CardSection title="Penanggung jawab" collapsible>
    <template #meta>
      <span class="text-caption">{{ contacts.length }} kontak</span>
    </template>

    <template v-if="!readonly" #action>
      <Button
        size="sm"
        variant="outline-primary"
        class="inline-flex max-md:min-h-11 items-center gap-1"
        @click.stop="emit('create')"
      >
        <Lucide icon="Plus" class="h-4 w-4" />
        Tambah
      </Button>
    </template>

    <div v-if="loading" class="flex min-h-[80px] items-center justify-center gap-3 text-ink-secondary">
      <Lucide icon="Loader2" class="h-5 w-5 animate-spin" />
      <span class="text-body">Memuat kontak...</span>
    </div>

    <div
      v-else-if="contacts.length === 0"
      class="flex flex-col items-center gap-2 rounded-lg border border-dashed border-line-strong bg-subtle px-4 py-[18px] text-center"
    >
      <Lucide icon="Inbox" class="h-6 w-6 text-ink-tertiary" />
      <div class="text-body">Belum ada kontak yang ditambahkan.</div>
    </div>

    <div v-else class="divide-y divide-line rounded-lg border border-line">
      <div v-for="c in contacts" :key="c.id" class="flex items-start justify-between gap-2 px-3 py-2">
        <div class="min-w-0">
          <div class="text-body-strong">
            {{ c.full_name }}
            <span v-if="c.position" class="text-caption text-ink-tertiary">({{ c.position }})</span>
          </div>
          <div v-if="c.phone" class="text-caption">Telp {{ formatOfficePhone(c.phone) }}</div>
          <div v-if="c.mobile" class="text-caption">Ponsel {{ groupMobileDigits(c.mobile) }}</div>
          <div v-if="c.email" class="break-all text-caption">{{ c.email }}</div>
        </div>
        <Button
          v-if="!readonly"
          size="sm"
          variant="soft-warning"
          title="Edit kontak"
          aria-label="Edit kontak"
          class="!h-11 !w-11 shrink-0 !p-0 !shadow-none md:!h-8 md:!w-8"
          @click="emit('edit', c)"
        >
          <Lucide icon="Edit" class="h-4 w-4" />
        </Button>
      </div>
    </div>
  </CardSection>
</template>

<script setup lang="ts">
import Button from "@/components/Base/Button";
import Lucide from "@/components/Base/Lucide";
import CardSection from "@/components/SystemDesign/Page/CardSection.vue";

import { formatOfficePhone, groupMobileDigits } from "../../composables/useCustomerContacts";
import type { CustomerContactRecord } from "../../types";

defineProps<{ contacts: CustomerContactRecord[]; loading: boolean; readonly: boolean }>();

const emit = defineEmits<{ (e: "create"): void; (e: "edit", contact: CustomerContactRecord): void }>();
</script>
