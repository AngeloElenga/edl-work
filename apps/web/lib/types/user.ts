/** Profils que l'utilisateur choisit lui-même (un compte peut en cumuler plusieurs). */
export type ProfileKey = 'candidate' | 'learner' | 'provider' | 'trainer'

export type StaffRole = 'admin' | 'moderator' | 'verification_agent' | 'finance_agent'

export type CurrentUser = {
  id: string
  edl_id: string
  first_name: string
  last_name: string
  full_name: string
  email: string | null
  phone: string | null
  email_verified: boolean
  phone_verified: boolean
  status: 'active' | 'suspended' | 'closed' | string
  trust_level: { level: number; label: string }
  locale: string | null
  has_password: boolean
  mfa: { enabled: boolean; required: boolean }
  profiles: ProfileKey[]
  staff_roles: StaffRole[]
  permissions: string[]
  created_at: string | null
}

/** Clé d'interrupteur → ouvert pour ce visiteur. */
export type FeatureMap = Record<string, boolean>

/** Réponse de connexion relayée par la couche serveur. */
export type SessionResult =
  | { user: CurrentUser }
  | { mfa_required: true; challenge_token: string; expires_in: number }

export type VerificationInfo = {
  identifier: string
  channel: 'sms' | 'email'
  destination: string
  expires_in: number
  dev_code?: string
}

export type Organization = {
  id: string
  slug: string
  name: string
  type: string
  type_label: string
  sector: string | null
  sector_label: string | null
  description: string | null
  logo_url: string | null
  size_label?: string | null
  founded_year?: number | null
  email?: string | null
  phone?: string | null
  website?: string | null
  location: { commune: string | null; quartier: string | null; address: string | null }
  verified: boolean
  verification_badge: string | null
}

export type OrganizationRole = 'owner' | 'admin' | 'recruiter' | 'member'

export type MyOrganization = Organization & { my_role: OrganizationRole; my_role_label: string }
