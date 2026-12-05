export type Salary = {
  min: number | null
  max: number | null
  currency: 'USD' | 'CDF' | null
  period: string | null
  period_label: string | null
}

export type Job = {
  id: string
  slug: string
  title: string
  organization: {
    id: string
    name: string
    slug: string
    logo_url: string | null
    verified: boolean
    verification_badge: string | null
  }
  category: { id: number; name: string } | null
  description: string
  missions: string | null
  requirements: string | null
  special_conditions: string | null
  contract_type: string
  contract_type_label: string
  work_schedule: string
  work_schedule_label: string
  workplace_type: string
  workplace_type_label: string
  education_level: string | null
  education_level_label: string | null
  experience_min_years: number | null
  salary: Salary | null
  positions_count: number
  questions: { index: number; label: string; required: boolean }[]
  skills: { name: string; required: boolean }[]
  location: {
    city: string | null
    commune: string | null
    quartier: string | null
    address: string | null
    latitude: number | null
    longitude: number | null
  }
  distance_km?: number
  application_deadline: string | null
  published_at: string | null
  /** Présents seulement si le visiteur est connecté. */
  saved?: boolean
  applied?: boolean
  /** Raison pour laquelle le compte connecté ne peut pas postuler (absent ou null : il peut). */
  apply_blocked?: 'staff_account' | 'own_organization' | 'recruiter_account' | null
  match?: Match
}

export type JobCategory = { id: number; name: string; slug?: string }

export type Province = { id: number; name: string; slug: string; cities_count?: number }

export type City = {
  id: number
  name: string
  slug: string
  kind: 'ville' | 'cite'
  is_capital: boolean
  province_id: number
  province?: string
  latitude: number | null
  longitude: number | null
  communes_count?: number
}

export type Commune = {
  id: number
  name: string
  slug: string
  city_id: number
  city?: string
  district: string | null
  quartiers_count?: number
  latitude: number | null
  longitude: number | null
}

/** Correspondance expliquée (jamais éliminatoire). */
export type Match = {
  score: number
  level: 'strong' | 'good' | 'partial' | 'weak'
  level_label: string
  criteria: { key: string; label: string; score: number; max: number; detail: string }[]
}
