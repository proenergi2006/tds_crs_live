import { defineStore } from 'pinia'
import axios from 'axios'

const POLL_INTERVAL_MS = 60_000

let pollTimer: ReturnType<typeof setInterval> | null = null
let inFlight = false
let sessionGeneration = 0

export const useApprovalBadgeStore = defineStore('approvalBadge', {
  state: () => ({
    total: 0,
    breakdown: {} as Record<string, number>,
  }),
  actions: {
    async fetch() {
      if (inFlight) return

      inFlight = true
      const requestGeneration = sessionGeneration

      try {
        const { data } = await axios.get('/api/approvals/pending-count')
        if (requestGeneration !== sessionGeneration) return

        this.total = data.total
        this.breakdown = data.breakdown
      } catch (e) {
        console.error('Gagal memuat approval badge', e)
      } finally {
        if (requestGeneration === sessionGeneration) inFlight = false
      }
    },
    reset() {
      sessionGeneration += 1
      inFlight = false
      this.total = 0
      this.breakdown = {}
    },
    startPolling() {
      if (pollTimer) return

      pollTimer = setInterval(() => {
        if (document.visibilityState === 'hidden') return

        this.fetch()
      }, POLL_INTERVAL_MS)

      document.addEventListener('visibilitychange', this.handleVisibilityChange)
    },
    stopPolling() {
      if (pollTimer) clearInterval(pollTimer)

      pollTimer = null
      document.removeEventListener('visibilitychange', this.handleVisibilityChange)
    },
    handleVisibilityChange() {
      if (document.visibilityState === 'visible') this.fetch()
    },
  },
})
