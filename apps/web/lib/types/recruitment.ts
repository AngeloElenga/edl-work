import type { ApplicationStatus } from './applications'
import type { Job, Match } from './jobs'
import type { Education, Experience, Interview } from './profile'

export type ManagedJob = Job & {
  status: 'draft' | 'published' | 'closed' | 'suspended'
  status_label: string
  moderation_reason: string | null
  salary_visible: boolean
  salary_internal: { min: number | null; max: number | null; currency: 'USD' | 'CDF' | null; period: string | null }
  city_id: number | null
  locality: string | null
  commune_id: number | null
  quartier_id: number | null
  quartier_name: string | null
  category_id: number | null
  views_count: number
  applications_count?: number
  closed_at: string | null
  created_at: string | null
}

export type ReviewedApplication = {
  id: string
  status: ApplicationStatus
  status_label: string
  stage: number
  job: { id: string; title: string }
  candidate: {
    id: string
    edl_id: string
    full_name: string
    headline: string | null
    avatar_url: string | null
    email: string | null
    phone: string | null
    city: string | null
    commune: string | null
    availability: string | null
    trust_level: string
    skills: string[]
    experiences: Experience[]
    educations: Education[]
  }
  match?: Match
  has_resume: boolean
  cover_letter: string | null
  answers: (string | null)[]
  applied_at: string | null
  history?: { from: string | null; to: string; to_label: string; by: string | null; comment: string | null; at: string | null }[]
}

export type BoardColumn = { status: ApplicationStatus; label: string; stage: number; count: number }

export type ManagedInterview = Interview & {
  candidate: { full_name: string; edl_id: string; phone: string | null }
  report: string | null
  rating: number | null
  recommendation: string | null
  recommendation_label: string | null
  completed_at: string | null
  confirmed_at: string | null
}
