export const CHART_PALETTE = ['#1baf7a', '#2a78d6', '#eb6834', '#6250d6', '#eda100'] as const

export const CHART_OTHERS_COLOR = '#a3b0b8'

export function formatRelativeTime(value: string, now: Date = new Date()): string {
  const date = new Date(value)
  const diffMinutes = Math.floor((now.getTime() - date.getTime()) / 60000)

  if (Number.isNaN(diffMinutes)) return '-'
  if (diffMinutes < 1) return 'Baru saja'
  if (diffMinutes < 60) return `${diffMinutes} mnt`

  const startOfToday = new Date(now.getFullYear(), now.getMonth(), now.getDate())
  const startOfYesterday = new Date(startOfToday)
  startOfYesterday.setDate(startOfToday.getDate() - 1)

  if (date >= startOfToday) return `${Math.floor(diffMinutes / 60)} jam`
  if (date >= startOfYesterday) return 'Kemarin'

  return date.toLocaleDateString('id-ID', { day: '2-digit', month: 'short', year: 'numeric' })
}
