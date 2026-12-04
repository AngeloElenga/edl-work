import type { Salary } from '@/lib/types/jobs'

const TIME_ZONE = 'Africa/Kinshasa'

export function formatDate(value: string | null | undefined, options: Intl.DateTimeFormatOptions = { day: 'numeric', month: 'long', year: 'numeric' }): string {
  if (!value) return ''
  return new Intl.DateTimeFormat('fr-FR', { timeZone: TIME_ZONE, ...options }).format(new Date(value))
}

export function formatDateTime(value: string | null | undefined): string {
  return formatDate(value, { day: 'numeric', month: 'short', hour: '2-digit', minute: '2-digit' })
}

/** « il y a 3 jours », « dans 2 heures ». */
export function formatRelative(value: string | null | undefined): string {
  if (!value) return ''
  const seconds = Math.round((new Date(value).getTime() - Date.now()) / 1000)
  const units: [Intl.RelativeTimeFormatUnit, number][] = [['year', 31536000], ['month', 2592000], ['week', 604800], ['day', 86400], ['hour', 3600], ['minute', 60]]
  const rtf = new Intl.RelativeTimeFormat('fr', { numeric: 'auto' })
  for (const [unit, size] of units) {
    if (Math.abs(seconds) >= size) return rtf.format(Math.round(seconds / size), unit)
  }
  return 'à l’instant'
}

/** Salaires : montants entiers en unités (dollars ou francs congolais). */
export function formatMoney(amount: number, currency: 'USD' | 'CDF'): string {
  return new Intl.NumberFormat('fr-FR', { style: 'currency', currency, maximumFractionDigits: 0 }).format(amount)
}

export function formatSalary(salary: Salary | null): string | null {
  if (!salary?.currency) return null
  const { min, max, currency } = salary
  const range = min !== null && max !== null && min !== max
    ? `${formatMoney(min, currency)} – ${formatMoney(max, currency)}`
    : formatMoney((min ?? max)!, currency)
  return salary.period_label ? `${range} / ${salary.period_label.toLowerCase()}` : range
}

export function initials(name: string): string {
  return name.split(/\s+/).filter(Boolean).slice(0, 2).map((part) => part[0]!.toUpperCase()).join('')
}
