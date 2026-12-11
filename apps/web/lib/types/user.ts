/** Profils que l'utilisateur choisit lui-même (un compte peut en cumuler plusieurs). */
export type ProfileKey = 'candidate' | 'learner' | 'provider' | 'trainer' | 'employer'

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
  avatar_url: string | null
  mfa: { enabled: boolean; required: boolean }
  profiles: ProfileKey[]
  staff_roles: StaffRole[]
  permissions: string[]
  /** Ce que le compte peut faire (menus) : chercher un emploi, recruter, enseigner. Laravel vérifie chaque action. */
  capabilities: { seek_jobs: boolean; recruit: boolean; teach: boolean; provide: boolean; hire_services: boolean }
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
  location: { city: string | null; commune: string | null; quartier: string | null; address: string | null }
  verified: boolean
  verification_badge: string | null
}

export type OrganizationRole = 'owner' | 'admin' | 'recruiter' | 'member'

export type MyOrganization = Organization & { my_role: OrganizationRole; my_role_label: string }

export type OrganizationDetail = MyOrganization & {
  registration_type: string
  registration_label: string
  size: string | null
  legal_name: string | null
  legal_form: string | null
  rccm: string | null
  id_nat: string | null
  nif: string | null
  city_id: number | null
  locality: string | null
  commune_id: number | null
  quartier_id: number | null
  status: string
  verification: { status: 'unverified' | 'pending' | 'verified' | 'rejected'; status_label: string; level: string | null; requested_at: string | null; verified_at: string | null; note: string | null }
  members_count: number
  created_at: string | null
}

export type OrganizationMember = { user_id: string; edl_id: string; full_name: string; avatar_url: string | null; role: OrganizationRole; role_label: string; joined_at: string | null }

export type OrganizationInvitation = {
  id: number
  destination: string
  role: OrganizationRole
  role_label: string
  organization?: { id: string; name: string; slug: string; logo_url: string | null }
  invited_by?: string | null
  expires_at: string
}

export type OrganizationDocument = { id: number; type: string; type_label: string; original_name: string; mime_type: string; size: number; status: string; review_note: string | null; uploaded_at: string | null }
