import { computed, ref } from "vue";
import type { ComputedRef, Ref } from "vue";

export type SortDirection = "asc" | "desc";

interface UseDataTableSortOptions<K extends string> {
  defaultKey?: K | null;
  defaultDirection?: SortDirection;
}

interface UseDataTableSortReturn<K extends string> {
  sortKey: Ref<K | null>;
  direction: Ref<SortDirection>;
  toggle: (key: K) => void;
  isActive: (key: K) => boolean;
  params: ComputedRef<{ sort?: K; direction?: SortDirection }>;
}

export function useDataTableSort<K extends string>(
  options: UseDataTableSortOptions<K> = {},
): UseDataTableSortReturn<K> {
  const defaultKey = options.defaultKey ?? null;
  const defaultDirection = options.defaultDirection ?? "asc";

  const sortKey = ref(defaultKey) as Ref<K | null>;
  const direction = ref<SortDirection>(defaultDirection);

  const params = computed<{ sort?: K; direction?: SortDirection }>(() =>
    sortKey.value ? { sort: sortKey.value, direction: direction.value } : {},
  );

  function toggle(key: K) {
    if (sortKey.value !== key) {
      sortKey.value = key;
      direction.value = "asc";
      return;
    }

    if (direction.value === "asc") {
      direction.value = "desc";
      return;
    }

    sortKey.value = defaultKey;
    direction.value = defaultDirection;
  }

  function isActive(key: K) {
    return sortKey.value === key;
  }

  return { sortKey, direction, toggle, isActive, params };
}
