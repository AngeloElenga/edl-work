import type { CurrentUser } from '@/lib/types/user'

/**
 * Deux sortes de comptes :
 * - les comptes de l'équipe d'administration (admin, modérateur, agents) : ils ne postulent pas,
 *   ne créent pas d'entreprise et travaillent dans /admin ;
 * - les comptes personnels, dont l'espace dépend des profils choisis (candidat, recruteur…).
 */
export function isStaffAccount(user: Pick<CurrentUser, 'staff_roles'>): boolean {
  return user.staff_roles.length > 0
}

/** Page d'arrivée après la connexion. */
export function homeFor(user: Pick<CurrentUser, 'staff_roles'>): string {
  return isStaffAccount(user) ? '/admin' : '/espace'
}

export const PROFILE_CHOICES = [
  { key: 'candidate', label: 'Je cherche un emploi', text: 'Candidat' },
  { key: 'employer', label: 'Je recrute pour mon entreprise', text: 'Recruteur' },
  { key: 'learner', label: 'Je veux me former', text: 'Apprenant' },
  { key: 'provider', label: 'Je propose mes services', text: 'Prestataire' },
  { key: 'trainer', label: 'Je donne des formations', text: 'Formateur' },
] as const
