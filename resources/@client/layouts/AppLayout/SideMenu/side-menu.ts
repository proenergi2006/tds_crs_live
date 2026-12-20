import { nextTick, onBeforeUnmount, onMounted, ref, watch, type Ref, type WatchSource } from "vue";
import { type NavItem, type NavSection, type VisibleNavSection } from "@/stores/menu";

export interface ActivePath {
  itemKey?: string;
}

export interface NavSearchEntry {
  pageName: string;
  title: string;
  sectionKey: string;
  sectionTitle: string;
  parentTitle?: string;
  parentKey?: string;
}

export interface RailEntry {
  item: NavItem;
  sectionKey: string;
  sectionTitle: string;
}

export interface MenuBadgeCounts {
  total: number;
  breakdown: Record<string, number>;
}

export const isNodeCurrent = (node: { pageName?: string; activePageNames?: string[] }, routeName: string): boolean =>
  node.pageName === routeName || !!node.activePageNames?.includes(routeName);

export const itemContainsCurrent = (item: NavItem, routeName: string): boolean =>
  !!item.children?.some((child) => isNodeCurrent(child, routeName));

export const navItemKey = (sectionKey: string, item: Pick<NavItem, "pageName" | "title">): string =>
  `${sectionKey}/${item.pageName ?? item.title}`;

export const resolveActivePath = (sections: NavSection[], routeName: string): ActivePath | null => {
  for (const section of sections) {
    for (const item of section.items) {
      if (itemContainsCurrent(item, routeName)) {
        return { itemKey: navItemKey(section.key, item) };
      }

      if (isNodeCurrent(item, routeName)) {
        return { itemKey: item.children?.length ? navItemKey(section.key, item) : undefined };
      }
    }
  }

  return null;
};

export const buildRailEntries = (sections: NavSection[]): RailEntry[] =>
  sections.flatMap((section) =>
    section.items.map((item) => ({ item, sectionKey: section.key, sectionTitle: section.title })),
  );

export const unionKeys = (current: Set<string>, keys: Array<string | undefined>): Set<string> => {
  const next = new Set(current);

  keys.forEach((key) => {
    if (key !== undefined) next.add(key);
  });

  return next;
};

export const toggleKey = (current: Set<string>, key: string): Set<string> => {
  const next = new Set(current);

  if (next.has(key)) next.delete(key);
  else next.add(key);

  return next;
};

export const buildSearchIndex = (sections: NavSection[]): NavSearchEntry[] => {
  const entries: NavSearchEntry[] = [];

  sections.forEach((section) => {
    section.items.forEach((item) => {
      if (item.pageName) {
        entries.push({
          pageName: item.pageName,
          title: item.title,
          sectionKey: section.key,
          sectionTitle: section.title,
        });
      }

      item.children?.forEach((child) => {
        entries.push({
          pageName: child.pageName,
          title: child.title,
          sectionKey: section.key,
          sectionTitle: section.title,
          parentTitle: item.title,
          parentKey: navItemKey(section.key, item),
        });
      });
    });
  });

  return entries;
};

export const tokenizeQuery = (query: string): string[] => query.trim().toLowerCase().split(/\s+/).filter(Boolean);

const matchesAllTokens = (parts: Array<string | undefined>, tokens: string[]): boolean => {
  const haystack = parts.filter(Boolean).join(" ").toLowerCase();

  return tokens.every((token) => haystack.includes(token));
};

export const searchEntries = (index: NavSearchEntry[], query: string): NavSearchEntry[] => {
  const tokens = tokenizeQuery(query);

  if (!tokens.length) return [];

  return index.filter((entry) => matchesAllTokens([entry.sectionTitle, entry.parentTitle, entry.title], tokens));
};

export const filterSectionsByQuery = (sections: VisibleNavSection[], query: string): VisibleNavSection[] => {
  const tokens = tokenizeQuery(query);

  if (!tokens.length) return sections;

  const result: VisibleNavSection[] = [];

  sections.forEach((section) => {
    const items: NavItem[] = [];

    section.items.forEach((item) => {
      const selfMatches = !!item.pageName && matchesAllTokens([section.title, item.title], tokens);
      const children = (item.children ?? []).filter((child) =>
        matchesAllTokens([section.title, item.title, child.title], tokens),
      );

      if (!selfMatches && !children.length) return;

      const { children: _children, ...fields } = item;
      const kept: NavItem = { ...fields };

      if (children.length) kept.children = children;

      items.push(kept);
    });

    if (items.length) result.push({ ...section, items });
  });

  return result;
};

export const getMenuBadge = (badgeKey: string | undefined, counts: MenuBadgeCounts): number => {
  if (!badgeKey) return 0;

  return counts.breakdown[badgeKey] ?? 0;
};

const SIDE_MENU_ACCORDION_MS = 220;
const SIDE_MENU_EASING = "cubic-bezier(0.22, 1, 0.36, 1)";
const PILL_TRANSITION_MS = 260;

const prefersReducedMotion = (): boolean =>
  typeof window !== "undefined" && window.matchMedia("(prefers-reduced-motion: reduce)").matches;

const animateDrawer = (el: Element, direction: "enter" | "leave", done: () => void) => {
  const target = el as HTMLElement;

  if (prefersReducedMotion()) {
    done();
    return;
  }

  const startHeight = direction === "enter" ? 0 : target.scrollHeight;
  const endHeight = direction === "enter" ? target.scrollHeight : 0;

  target.style.overflow = "hidden";
  target.style.height = `${startHeight}px`;
  target.style.opacity = direction === "enter" ? "0" : "1";
  target.style.transform = direction === "enter" ? "translateY(-4px)" : "translateY(0)";
  void target.offsetHeight;

  target.style.transition = `height ${SIDE_MENU_ACCORDION_MS}ms ${SIDE_MENU_EASING}, opacity ${SIDE_MENU_ACCORDION_MS}ms ${SIDE_MENU_EASING}, transform ${SIDE_MENU_ACCORDION_MS}ms ${SIDE_MENU_EASING}`;
  target.style.height = `${endHeight}px`;
  target.style.opacity = direction === "enter" ? "1" : "0";
  target.style.transform = direction === "enter" ? "translateY(0)" : "translateY(-4px)";

  let finished = false;
  const finish = () => {
    if (finished) return;
    finished = true;
    target.removeEventListener("transitionend", onEnd);
    target.style.removeProperty("height");
    target.style.removeProperty("overflow");
    target.style.removeProperty("opacity");
    target.style.removeProperty("transform");
    target.style.removeProperty("transition");
    done();
  };

  const onEnd = (event: TransitionEvent) => {
    if (event.target === target && event.propertyName === "height") finish();
  };

  target.addEventListener("transitionend", onEnd);
  window.setTimeout(finish, SIDE_MENU_ACCORDION_MS + 40);
};

const enter = (el: Element, done: () => void) => {
  animateDrawer(el, "enter", done);
};

const leave = (el: Element, done: () => void) => {
  animateDrawer(el, "leave", done);
};

export interface SlidingMenuIndicatorState {
  top: number;
  height: number;
  visible: boolean;
  animating: boolean;
}

/**
 * Tracks the active level-1 `.side-menu--active` item inside a sidebar list
 * so a single shared pill can glide smoothly when switching routes while staying
 * locked frame-by-frame during accordion resizes.
 */
export function useSlidingMenuIndicator(containerRef: Ref<HTMLElement | null>, activeSources: WatchSource<unknown>[]) {
  const state = ref<SlidingMenuIndicatorState>({ top: 0, height: 0, visible: false, animating: false });

  let activeNode: HTMLElement | null = null;
  let transitionTimer: ReturnType<typeof setTimeout> | null = null;
  let observer: ResizeObserver | null = null;

  const measure = (allowAnimation: boolean) => {
    const container = containerRef.value;
    if (!container) return;

    const nextNode = container.querySelector<HTMLElement>(":scope > ul > li > .side-menu--active");
    if (!nextNode) {
      activeNode = null;
      state.value = { top: state.value.top, height: state.value.height, visible: false, animating: false };
      return;
    }

    const top = Math.round(nextNode.getBoundingClientRect().top - container.getBoundingClientRect().top);
    const height = Math.round(nextNode.offsetHeight);
    const hadPrevious = state.value.visible && activeNode !== null;
    const nodeChanged = nextNode !== activeNode;
    const shouldAnimate = allowAnimation && hadPrevious && nodeChanged && !prefersReducedMotion();

    activeNode = nextNode;

    if (shouldAnimate) {
      if (transitionTimer) clearTimeout(transitionTimer);
      state.value = { top, height, visible: true, animating: true };
      transitionTimer = setTimeout(() => {
        state.value = { ...state.value, animating: false };
      }, PILL_TRANSITION_MS);
      return;
    }

    state.value = { top, height, visible: true, animating: state.value.animating };
  };

  watch(activeSources, async () => {
    await nextTick();
    measure(true);
  });

  onMounted(() => {
    measure(false);
    if (typeof ResizeObserver !== "undefined" && containerRef.value) {
      observer = new ResizeObserver(() => measure(false));
      observer.observe(containerRef.value);
    }
  });

  onBeforeUnmount(() => {
    observer?.disconnect();
    if (transitionTimer) clearTimeout(transitionTimer);
  });

  return { indicator: state };
}

export { enter, leave };
