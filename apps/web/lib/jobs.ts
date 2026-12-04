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
export const JOB_FILTER_KEYS = ['q', 'category_id', 'contract_type', 'workplace_type', 'education_level', 'commune_id', 'organization', 'lat', 'lng', 'radius_km', 'sort', 'page'] as const

export type JobFilters = Partial<Record<(typeof JOB_FILTER_KEYS)[number], string>>

export function jobQuery(filters: JobFilters, overrides: JobFilters = {}): string {
  const params = new URLSearchParams()
  for (const key of JOB_FILTER_KEYS) {
    const value = key in overrides ? overrides[key] : filters[key]
    if (value) params.set(key, value)
  }
  return params.toString()
}
