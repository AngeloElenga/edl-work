/** Module Services (cahier §C) : types renvoyés par l'API Laravel. */

export type Currency = 'USD' | 'CDF'
export type MissionStatus = 'draft' | 'open' | 'closed' | 'awarded' | 'completed' | 'cancelled' | 'suspended'
export type BudgetType = 'fixed' | 'daily' | 'hourly' | 'quote'
export type Workplace = 'on_site' | 'remote' | 'hybrid'
export type QuoteStatus = 'submitted' | 'accepted' | 'rejected' | 'withdrawn' | 'declined'
export type ContractStatus = 'pending_signature' | 'active' | 'completed' | 'cancelled' | 'disputed'
export type MilestoneStatus = 'pending' | 'in_progress' | 'submitted' | 'revision_requested' | 'approved'
export type MilestonePayment = 'unpaid' | 'declared' | 'confirmed'
export type DisputeStatus = 'open' | 'mediation' | 'resolved' | 'withdrawn'
export type DisputeReason = 'quality' | 'delay' | 'non_delivery' | 'payment' | 'abandonment' | 'behaviour' | 'other'
export type DisputeOutcome = 'client' | 'provider' | 'shared' | 'agreement'
export type Availability = 'available' | 'busy' | 'unavailable'
export type RateUnit = 'hour' | 'day' | 'mission'

export type ServiceCategory = { id: number; name: string; slug: string; icon: string | null; is_active: boolean; position: number; open_missions?: number; providers?: number }

export type MatchCriterion = { key: string; label: string; score: number; max: number; detail: string }
export type Match = { score: number; level: 'strong' | 'good' | 'partial' | 'weak'; level_label: string; criteria: MatchCriterion[] }

export type MissionClient =
  | { type: 'organization'; name: string; slug: string; logo_url: string | null; verified: boolean; rating: null }
  | { type: 'person'; name: string; avatar_url: string | null; member_since: string | null; rating: { average: number | null; count: number } | null }

export type MissionCard = {
  id: string
  reference: string
  slug: string
  title: string
  excerpt: string
  category: { id: number; name: string; icon: string | null } | null
  budget: { type: BudgetType; type_label: string; min: number | null; max: number | null; currency: Currency }
  workplace: Workplace
  workplace_label: string
  location: string | null
  is_urgent: boolean
  starts_on: string | null
  deadline_on: string | null
  quotes_until: string | null
  quotes_count: number
  skills: string[]
  client: MissionClient
  status: MissionStatus
  status_label: string
  published_at: string | null
  match?: Match
  moderation?: { risk: 'low' | 'medium' | 'high' | null; reasons: string[]; moderation_reason: string | null }
}

export type QuoteBlocked = 'staff_account' | 'own_mission' | 'mission_closed' | 'not_invited' | 'not_a_provider' | 'provider_profile_missing' | null

export type MissionDetail = MissionCard & {
  description: string
  deliverables: string | null
  duration_days: number | null
  visibility: 'public' | 'invited'
  quartier: string | null
  attachments: { id: number; name: string; size: number }[]
  viewer: null | {
    owner: boolean
    invited: boolean
    quote: { id: string; status: QuoteStatus; status_label: string } | null
    quote_blocked: QuoteBlocked
  }
}

export type PartyUser = { edl_id: string; full_name: string; avatar_url?: string | null; trust_level: number; phone?: string; email?: string }

export type ManagedMission = MissionDetail & {
  category_id: number | null
  organization: { id: string; name: string } | null
  city_id: number | null
  commune_id: number | null
  quartier_id: number | null
  quartier_name: string | null
  locality: string | null
  address: string | null
  latitude: number | null
  longitude: number | null
  moderation_reason: string | null
  cancel_reason: string | null
  views_count: number
  shortlisted_count: number
  invitations: { provider: PartyUser; quoted: boolean; invited_at: string }[]
  contract: { id: string; reference: string; status: ContractStatus; status_label: string } | null
}

export type ProviderCard = {
  edl_id: string
  full_name: string
  avatar_url: string | null
  trust_level: number
  headline: string
  categories: { id: number; name: string; icon: string | null }[]
  skills: string[]
  location: string | null
  works_remotely: boolean
  rate: { amount: number; currency: Currency; unit: RateUnit; unit_label: string } | null
  availability: Availability
  availability_label: string
  rating: { average: number | null; count: number }
  completed_contracts: number
  years_experience: number | null
  match?: Match
}

export type PortfolioItem = { id: number; title: string; description: string | null; image_url: string | null; url: string | null; completed_on: string | null }

export type ProviderProfile = ProviderCard & {
  bio: string | null
  travel_radius_km: number | null
  member_since: string | null
  portfolio: PortfolioItem[]
  // Version modifiable (son propre profil)
  is_listed?: boolean
  category_ids?: number[]
  city_id?: number | null
  commune_id?: number | null
  locality?: string | null
  rate_amount?: number | null
  rate_currency?: Currency | null
  rate_unit?: RateUnit | null
}

export type QuoteMilestone = { title: string; description: string | null; amount: number; due_in_days: number }

export type Quote = {
  id: string
  amount: number
  currency: Currency
  delivery_days: number
  starts_on: string | null
  message: string
  milestones: QuoteMilestone[]
  warranty: string | null
  conditions: string | null
  valid_until: string | null
  expired: boolean
  ai_assisted: boolean
  status: QuoteStatus
  status_label: string
  shortlisted: boolean
  decision_reason: string | null
  created_at: string
  updated_at: string
  provider?: ProviderCard
  match?: Match
  mission?: MissionCard
  contract_id?: string | null
}

export type ContractCard = {
  id: string
  reference: string
  title: string
  status: ContractStatus
  status_label: string
  role: 'client' | 'provider'
  amount: number
  currency: Currency
  starts_on: string | null
  due_on: string | null
  progress: { approved: number; total: number; awaiting_review: number }
  counterpart: PartyUser | null
  organization: { id: string; name: string } | null
  created_at: string
}

export type Deliverable = {
  id: number
  message: string
  links: string[]
  files: { id: number; name: string; size: number }[]
  status: 'submitted' | 'approved' | 'revision_requested'
  review_note: string | null
  submitted_at: string
  reviewed_at: string | null
}

export type Milestone = {
  id: string
  position: number
  title: string
  description: string | null
  amount: number
  due_on: string | null
  overdue: boolean
  status: MilestoneStatus
  status_label: string
  revision_count: number
  submitted_at: string | null
  approved_at: string | null
  payment: { status: MilestonePayment; status_label: string; method: string | null; reference: string | null; declared_at: string | null; confirmed_at: string | null }
  deliverables: Deliverable[]
}

export type ServiceReview = {
  id: number
  rating: number
  quality: number | null
  timeliness: number | null
  communication: number | null
  comment: string | null
  subject_role: 'provider' | 'client'
  author: string | null
  contract_title: string | null
  published: boolean
  created_at: string
}

export type Contract = ContractCard & {
  scope: string
  terms: { payment: string; acceptance: string; warranty: string | null; cancellation: string; dispute: string; hash: string }
  signatures: { client_at: string | null; provider_at: string | null }
  client: PartyUser | null
  provider: PartyUser | null
  mission: { id: string; reference: string; workplace: Workplace; workplace_label: string; location: string | null; address: string | null; latitude: number | null; longitude: number | null }
  milestones: Milestone[]
  paid: { declared: number; confirmed: number }
  check_ins: { checked_in_at: string; distance_m: number | null }[]
  dispute: { id: string; reference: string; status: DisputeStatus; status_label: string } | null
  disputes_count: number
  cancel_reason: string | null
  cancelled_at: string | null
  completed_at: string | null
  review: { mine: ServiceReview | null; theirs: ServiceReview | null }
  can: { sign: boolean; withdraw: boolean; cancel: boolean; review_work: boolean; deliver: boolean; check_in_qr: boolean; scan: boolean; open_dispute: boolean; review: boolean }
}

export type ThreadMessage = {
  id: number
  system: boolean
  mediator: boolean
  mine: boolean
  author: { full_name: string; avatar_url: string | null } | null
  body: string
  file: { name: string } | null
  created_at: string
}

export type Dispute = {
  id: string
  reference: string
  status: DisputeStatus
  status_label: string
  reason: DisputeReason
  reason_label: string
  description: string
  desired_outcome: string
  milestone: { id: string; title: string; amount: number } | null
  opened_by: { full_name: string | null; side: 'client' | 'provider' }
  mediator: string | null
  outcome: DisputeOutcome | null
  outcome_label: string | null
  contract_action: 'resume' | 'complete' | 'cancel' | null
  resolution: string | null
  contract: { id: string; reference: string; title: string; amount: number; currency: Currency; status: ContractStatus; status_label: string; client: PartyUser | null; provider: PartyUser | null }
  messages: ThreadMessage[]
  created_at: string
  mediation_started_at: string | null
  resolved_at: string | null
}
