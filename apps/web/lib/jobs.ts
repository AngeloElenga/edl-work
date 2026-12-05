/** Valeurs des filtres de recherche d'emploi, alignées sur les enums de l'API. */
export const CONTRACT_TYPES = [
  { value: 'cdi', label: 'CDI' },
  { value: 'cdd', label: 'CDD' },
  { value: 'professional_internship', label: 'Stage professionnel' },
  { value: 'academic_internship', label: 'Stage académique' },
  { value: 'apprenticeship', label: 'Alternance' },
  { value: 'temporary', label: 'Travail temporaire' },
  { value: 'freelance', label: 'Mission indépendante' },
]

export const WORKPLACE_TYPES = [
  { value: 'on_site', label: 'Sur site' },
  { value: 'remote', label: 'Télétravail' },
  { value: 'hybrid', label: 'Hybride' },
]

export const EDUCATION_LEVELS = [
  { value: 'none', label: 'Sans diplôme' },
  { value: 'primary', label: 'Primaire' },
  { value: 'secondary', label: 'Secondaire' },
  { value: 'state_diploma', label: 'Diplôme d’État' },
  { value: 'vocational', label: 'Formation professionnelle' },
  { value: 'graduate', label: 'Graduat (Bac+3)' },
  { value: 'bachelor', label: 'Licence' },
  { value: 'master', label: 'Master' },
  { value: 'doctorate', label: 'Doctorat' },
]

/** Filtres acceptés par GET /jobs, transmis tels quels depuis l'URL de la page. */
export const JOB_FILTER_KEYS = ['q', 'category_id', 'contract_type', 'workplace_type', 'education_level', 'province_id', 'city_id', 'commune_id', 'organization', 'lat', 'lng', 'radius_km', 'sort', 'page', 'vue'] as const

export type JobFilters = Partial<Record<(typeof JOB_FILTER_KEYS)[number], string>>

export function jobQuery(filters: JobFilters, overrides: JobFilters = {}): string {
  const params = new URLSearchParams()
  for (const key of JOB_FILTER_KEYS) {
    const value = key in overrides ? overrides[key] : filters[key]
    if (value) params.set(key, value)
  }
  return params.toString()
}

export const WORK_SCHEDULES = [
  { value: 'full_time', label: 'Temps plein' },
  { value: 'part_time', label: 'Temps partiel' },
]

export const SALARY_PERIODS = [
  { value: 'month', label: 'par mois' },
  { value: 'day', label: 'par jour' },
  { value: 'hour', label: 'par heure' },
  { value: 'mission', label: 'par mission' },
]

export const JOB_STATUS_STYLES: Record<string, string> = {
  draft: 'bg-muted text-muted-foreground',
  published: 'bg-accent text-foreground',
  closed: 'bg-secondary text-primary',
  suspended: 'bg-destructive/10 text-destructive',
}

/** Étapes que le recruteur peut choisir (le retrait reste réservé au candidat). */
export const PIPELINE = [
  { value: 'new', label: 'Nouvelles' },
  { value: 'preselected', label: 'Présélection' },
  { value: 'assessment', label: 'Évaluation' },
  { value: 'interview_scheduled', label: 'Entretien programmé' },
  { value: 'interview_done', label: 'Entretien effectué' },
  { value: 'final_selection', label: 'Sélection finale' },
  { value: 'offer', label: 'Offre' },
  { value: 'hired', label: 'Recruté' },
  { value: 'rejected', label: 'Refusée' },
  { value: 'closed', label: 'Clôturée' },
] as const

export const INTERVIEW_TYPES = [
  { value: 'in_person', label: 'En présentiel' },
  { value: 'video', label: 'Visioconférence' },
  { value: 'phone', label: 'Téléphone' },
]

export const RECOMMENDATIONS = [
  { value: 'hire', label: 'À retenir' },
  { value: 'maybe', label: 'À revoir' },
  { value: 'no_hire', label: 'À ne pas retenir' },
]

/** Valeur d'un champ datetime-local (heure de Kinshasa, UTC+1 toute l'année) → ISO 8601. */
export function kinshasaDateTime(value: string): string {
  return `${value}:00+01:00`
}
