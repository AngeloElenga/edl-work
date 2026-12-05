import type { CertificateType, CourseCard, CourseFormat, CourseLevel, EnrollmentStatus, LessonType, PaymentStatus } from '@/lib/types/trainings'
import { formatMoney } from '@/lib/format'

export const COURSE_FORMATS: { value: CourseFormat; label: string; hint: string }[] = [
  { value: 'online', label: 'En ligne', hint: 'Leçons, vidéos, documents et quiz à suivre à son rythme.' },
  { value: 'in_person', label: 'En présentiel', hint: 'Séances datées dans un lieu, présence enregistrée par QR code.' },
  { value: 'blended', label: 'Mixte', hint: 'Contenu en ligne et séances (présentiel ou classe virtuelle).' },
]

export const COURSE_LEVELS: { value: CourseLevel; label: string }[] = [
  { value: 'all', label: 'Tous niveaux' },
  { value: 'beginner', label: 'Débutant' },
  { value: 'intermediate', label: 'Intermédiaire' },
  { value: 'advanced', label: 'Avancé' },
]

export const CERTIFICATE_TYPES: { value: CertificateType; label: string; hint: string }[] = [
  { value: 'none', label: 'Sans attestation', hint: '' },
  { value: 'participation', label: 'Attestation de participation', hint: 'Présence minimale aux séances.' },
  { value: 'completion', label: 'Attestation de fin de formation', hint: 'Toutes les leçons terminées (et la présence s’il y a des séances).' },
  { value: 'achievement', label: 'Attestation de réussite', hint: 'Fin de formation et examen final réussi.' },
]

export const LESSON_TYPES: { value: LessonType; label: string }[] = [
  { value: 'text', label: 'Texte' },
  { value: 'video', label: 'Vidéo (lien YouTube, Vimeo…)' },
  { value: 'document', label: 'Document à télécharger' },
  { value: 'link', label: 'Ressource externe' },
  { value: 'quiz', label: 'Quiz ou examen' },
]

export const LANGUAGES: Record<string, string> = { fr: 'Français', ln: 'Lingala', sw: 'Swahili', en: 'Anglais' }

export const ENROLLMENT_TONES: Record<EnrollmentStatus, 'warning' | 'primary' | 'success' | 'neutral'> = {
  pending_payment: 'warning',
  active: 'primary',
  completed: 'success',
  cancelled: 'neutral',
}

export const PAYMENT_TONES: Record<PaymentStatus, 'warning' | 'primary' | 'success' | 'neutral' | 'danger'> = {
  free: 'neutral',
  pending: 'warning',
  paid: 'success',
  waived: 'primary',
  refund_due: 'danger',
  refunded: 'neutral',
}

export function coursePrice(price: CourseCard['price']): string {
  return price.free || !price.amount || !price.currency ? 'Gratuite' : formatMoney(price.amount, price.currency)
}

/** Lecteur intégré pour les vidéos YouTube et Vimeo ; null pour les autres liens (ouverts dans un nouvel onglet). */
export function videoEmbedUrl(url: string | null): string | null {
  if (!url) return null
  try {
    const parsed = new URL(url)
    const host = parsed.hostname.replace(/^www\.|^m\./, '')
    if (host === 'youtu.be') return `https://www.youtube-nocookie.com/embed/${parsed.pathname.slice(1)}`
    if (host === 'youtube.com') {
      const id = parsed.searchParams.get('v') ?? (parsed.pathname.startsWith('/embed/') || parsed.pathname.startsWith('/shorts/') ? parsed.pathname.split('/')[2] : null)
      return id ? `https://www.youtube-nocookie.com/embed/${id}` : null
    }
    if (host === 'vimeo.com') {
      const id = parsed.pathname.split('/').filter(Boolean)[0]
      return id && /^\d+$/.test(id) ? `https://player.vimeo.com/video/${id}` : null
    }
  } catch {
    return null
  }
  return null
}

export function duration(minutes: number): string {
  if (minutes < 60) return `${minutes} min`
  const hours = Math.floor(minutes / 60)
  const rest = minutes % 60
  return rest ? `${hours} h ${rest}` : `${hours} h`
}

export type CourseFilters = Partial<Record<'q' | 'category_id' | 'format' | 'level' | 'price' | 'city_id' | 'certificate' | 'sort' | 'page', string>>

export const COURSE_FILTER_KEYS = ['q', 'category_id', 'format', 'level', 'price', 'city_id', 'certificate', 'sort', 'page'] as const

export function courseQuery(filters: CourseFilters, overrides: CourseFilters = {}): string {
  const params = new URLSearchParams()
  for (const [key, value] of Object.entries({ ...filters, ...overrides })) if (value) params.set(key, value)
  return params.toString()
}

