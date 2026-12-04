/** Secteurs d'activité, alignés sur config/edl.php (organizations.sectors). */
export const SECTORS: Record<string, string> = {
  agriculture: 'Agriculture et élevage',
  administration: 'Administration publique',
  btp: 'Construction et BTP',
  commerce: 'Commerce et distribution',
  education: 'Éducation et formation',
  energie: 'Énergie et eau',
  finance: 'Banque, finance et assurance',
  hotellerie: 'Hôtellerie et restauration',
  industrie: 'Industrie et production',
  informatique: 'Informatique et numérique',
  medias: 'Médias et communication',
  mines: 'Mines et hydrocarbures',
  ong: 'ONG et organisations internationales',
  sante: 'Santé',
  services: 'Services aux entreprises',
  telecoms: 'Télécommunications',
  transport: 'Transport et logistique',
  autre: 'Autre secteur',
}

export const ORGANIZATION_TYPES = [
  { value: 'company', label: 'Entreprise' },
  { value: 'training_organization', label: 'Organisme de formation' },
]

export const REGISTRATION_TYPES = [
  { value: 'registered', label: 'Entreprise immatriculée (RCCM)' },
  { value: 'informal', label: 'Activité indépendante ou non immatriculée' },
]

export const ORGANIZATION_SIZES = [
  { value: '1', label: '1 personne' },
  { value: '2-10', label: '2 à 10 personnes' },
  { value: '11-50', label: '11 à 50 personnes' },
  { value: '51-200', label: '51 à 200 personnes' },
  { value: '201+', label: 'Plus de 200 personnes' },
]

export const LEGAL_FORMS = [
  { value: 'ets', label: 'Établissement (Ets)' },
  { value: 'sarl', label: 'SARL' },
  { value: 'sarlu', label: 'SARLU' },
  { value: 'sa', label: 'SA' },
  { value: 'sas', label: 'SAS' },
  { value: 'asbl', label: 'ASBL' },
  { value: 'cooperative', label: 'Coopérative' },
  { value: 'autre', label: 'Autre' },
]

export const MEMBER_ROLES = [
  { value: 'admin', label: 'Administrateur', text: 'Gère l’organisation, l’équipe et les offres.' },
  { value: 'recruiter', label: 'Recruteur', text: 'Publie des offres et traite les candidatures.' },
  { value: 'member', label: 'Membre', text: 'Fait partie de l’équipe, sans droits de gestion.' },
]

export const DOCUMENT_TYPES = [
  { value: 'rccm', label: 'Extrait RCCM' },
  { value: 'id_nat', label: 'Identification nationale (ID NAT)' },
  { value: 'nif', label: 'Numéro d’impôt (NIF)' },
  { value: 'statutes', label: 'Statuts' },
  { value: 'patent', label: 'Patente ou autorisation communale' },
  { value: 'activity_proof', label: 'Preuve d’activité (photo du lieu, facture, attestation…)' },
  { value: 'other', label: 'Autre document' },
]

const RANK = { owner: 4, admin: 3, recruiter: 2, member: 1 } as const

/** Le rôle donne-t-il au moins ce niveau ? (Laravel vérifie de toute façon chaque action.) */
export function roleAtLeast(role: string | null | undefined, minimum: keyof typeof RANK): boolean {
  return (RANK[role as keyof typeof RANK] ?? 0) >= RANK[minimum]
}
