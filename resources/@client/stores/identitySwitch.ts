import { nextTick, watch } from "vue";
import { defineStore } from "pinia";
import router from "@/router";
import { useApprovalBadgeStore } from "@/stores/approvalBadge";
import { useAuthStore } from "@/stores/auth";
import { routeLoading } from "@/utils/routeLoading";

export interface IdentitySwitchTarget {
  id: number;
  name: string;
}

export type IdentitySwitchMotion = { direction: "enter"; target: IdentitySwitchTarget } | { direction: "leave" };

export type IdentitySwitchRequest = IdentitySwitchMotion & { requestToken: () => Promise<string> };

export interface IdentitySwitchStage {
  depart: (motion: IdentitySwitchMotion) => Promise<void>;
  arrive: (motion: IdentitySwitchMotion) => Promise<void>;
  reset: () => void;
}

const DESTINATIONS = { enter: "dashboard-overview-1", leave: "users" } as const;
const SWAP_TIMEOUT_MS = 8000;
const MOTION_TIMEOUT_MS = 2500;

let activeStage: IdentitySwitchStage | null = null;

export const identityInitials = (name: string) =>
  name
    .split(" ")
    .slice(0, 2)
    .map((part) => part.charAt(0).toUpperCase())
    .join("") || "U";

const prefersReducedMotion = () => window.matchMedia("(prefers-reduced-motion: reduce)").matches;

const hasIdentityShell = () => document.querySelector("[data-identity-content]") !== null;

const resolveWithin = <T>(task: Promise<T>, timeoutMs: number, fallback: T) =>
  new Promise<T>((resolve) => {
    const timer = setTimeout(() => resolve(fallback), timeoutMs);

    task
      .catch((error) => {
        console.error(error);
        return fallback;
      })
      .then((result) => {
        clearTimeout(timer);
        resolve(result);
      });
  });

const pushWithoutRouteLoading = async (routeName: string) => {
  const stopSuppressing = watch(
    routeLoading,
    (isLoading) => {
      if (isLoading) routeLoading.value = false;
    },
    { flush: "sync" },
  );

  try {
    await router.push({ name: routeName });
  } finally {
    stopSuppressing();
  }
};

const muteForceLogout = () => {
  // forceLogout() skip kalau flag ini nyala, perlu karena fetchUser() manggil itu sendiri pas 401
  useAuthStore().isLoggingOut = true;
};

const reloadInto = (routeName: string) => {
  muteForceLogout();
  window.location.assign(router.resolve({ name: routeName }).href);
};

export const useIdentitySwitchStore = defineStore("identitySwitch", {
  state: () => ({
    isSwitching: false,
    isContentDetached: false,
    sessionVersion: 0,
  }),

  actions: {
    registerStage(stage: IdentitySwitchStage | null) {
      activeStage = stage;
    },

    async run(request: IdentitySwitchRequest) {
      const auth = useAuthStore();
      const approvalBadge = useApprovalBadgeStore();

      if (this.isSwitching || auth.isLoggingOut) return;

      const previousUserId = auth.user?.id;
      this.isSwitching = true;
      approvalBadge.stopPolling();

      let token: string;

      try {
        token = await request.requestToken();
      } catch (error: any) {
        this.isSwitching = false;
        approvalBadge.startPolling();

        if (error?.response?.status === 401) auth.forceLogout(error.response.data?.reason);

        throw error;
      }

      const destination = DESTINATIONS[request.direction];
      const stage = prefersReducedMotion() ? null : activeStage;
      let isMotionAborted = false;
      let isSwapAbandoned = false;

      const abortMotion = () => {
        isMotionAborted = true;
        stage?.reset();
      };

      const playMotion = async (step: (activeMotionStage: IdentitySwitchStage) => Promise<void>) => {
        if (!stage || isMotionAborted) return;

        const isPlayed = await resolveWithin(
          (async () => {
            await step(stage);
            return true;
          })(),
          MOTION_TIMEOUT_MS,
          false,
        );

        if (!isPlayed) abortMotion();
      };

      const swapAccount = async () => {
        auth.setToken(token);
        approvalBadge.reset();
        muteForceLogout();
        await auth.fetchUser();

        const isExpectedUser =
          auth.user !== null &&
          (request.direction === "enter"
            ? Number(auth.user.id) === Number(request.target.id)
            : auth.user.id !== previousUserId);

        if (!isExpectedUser || isSwapAbandoned) return false;

        auth.isLoggingOut = false;
        await pushWithoutRouteLoading(destination);

        return router.currentRoute.value.name === destination;
      };

      window.addEventListener("resize", abortMotion);

      try {
        if (!hasIdentityShell()) {
          auth.setToken(token);
          reloadInto(destination);
          return;
        }

        await playMotion((motionStage) => motionStage.depart(request));

        this.isContentDetached = true;
        await nextTick();

        const isSwapped = await resolveWithin(swapAccount(), SWAP_TIMEOUT_MS, false);

        if (!isSwapped) {
          isSwapAbandoned = true;
          reloadInto(destination);
          return;
        }

        this.sessionVersion += 1;
        this.isContentDetached = false;
        await nextTick();

        approvalBadge.fetch();
        approvalBadge.startPolling();

        await playMotion((motionStage) => motionStage.arrive(request));
      } finally {
        window.removeEventListener("resize", abortMotion);
        this.isSwitching = false;
        stage?.reset();
      }
    },
  },
});
