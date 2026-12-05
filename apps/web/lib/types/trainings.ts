export type CourseFormat = 'online' | 'in_person' | 'blended'
export type CourseLevel = 'beginner' | 'intermediate' | 'advanced' | 'all'
export type CourseStatus = 'draft' | 'published' | 'archived' | 'suspended'
export type CertificateType = 'none' | 'participation' | 'completion' | 'achievement'
export type LessonType = 'video' | 'document' | 'text' | 'link' | 'quiz'
export type EnrollmentStatus = 'pending_payment' | 'active' | 'completed' | 'cancelled'
export type PaymentStatus = 'free' | 'pending' | 'paid' | 'waived' | 'refund_due' | 'refunded'

export type CourseCard = {
  id: string
  slug: string
  title: string
  summary: string
  cover_url: string | null
  format: CourseFormat
  format_label: string
  level: CourseLevel
  level_label: string
  language: string
  visibility: 'public' | 'internal'
  category: { id: number; name: string } | null
  organization: { id: string; name: string; slug: string; logo_url: string | null; verified: boolean }
  price: { free: boolean; amount: number | null; currency: 'USD' | 'CDF' | null }
  duration_hours: number | null
  certificate_type: CertificateType
  certificate_label: string
  rating: { average: number | null; count: number }
  next_session: { starts_at: string; mode: 'in_person' | 'online'; city: string | null } | null
  published_at: string | null
  saved?: boolean
}

export type LessonOutline = {
  id: string
  section_id: number | null
  title: string
  type: LessonType
  type_label: string
  duration_minutes: number | null
  is_preview: boolean
  is_final_exam: boolean
  position: number
}

export type CourseSession = {
  id: string
  title: string | null
  starts_at: string
  ends_at: string
  mode: 'in_person' | 'online'
  mode_label: string
  status: 'scheduled' | 'cancelled' | 'completed'
  status_label: string
  cancel_reason: string | null
  meeting_url: string | null
  has_meeting_url: boolean
  location: {
    city_id: number | null
    city: string | null
    locality: string | null
    commune_id: number | null
    commune: string | null
    quartier_id: number | null
    quartier: string | null
    quartier_name: string | null
    address: string | null
    latitude: number | null
    longitude: number | null
  }
  attendance_count?: number
}

export type Course = CourseCard & {
  description: string
  objectives: string | null
  prerequisites: string | null
  audience: string | null
  skills: string[]
  instructors: { edl_id: string; full_name: string; headline: string | null; avatar_url: string | null }[]
  certificate_rule: string
  pass_score: number
  attendance_threshold: number
  capacity: number | null
  seats_left: number | null
  enrollment_deadline: string | null
  syllabus: { sections: { id: number; title: string }[]; lessons: LessonOutline[]; lessons_count: number; duration_minutes: number }
  sessions: CourseSession[]
  my_enrollment: { id: string; status: EnrollmentStatus; status_label: string; payment_status: PaymentStatus; progress_percent: number } | null
}

export type ManagedCourse = CourseCard & {
  status: CourseStatus
  status_label: string
  moderation_reason: string | null
  category_id: number | null
  description: string
  objectives: string | null
  prerequisites: string | null
  audience: string | null
  capacity: number | null
  enrollment_deadline: string | null
  pass_score: number
  attendance_threshold: number
  skills?: string[]
  instructors?: { user_id: string; edl_id: string; full_name: string }[]
  lessons_count?: number
  sessions_count?: number
  enrollments_count?: number
  pending_payments_count?: number
  archived_at: string | null
  created_at: string | null
}

export type QuizQuestion = { id: number; prompt: string; kind: 'single' | 'multiple'; options: string[]; points: number }
export type ManagedQuestion = Omit<QuizQuestion, 'id'> & { id?: number; correct: number[]; explanation: string | null }

export type Lesson = LessonOutline & {
  content: string | null
  video_url: string | null
  external_url: string | null
  file: { name: string; url: string | null } | null
  pass_score: number | null
  max_attempts: number | null
  questions: QuizQuestion[]
  progress: { completed: boolean; best_score: number | null; attempts: number } | null
}

export type ManagedLesson = LessonOutline & {
  content: string | null
  video_url: string | null
  external_url: string | null
  file: { name: string } | null
  pass_score: number | null
  max_attempts: number | null
  questions?: ManagedQuestion[]
}

export type Eligibility = {
  lessons: { done: number; total: number; ok: boolean }
  attendance: { attended: number; total: number; rate: number; required: number; ok: boolean } | null
  exam: { score: number | null; required: number; ok: boolean } | null
  completed: boolean
  certificate_eligible: boolean
  missing: string[]
}

export type Enrollment = {
  id: string
  status: EnrollmentStatus
  status_label: string
  payment_status: PaymentStatus
  payment_label: string
  amount: number | null
  currency: 'USD' | 'CDF' | null
  progress_percent: number
  final_score: number | null
  due_at: string | null
  overdue: boolean
  assigned: boolean
  enrolled_at: string
  completed_at: string | null
  cancelled_at: string | null
  cancel_reason: string | null
  course: CourseCard
  certificate: { code: string; type_label: string; valid: boolean } | null
}

export type EnrollmentDetail = {
  enrollment: Enrollment
  payment_instructions: string | null
  sections: { id: number; title: string }[]
  lessons: (LessonOutline & { completed: boolean; best_score: number | null; locked: boolean })[]
  sessions: (CourseSession & { attended: boolean })[]
  eligibility: Eligibility
  certificate_type: CertificateType
  certificate_rule: string
  my_review: { rating: number; comment: string | null } | null
  can_review: boolean
}

export type Learner = {
  id: string
  learner: { id: string; edl_id: string; full_name: string; avatar_url: string | null; email: string | null; phone: string | null }
  status: EnrollmentStatus
  status_label: string
  payment_status: PaymentStatus
  payment_label: string
  amount: number | null
  currency: 'USD' | 'CDF' | null
  payment_reference: string | null
  payment_confirmed_at: string | null
  progress_percent: number
  final_score: number | null
  attendances_count?: number
  due_at: string | null
  overdue: boolean
  enrolled_at: string
  completed_at: string | null
  cancel_reason: string | null
  certificate: { code: string; valid: boolean; issued_at: string } | null
}

export type LearnerDetail = {
  enrollment: Learner
  lessons: { id: string; title: string; type: LessonType; is_final_exam: boolean; completed_at: string | null; best_score: number | null; attempts: number }[]
  sessions: { id: string; title: string | null; starts_at: string; status: string; present: boolean; method: string | null }[]
  last_attempts: { lesson_id: string; score: number; passed: boolean; at: string | null }[]
  eligibility: Eligibility
}

export type Certificate = {
  code: string
  type: CertificateType
  type_label: string
  holder_name: string
  course_title: string
  issuer: { name: string; slug: string | null; verified: boolean }
  result: string | null
  issued_at: string
  valid: boolean
  status_label: string
  revoked_at: string | null
  revoke_reason: string | null
  notice: string
}

export type TrainingStats = {
  courses?: { published: number; draft: number; archived: number }
  learners: number
  active: number
  pending_payments: number
  completed: number
  completion_rate: number | null
  average_score: number | null
  refunds_due: number
  certificates: number
  revenue: Record<string, number>
  rating: { average: number | null; count: number }
}

export type RosterEntry = { enrollment_id: string; edl_id: string; full_name: string; avatar_url: string | null; present: boolean; checked_in_at: string | null; method: string | null }
