<template>
  <Dialog :open="open" :size="dialogSize" @close="handleClose">
    <Dialog.Panel :class="['overflow-hidden p-0', sizeClass]">
      <Dialog.Title class="px-6 py-5 border-line border-b">
        <div>
          <h2 class="text-section-title">
            {{ title }}
          </h2>

          <p v-if="description" class="mt-1 text-body">
            {{ description }}
          </p>
        </div>
        <div class="top-0 right-0 absolute mt-5 mr-6">
          <button type="button" class="hover:bg-muted p-1 rounded-lg text-ink-tertiary hover:text-ink-secondary transition"
            @click="handleClose">
            <Lucide icon="X" class="w-5 h-5" />
          </button>
        </div>
      </Dialog.Title>

      <Dialog.Description class="px-6 py-5 max-h-[70vh] overflow-y-auto">
        <div v-if="error" class="bg-danger-subtle mb-4 px-4 py-3 border border-danger-border rounded-lg text-body !text-danger-text">
          {{ error }}
        </div>

        <slot />
      </Dialog.Description>

      <Dialog.Footer class="flex items-center gap-2 px-6 py-4 border-line border-t">
        <div v-if="isBlocked" class="flex flex-1 items-center gap-1.5 min-w-0 text-caption text-left" aria-live="polite">
          <Lucide icon="Info" class="w-4 h-4 text-ink-tertiary shrink-0" />
          <span class="truncate">{{ submitBlockers[0] }}</span>
          <Tippy v-if="submitBlockers.length > 1" :content="blockerTooltip" as="span"
            class="inline-flex text-ink-tertiary hover:text-ink-secondary cursor-help shrink-0">
            <Lucide icon="HelpCircle" class="w-4 h-4" />
          </Tippy>
        </div>
        <div v-else class="flex-1" />

        <Button type="button" variant="outline-secondary" class="inline-flex items-center gap-2"
          :disabled="loading" @click="handleClose">
          <Lucide icon="X" class="w-4 h-4" />
          {{ cancelText }}
        </Button>

        <Button type="button" variant="primary" class="inline-flex items-center gap-2"
          :disabled="loading || submitDisabled || isBlocked"
          @click="$emit('submit')">
          <Lucide v-if="loading" icon="Loader2" class="w-4 h-4 animate-spin" />
          <Lucide v-else :icon="submitIcon" class="w-4 h-4" />
          {{ submitText }}
        </Button>
      </Dialog.Footer>
    </Dialog.Panel>
  </Dialog>
</template>

<script setup lang="ts">
import { computed } from 'vue';

import Button from '@/components/Base/Button';
import Lucide from '@/components/Base/Lucide';
import Tippy from '@/components/Base/Tippy';
import { Dialog } from '@/components/Base/Headless';
import { Icon } from '@/components/Base/Lucide/Lucide.vue';

type ModalSize = 'sm' | 'md' | 'lg' | 'xl' | 'xxl';

const props = withDefaults(
  defineProps<{
    open: boolean;
    title: string;
    description?: string;
    loading?: boolean;
    error?: string | null;
    size?: ModalSize;
    submitText?: string;
    cancelText?: string;
    submitIcon?: Icon;
    closeOnLoading?: boolean;
    submitDisabled?: boolean;
    submitBlockers?: string[];
  }>(),
  {
    loading: false,
    error: null,
    size: 'md',
    submitText: 'Simpan',
    cancelText: 'Batal',
    submitIcon: 'Save',
    closeOnLoading: false,
    submitDisabled: false,
    submitBlockers: () => [],
  },
);

const emit = defineEmits<{
  (e: 'close'): void;
  (e: 'submit'): void;
}>();

const sizeClass = computed(() => {
  return {
    sm: 'sm:w-[420px]',
    md: 'sm:w-[560px]',
    lg: 'sm:w-[90%] lg:w-[760px]',
    xl: 'sm:w-[90%] lg:w-[960px]',
    xxl: 'sm:w-[90%] lg:w-[1260px]',
  }[props.size];
});

const dialogSize = computed(() => (props.size === 'xxl' ? 'xl' : props.size));

const isBlocked = computed(() => props.submitBlockers.length > 0);

const blockerTooltip = computed(() => props.submitBlockers.map(reason => `• ${reason}`).join('\n'));

function handleClose() {
  if (props.loading && !props.closeOnLoading) return;

  emit('close');
}
</script>
