export type AdminOverview = {
  users: { total: number; new_this_week: number; active_30_days: number; suspended: number; verified_contact: number }
  organizations: { total: number; verified: number; pending_verification: number }
  jobs: { published: number; published_this_week: number; suspended: number }
  applications: { total: number; this_week: number; hired: number; success_rate: number }
  interviews: { upcoming: number; completed: number; no_show: number }
  trainings: { published: number; suspended: number; enrollments: number; enrollments_this_week: number; completed: number; certificates: number }
  services?: { open_missions: number; missions_this_week: number; quotes_this_week: number; active_contracts: number; completed_contracts: number; providers: number; open_disputes: number; dispute_rate: number; contracted_by_currency: Record<string, number> }
  moderation: { open_reports: number }
  generated_at: string
}

export type AdminUser = {
  id: string
  edl_id: string
  full_name: string
  email: string | null
  phone: string | null
  status: string
  status_label: string
  trust_level: number
  roles: string[]
  last_login_at: string | null
  created_at: string | null
}

export type AdminUserDetail = AdminUser & {
  headline: string | null
  city: string | null
  commune: string | null
  email_verified: boolean
  phone_verified: boolean
  mfa_enabled: boolean
  organizations: { id: string; name: string; role: string }[]
  applications_count: number
  login_history: { method: string; successful: boolean; failure_reason: string | null; ip_address: string | null; at: string | null }[]
  sanctions: { action: string; reason: string | null; by: string | null; at: string | null }[]
}

export type AdminReport = {
  id: number
  reason: string
  reason_label: string
  description: string | null
  status: 'open' | 'resolved' | 'dismissed'
  status_label: string
  subject: { type: 'user' | 'organization' | 'job' | 'course'; id: string; label: string; slug?: string } | null
  open_reports_on_subject: number
  reporter: { edl_id: string; full_name: string } | null
  handled_by: string | null
  resolution_note: string | null
  created_at: string | null
  handled_at: string | null
}

export type FeatureSwitch = { key: string; label: string; module: string; mode: 'off' | 'pilot' | 'on'; mode_label: string; default: string; pilot_accounts: number; updated_at: string | null }

export type AuditEntry = {
  id: number
  action: string
  actor: { edl_id: string; full_name: string } | null
  subject_type: string | null
  subject_id: number | null
  old_values: Record<string, unknown> | null
  new_values: Record<string, unknown> | null
  reason: string | null
  ip_address: string | null
  at: string | null
}
