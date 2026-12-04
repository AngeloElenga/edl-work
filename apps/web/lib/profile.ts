/** Valeurs alignées sur les enums de l'API. */
export const AVAILABILITY = [
  { value: 'immediate', label: 'Disponible immédiatement' },
  { value: 'within_month', label: 'Disponible dans le mois' },
  { value: 'open_to_offers', label: 'En poste, ouvert aux propositions' },
  { value: 'not_available', label: 'Pas disponible' },
]

export const EMPLOYMENT_TYPES = [
  { value: 'employee', label: 'Salarié' },
  { value: 'internship', label: 'Stage' },
  { value: 'freelance', label: 'Freelance / prestataire' },
  { value: 'self_employed', label: 'À son compte' },
  { value: 'apprenticeship', label: 'Apprentissage' },
  { value: 'volunteer', label: 'Bénévolat' },
  { value: 'temporary', label: 'Travail temporaire' },
]

export const SKILL_LEVELS = [
  { value: 'beginner', label: 'Débutant' },
  { value: 'intermediate', label: 'Intermédiaire' },
  { value: 'advanced', label: 'Avancé' },
  { value: 'expert', label: 'Expert' },
] as const

export const VISIBILITY_OPTIONS = [
  { value: 'public', label: 'Tout le monde' },
  { value: 'members', label: 'Membres connectés' },
  { value: 'private', label: 'Moi uniquement' },
] as const

export const VISIBILITY_FIELDS = [
  { key: 'profile', label: 'Mon profil' },
  { key: 'contact', label: 'Mes coordonnées' },
  { key: 'location', label: 'Ma localisation' },
  { key: 'experiences', label: 'Mes expériences' },
  { key: 'educations', label: 'Ma formation' },
  { key: 'skills', label: 'Mes compétences' },
] as const

export const LANGUAGE_SUGGESTIONS = ['Français', 'Lingala', 'Swahili', 'Kikongo', 'Tshiluba', 'Anglais', 'Portugais']

/** « 2022-03-01 » → « mars 2022 ». */
export function formatMonth(value: string | null): string {
  if (!value) return ''
  return new Intl.DateTimeFormat('fr-FR', { month: 'long', year: 'numeric', timeZone: 'UTC' }).format(new Date(value))
}

export function period(start: string | null, end: string | null, current: boolean): string {
  const from = formatMonth(start)
  const to = current ? 'aujourd’hui' : formatMonth(end)
  return [from, to].filter(Boolean).join(' – ')
}
