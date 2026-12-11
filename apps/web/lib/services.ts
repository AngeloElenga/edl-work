import type { BudgetType, ContractStatus, DisputeReason, MilestoneStatus, MissionCard, MissionStatus, QuoteBlocked, QuoteStatus, RateUnit, Workplace } from '@/lib/types/services'
import { formatMoney } from '@/lib/format'

type Tone = 'neutral' | 'primary' | 'success' | 'warning' | 'danger'

export const BUDGET_TYPES: { value: BudgetType; label: string; hint: string }[] = [
  { value: 'fixed', label: 'Forfait', hint: 'Un prix pour toute la mission.' },
  { value: 'daily', label: 'Par jour', hint: 'Tarif journalier.' },
  { value: 'hourly', label: 'Par heure', hint: 'Tarif horaire.' },
  { value: 'quote', label: 'Sur devis', hint: 'Les prestataires proposent leur prix.' },
]

export const WORKPLACES: { value: Workplace; label: string }[] = [
  { value: 'on_site', label: 'Sur place' },
  { value: 'remote', label: 'À distance' },
  { value: 'hybrid', label: 'Sur place et à distance' },
]

export const RATE_UNITS: { value: RateUnit; label: string }[] = [
  { value: 'hour', label: 'par heure' },
  { value: 'day', label: 'par jour' },
  { value: 'mission', label: 'par mission' },
]

export const DISPUTE_REASONS: { value: DisputeReason; label: string }[] = [
  { value: 'quality', label: 'Travail non conforme' },
  { value: 'delay', label: 'Retard important' },
  { value: 'non_delivery', label: 'Travail non livré' },
  { value: 'payment', label: 'Règlement non reçu ou contesté' },
  { value: 'abandonment', label: 'Abandon de la mission' },
  { value: 'behaviour', label: 'Comportement inacceptable' },
  { value: 'other', label: 'Autre motif' },
]

export const PAYMENT_METHODS: { value: string; label: string }[] = [
  { value: 'mobile_money', label: 'Mobile Money' },
  { value: 'bank_transfer', label: 'Virement bancaire' },
  { value: 'cash', label: 'Espèces contre reçu' },
  { value: 'other', label: 'Autre' },
]

export const MISSION_TONES: Record<MissionStatus, Tone> = {
  draft: 'neutral', open: 'success', closed: 'warning', awarded: 'primary', completed: 'success', cancelled: 'neutral', suspended: 'danger',
}

export const QUOTE_TONES: Record<QuoteStatus, Tone> = {
  submitted: 'primary', accepted: 'success', rejected: 'neutral', withdrawn: 'neutral', declined: 'warning',
}

export const CONTRACT_TONES: Record<ContractStatus, Tone> = {
  pending_signature: 'warning', active: 'primary', completed: 'success', cancelled: 'neutral', disputed: 'danger',
}

export const MILESTONE_TONES: Record<MilestoneStatus, Tone> = {
  pending: 'neutral', in_progress: 'primary', submitted: 'warning', revision_requested: 'danger', approved: 'success',
}

/** Budget lisible : « 300 – 600 USD, forfait », « Sur devis »… */
export function budgetLabel(budget: MissionCard['budget']): string {
  if (budget.type === 'quote' && budget.min === null && budget.max === null) return 'Sur devis'
  const unit = budget.type === 'daily' ? ' / jour' : budget.type === 'hourly' ? ' / heure' : ''
  if (budget.min !== null && budget.max !== null && budget.min !== budget.max) return `${formatMoney(budget.min, budget.currency).replace(` ${budget.currency}`, '')} – ${formatMoney(budget.max, budget.currency)}${unit}`
  const value = budget.max ?? budget.min
  return value !== null ? `${budget.max === null ? 'À partir de ' : 'Jusqu’à '}${formatMoney(value, budget.currency)}${unit}` : 'Sur devis'
}

export const QUOTE_BLOCKED_MESSAGES: Record<Exclude<QuoteBlocked, null>, string> = {
  staff_account: 'Compte d’administration : les devis se font avec un compte personnel.',
  own_mission: 'Cette mission est publiée par vous ou votre organisation.',
  mission_closed: 'Cette mission ne reçoit plus de devis.',
  not_invited: 'Cette mission est réservée aux prestataires invités par le client.',
  not_a_provider: 'Ajoutez le profil « Prestataire » et créez votre profil pour proposer un devis.',
  provider_profile_missing: 'Complétez votre profil de prestataire pour proposer un devis.',
}

export const MISSION_FILTER_KEYS = ['q', 'category_id', 'city_id', 'commune_id', 'workplace', 'budget_type', 'urgent', 'sort', 'page'] as const
export type MissionFilters = Partial<Record<(typeof MISSION_FILTER_KEYS)[number], string>>

export const PROVIDER_FILTER_KEYS = ['q', 'category_id', 'city_id', 'availability', 'remote', 'min_rating', 'sort', 'page'] as const
export type ProviderFilters = Partial<Record<(typeof PROVIDER_FILTER_KEYS)[number], string>>

export function queryString<T extends Record<string, string | undefined>>(filters: T, overrides: Partial<T> = {}): string {
  const params = new URLSearchParams()
  for (const [key, value] of Object.entries({ ...filters, ...overrides })) {
    if (value !== undefined && value !== '') params.set(key, value)
  }
  return params.toString()
}

export function readFilters<K extends string>(raw: Record<string, string | string[] | undefined>, keys: readonly K[]): Partial<Record<K, string>> {
  const filters: Partial<Record<K, string>> = {}
  for (const key of keys) {
    const value = raw[key]
    if (typeof value === 'string' && value !== '') filters[key] = value
  }
  return filters
}

/** Total des montants d'une liste de jalons. */
export function milestonesTotal(items: { amount: number | string }[]): number {
  return items.reduce((total, item) => total + (Number(item.amount) || 0), 0)
}
