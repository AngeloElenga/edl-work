export type Resume = {
  id: number
  title: string | null
  original_name: string
  mime_type: string
  size: number
  is_default: boolean
  uploaded_at: string | null
}

export type ApplicationStatus =
  | 'new' | 'preselected' | 'assessment' | 'interview_scheduled' | 'interview_done'
  | 'final_selection' | 'offer' | 'hired' | 'rejected' | 'closed' | 'withdrawn'

export type MyApplication = {
  id: string
  status: ApplicationStatus
  status_label: string
  stage: number
  is_final: boolean
  job: { id: string; slug: string; title: string; organization: string; organization_slug: string }
  resume: Resume | null
  cover_letter: string | null
  answers: (string | null)[]
  applied_at: string | null
  status_changed_at: string | null
  withdrawn_at: string | null
  timeline?: { status: ApplicationStatus; status_label: string; at: string | null }[]
}
