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
}

export type JobCategory = { id: number; name: string; slug?: string }

export type Commune = {
  id: number
  name: string
  slug: string
  city: string
  district: string | null
  latitude: number | null
  longitude: number | null
}
