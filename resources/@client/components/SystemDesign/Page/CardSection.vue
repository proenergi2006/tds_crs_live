<template>
  <section
    class="bg-surface border border-line rounded-lg overflow-hidden shadow-sm max-md:rounded-sm max-md:shadow-none"
  >
    <div
      v-if="hasHeader"
      class="bg-surface px-4 pt-4 flex justify-between gap-3"
      :class="[
        hasSubline ? 'items-start' : 'items-center',
        flush ? 'pb-3 border-b border-line' : collapsible && !isOpen ? 'pb-4' : 'pb-0',
        collapsible ? 'cursor-pointer select-none' : '',
      ]"
      @click="collapsible && (isOpen = !isOpen)"
    >
      <div class="min-w-0 space-y-1">
        <h2 v-if="title" class="text-card-title">{{ title }}</h2>
        <p v-if="description" class="text-body !text-ink-secondary">{{ description }}</p>
        <div v-if="$slots.meta" class="flex items-baseline">
          <slot name="meta" />
        </div>
      </div>

      <div class="flex items-center gap-2">
        <div v-if="$slots.action" @click.stop>
          <slot name="action" />
        </div>

        <div v-if="$slots['primary-action'] && !isPhone" @click.stop>
          <slot name="primary-action" />
        </div>

        <Lucide
          v-if="collapsible"
          icon="ChevronDown"
          class="h-4 w-4 shrink-0 text-ink-tertiary transition-transform duration-motion-normal ease-motion-out motion-reduce:transition-none"
          :class="isOpen ? 'rotate-180' : ''"
        />
      </div>
    </div>

    <Transition name="card-collapse">
      <div v-show="!collapsible || isOpen">
        <div :class="collapsible ? 'overflow-hidden' : ''">
          <div :class="[flush ? 'p-0' : 'p-4', contentClass]">
            <slot />
          </div>

          <div v-if="$slots['primary-action'] && isPhone" class="border-t border-line px-4 py-3 [&>*]:w-full">
            <slot name="primary-action" />
          </div>

          <div v-if="$slots.footer" class="border-t border-line bg-subtle/60 px-4 py-2.5">
            <slot name="footer" />
          </div>
        </div>
      </div>
    </Transition>
  </section>
</template>

<script setup lang="ts">
import { computed, ref, useSlots } from "vue";
import { useViewport } from "@/composables/useViewport";
import Lucide from "@/components/Base/Lucide";

const props = withDefaults(
  defineProps<{
    title?: string;
    description?: string;
    flush?: boolean;
    contentClass?: string;
    collapsible?: boolean;
    defaultOpen?: boolean;
    open?: boolean;
  }>(),
  {
    title: "",
    description: "",
    flush: false,
    contentClass: "",
    collapsible: false,
    defaultOpen: true,
    open: undefined,
  },
);

const emit = defineEmits<{ (e: "update:open", value: boolean): void }>();

const { isPhone } = useViewport();

const slots = useSlots();

const hasHeader = computed(
  () =>
    props.title !== "" ||
    Boolean(slots.meta) ||
    Boolean(slots.action) ||
    props.collapsible ||
    Boolean(slots["primary-action"] && !isPhone.value),
);

const hasSubline = computed(() => props.description !== "" || Boolean(slots.meta));

const innerOpen = ref(props.defaultOpen);

const isOpen = computed({
  get: () => props.open ?? innerOpen.value,
  set: (value: boolean) => {
    innerOpen.value = value;
    emit("update:open", value);
  },
});
</script>

<style scoped>
.card-collapse-enter-active {
  display: grid;
  transition:
    grid-template-rows var(--motion-duration-moderate) var(--motion-ease-out),
    opacity var(--motion-duration-normal) var(--motion-ease-out);
}

.card-collapse-leave-active {
  display: grid;
  transition:
    grid-template-rows var(--motion-duration-normal) var(--motion-ease-in),
    opacity var(--motion-duration-fast) var(--motion-ease-in);
}

.card-collapse-enter-from,
.card-collapse-leave-to {
  grid-template-rows: 0fr;
  opacity: 0;
}

.card-collapse-enter-to,
.card-collapse-leave-from {
  grid-template-rows: 1fr;
  opacity: 1;
}

@media (prefers-reduced-motion: reduce) {
  .card-collapse-enter-active,
  .card-collapse-leave-active {
    transition: none;
  }
}
</style>
