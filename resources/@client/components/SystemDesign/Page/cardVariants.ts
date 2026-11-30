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
    surface: 'bg-primary/10 border-primary/20',
    icon: 'bg-primary/15 text-primary',
    overline: '!text-primary',
  },
  'soft-secondary': {
    surface: 'bg-slate-100 border-slate-300',
    icon: 'bg-slate-200 text-slate-600',
    overline: '!text-slate-500',
  },
  'soft-success': {
    surface: 'bg-success/10 border-success/20',
    icon: 'bg-success/15 text-success',
    overline: '!text-success',
  },
  'soft-warning': {
    surface: 'bg-warning/10 border-warning/40',
    icon: 'bg-warning/20 text-amber-700',
    overline: '!text-amber-700',
  },
  'soft-pending': {
    surface: 'bg-pending/10 border-pending/20',
    icon: 'bg-pending/20 text-amber-700',
    overline: '!text-amber-700',
  },
  'soft-danger': {
    surface: 'bg-danger/10 border-danger/20',
    icon: 'bg-danger/15 text-danger',
    overline: '!text-danger',
  },
  'soft-dark': {
    surface: 'bg-slate-100 border-slate-300',
    icon: 'bg-slate-200 text-slate-700',
    overline: '!text-slate-700',
  },
}
