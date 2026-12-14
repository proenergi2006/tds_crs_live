import { computed, getCurrentScope, onScopeDispose, ref } from "vue";

const TABLET_MIN = 768;
const TABLET_LANDSCAPE_MIN = 1024;
const DESKTOP_MIN = 1280;

const QUERIES = {
  tablet: `(min-width: ${TABLET_MIN}px)`,
  landscape: `(min-width: ${TABLET_LANDSCAPE_MIN}px)`,
  desktop: `(min-width: ${DESKTOP_MIN}px)`,
} as const;

type QueryKey = keyof typeof QUERIES;

const matches = {
  tablet: ref(true),
  landscape: ref(true),
  desktop: ref(true),
};

const lists = new Map<QueryKey, MediaQueryList>();
let subscribers = 0;

const handlers = {} as Record<QueryKey, (event: MediaQueryListEvent) => void>;

const connect = () => {
  (Object.keys(QUERIES) as QueryKey[]).forEach((key) => {
    const list = window.matchMedia(QUERIES[key]);
    const handler = (event: MediaQueryListEvent) => {
      matches[key].value = event.matches;
    };

    matches[key].value = list.matches;
    list.addEventListener("change", handler);
    lists.set(key, list);
    handlers[key] = handler;
  });
};

const disconnect = () => {
  lists.forEach((list, key) => list.removeEventListener("change", handlers[key]));
  lists.clear();
};

// Satu set listener matchMedia dipakai bersama; dilepas saat pemakai terakhir (scope) selesai.
export const useViewport = () => {
  if (subscribers === 0) connect();
  subscribers += 1;

  if (getCurrentScope()) {
    onScopeDispose(() => {
      subscribers -= 1;
      if (subscribers === 0) disconnect();
    });
  }

  const isPhone = computed(() => !matches.tablet.value);
  const isTablet = computed(() => matches.tablet.value && !matches.desktop.value);
  const isTabletPortrait = computed(() => matches.tablet.value && !matches.landscape.value);
  const isTabletLandscape = computed(() => matches.landscape.value && !matches.desktop.value);
  const isDesktop = computed(() => matches.desktop.value);

  return { isPhone, isTablet, isTabletPortrait, isTabletLandscape, isDesktop };
};
