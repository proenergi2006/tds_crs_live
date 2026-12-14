export type CardVariant =
  | 'soft-primary'
  | 'soft-secondary'
  | 'soft-success'
  | 'soft-warning'
  | 'soft-pending'
  | 'soft-danger'
  | 'soft-dark'

export const DEFAULT_CARD_VARIANT: CardVariant = 'soft-primary'

export const CARD_VARIANTS: Record<CardVariant, { surface: string; icon: string; overline: string }> = {
  'soft-primary': {
    surface: 'bg-primary-subtle border-primary-border',
    icon: 'bg-surface text-primary-text',
    overline: '!text-primary-text',
  },
  'soft-secondary': {
    surface: 'bg-muted border-line-strong',
    icon: 'bg-surface text-ink-secondary',
    overline: '!text-ink-tertiary',
  },
  'soft-success': {
    surface: 'bg-success-subtle border-success-border',
    icon: 'bg-surface text-success-text',
    overline: '!text-success-text',
  },
  'soft-warning': {
    surface: 'bg-warning-subtle border-warning-border',
    icon: 'bg-surface text-warning-text',
    overline: '!text-warning-text',
  },
  'soft-pending': {
    surface: 'bg-pending-subtle border-pending-border',
    icon: 'bg-surface text-pending-text',
    overline: '!text-pending-text',
  },
  'soft-danger': {
    surface: 'bg-danger-subtle border-danger-border',
    icon: 'bg-surface text-danger-text',
    overline: '!text-danger-text',
  },
  'soft-dark': {
    surface: 'bg-muted border-line-strong',
    icon: 'bg-surface text-ink-secondary',
    overline: '!text-ink-secondary',
  },
}
