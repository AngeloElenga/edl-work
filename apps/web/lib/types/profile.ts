export type Visibility = 'public' | 'members' | 'private'
export type VisibilityKey = 'profile' | 'contact' | 'location' | 'experiences' | 'educations' | 'skills'

export type Skill = { id: number; name: string; slug: string; level?: SkillLevel; level_label?: string }
export type SkillLevel = 'beginner' | 'intermediate' | 'advanced' | 'expert'

export type Experience = {
  id: number
  position: string
  company_name: string
  city_id: number | null
  city: string | null
  commune: string | null
  commune_id: number | null
  location: string | null
  employment_type: string | null
  employment_type_label: string | null
  description: string | null
  start_date: string | null
  end_date: string | null
  is_current: boolean
  verified: boolean
}

export type Education = {
  id: number
  institution: string
  diploma: string
  level: string | null
  level_label: string | null
  field_of_study: string | null
  start_date: string | null
  end_date: string | null
  is_current: boolean
  description: string | null
  verified: boolean
}

export type Profile = {
  edl_id: string
  first_name: string
  last_name: string
  full_name: string
  email: string | null
  phone: string | null
  email_verified: boolean
  phone_verified: boolean
  locale: string | null
  trust_level: { level: number; label: string }
  headline: string | null
  bio: string | null
  avatar_url: string | null
  birth_date: string | null
  location: { city_id: number | null; city: string | null; locality: string | null; commune_id: number | null; commune: string | null; quartier_id: number | null; quartier: string | null; latitude: number | null; longitude: number | null }
  availability: string | null
  availability_label: string | null
  languages: string[]
  website: string | null
  linkedin_url: string | null
  visibility: Record<VisibilityKey, Visibility>
  skills: Skill[]
  experiences: Experience[]
  educations: Education[]
  completion: number
}

export type Quartier = { id: number; name: string; slug?: string }

export type Interview = {
  id: string
  type: 'in_person' | 'video' | 'phone'
  type_label: string
  status: 'proposed' | 'reschedule_requested' | 'confirmed' | 'completed' | 'no_show' | 'cancelled'
  status_label: string
  scheduled_at: string | null
  duration_minutes: number
  slots: { id: number; starts_at: string }[]
  location: { address: string | null; commune: string | null; city: string | null; latitude: number | null; longitude: number | null }
  video_link: string | null
  instructions: string | null
  candidate_message: string | null
  checked_in_at: string | null
  cancel_reason: string | null
  job: { title: string; organization: string }
  application_id: string
}

export type DeviceSession = {
  id: number
  device_name: string
  ip_address: string | null
  user_agent: string | null
  last_used_at: string | null
  created_at: string | null
  expires_at: string | null
  current: boolean
}

export type LoginEvent = {
  method: string
  successful: boolean
  failure_reason: string | null
  ip_address: string | null
  user_agent: string | null
  created_at: string | null
}

export type Consent = {
  type: string
  label: string
  required: boolean
  granted: boolean
  version: string | null
  current_version: string | null
  needs_renewal: boolean
  updated_at: string | null
}

export type NotificationPreferenceRow = { category: string; label: string; locked: boolean; in_app: boolean; mail: boolean; sms: boolean }

export type MfaStatus = { enabled: boolean; required: boolean; confirmed_at: string | null; recovery_codes_remaining: number }
