import { nextTick } from "vue";
import { defineStore } from "pinia";
import router from "@/router";
import { useAuthStore } from "@/stores/auth";

export type LoginTransitionPhase = "idle" | "cover" | "hold" | "land" | "done";

export interface LoginTransitionStage {
  cover: () => Promise<void>;
  revealBrand: () => Promise<void>;
  breathe: () => Promise<void>;
  land: () => Promise<boolean>;
  settle: () => Promise<void>;
  crossfade: () => Promise<void>;
  dismiss: () => Promise<void>;
  reset: () => void;
}

const DASHBOARD_ROUTE = "dashboard-overview-1";
const BRAND_REVEAL_DELAY_MS = 260;
const HOLD_MIN_MS = 1000;
const BREATH_CYCLE_MS = 940;
const READY_TIMEOUT_MS = 8000;

let activeStage: LoginTransitionStage | null = null;

const wait = (ms: number) => new Promise<void>((resolve) => setTimeout(resolve, ms));

const prefersReducedMotion = () => window.matchMedia("(prefers-reduced-motion: reduce)").matches;

const hasReachedDashboard = () => router.currentRoute.value.name === DASHBOARD_ROUTE && useAuthStore().user !== null;

const openDashboard = async () => {
  await router.push({ name: DASHBOARD_ROUTE });
  await nextTick();
};

export const useLoginTransitionStore = defineStore("loginTransition", {
  state: () => ({ phase: "idle" as LoginTransitionPhase }),

  getters: { isActive: (state): boolean => state.phase !== "idle" },

  actions: {
    registerStage(stage: LoginTransitionStage | null) {
      activeStage = stage;
    },

    async run() {
      const stage = activeStage;

      if (!stage) {
        await useAuthStore().fetchUser();
        await openDashboard();
        return;
      }

      if (prefersReducedMotion()) {
        await this.runCrossfade(stage);
        return;
      }

      await this.runAnimated(stage);
    },

    async runCrossfade(stage: LoginTransitionStage) {
      this.phase = "hold";

      try {
        await useAuthStore().fetchUser();
        await openDashboard();

        if (hasReachedDashboard()) {
          this.phase = "done";
          await stage.crossfade().catch((error) => console.error(error));
        }
      } finally {
        stage.reset();
        this.phase = "idle";
      }
    },

    async runAnimated(stage: LoginTransitionStage) {
      const auth = useAuthStore();
      let isReleased = false;
      let isDismissing = false;
      let isDashboardReady = false;
      let readyTimeout: ReturnType<typeof setTimeout> | undefined;

      const isStopped = () => isReleased || isDismissing;

      const release = () => {
        if (isReleased) return;

        isReleased = true;
        clearTimeout(readyTimeout);
        window.removeEventListener("resize", release);

        try {
          stage.reset();
        } finally {
          this.phase = "idle";
        }
      };

      const perform = async (step: () => Promise<void>) => {
        if (isStopped()) return;

        try {
          await step();
        } catch (error) {
          console.error(error);
          release();
        }
      };

      const dismiss = async () => {
        await perform(async () => {
          isDismissing = true;
          await stage.dismiss();
          release();
        });
      };

      this.phase = "cover";
      window.addEventListener("resize", release);
      readyTimeout = setTimeout(dismiss, READY_TIMEOUT_MS);

      const covered = perform(() => stage.cover());
      const sessionLoaded = auth.fetchUser();
      const brandRevealed = perform(async () => {
        await Promise.all([sessionLoaded, wait(BRAND_REVEAL_DELAY_MS)]);

        if (auth.user && !isStopped()) await stage.revealBrand();
      });

      const playSequence = () =>
        perform(async () => {
          await covered;
          if (isStopped()) return;

          this.phase = "hold";
          const holdElapsed = wait(HOLD_MIN_MS);
          await brandRevealed;

          do {
            if (isStopped()) return;
            await Promise.all([stage.breathe(), wait(BREATH_CYCLE_MS)]);
            await holdElapsed;
          } while (!isDashboardReady);

          if (isStopped()) return;

          this.phase = "land";
          const hasLanded = await stage.land();
          if (isStopped()) return;

          if (!hasLanded) {
            await dismiss();
            return;
          }

          this.phase = "done";
          await stage.settle();
          release();
        });

      playSequence();

      try {
        await Promise.all([covered, sessionLoaded]);
        await openDashboard();
      } catch (error) {
        dismiss();
        throw error;
      }

      if (!hasReachedDashboard()) {
        dismiss();
        return;
      }

      isDashboardReady = true;
      clearTimeout(readyTimeout);
    },
  },
});
