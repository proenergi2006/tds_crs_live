import {
  computed,
  onBeforeUnmount,
  onMounted,
  ref,
  watch,
  type ComponentPublicInstance,
  type ComputedRef,
  type Ref,
} from "vue";
import { type Icon } from "@/components/Base/Lucide/Lucide.vue";

export type SelectOptionValue = string | number;

export interface SelectOption<T extends SelectOptionValue = SelectOptionValue> {
  value: T;
  label: string;
  description?: string;
  keywords?: string;
  disabled?: boolean;
  icon?: Icon;
}

export type SelectModelValue = SelectOptionValue | SelectOptionValue[] | null | undefined;

export function resolveElement(target: HTMLElement | ComponentPublicInstance | null): HTMLElement | null {
  if (!target) return null;

  return (target as ComponentPublicInstance).$el ?? (target as HTMLElement);
}

export function useTriggerWidth(triggerElRef: Ref<HTMLElement | null>): {
  panelWidth: ComputedRef<string | undefined>;
} {
  const widthPx = ref(0);
  let observer: ResizeObserver | null = null;

  const measure = () => {
    const el = triggerElRef.value;
    if (!el) return;

    widthPx.value = Math.round(el.getBoundingClientRect().width);
  };

  onMounted(() => {
    measure();

    if (typeof ResizeObserver !== "undefined") {
      observer = new ResizeObserver(measure);
      if (triggerElRef.value) observer.observe(triggerElRef.value);
    }
  });

  watch(triggerElRef, (el, prev) => {
    if (prev) observer?.unobserve(prev);
    if (el) observer?.observe(el);
    measure();
  });

  onBeforeUnmount(() => observer?.disconnect());

  const panelWidth = computed(() => (widthPx.value > 0 ? `${widthPx.value}px` : undefined));

  return { panelWidth };
}

export function normalizeArrayValues(value: SelectModelValue): SelectOptionValue[] {
  if (Array.isArray(value)) return value;
  if (value === null || value === undefined || value === "") return [];

  return [value];
}

export function isValueEmpty(value: SelectModelValue, multiple: boolean): boolean {
  if (multiple) return normalizeArrayValues(value).length === 0;

  return value === null || value === undefined || value === "";
}
