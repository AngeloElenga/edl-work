import type { CurrentUser, FeatureMap, MyOrganization } from '@/lib/types/user'

/**
 * Nom d'icône (et non le composant) : le menu est construit côté serveur puis
 * transmis à un composant client, qui ne peut recevoir que des données simples.
 */
export type NavIcon = 'dashboard' | 'bell' | 'applications' | 'saved'

export type NavItem = { href: string; label: string; icon: NavIcon; exact?: boolean }
export type NavSection = { title: string; items: NavItem[] }

/**
 * Menu de l'espace personnel : une section par fonctionnalité ouverte,
 * construite selon les profils de l'utilisateur, ses organisations et les interrupteurs.
 * Ce n'est qu'un confort : Laravel vérifie chaque action.
 */
// eslint-disable-next-line @typescript-eslint/no-unused-vars
export function buildEspaceNav(user: CurrentUser, features: FeatureMap, organizations: MyOrganization[]): NavSection[] {
  const sections: NavSection[] = [
    {
      title: 'MON ESPACE',
      items: [
        { href: '/espace', label: 'Tableau de bord', icon: 'dashboard', exact: true },
        { href: '/espace/notifications', label: 'Notifications', icon: 'bell' },
      ],
    },
  ]

  if (features.jobs) {
    sections.push({
      title: 'EMPLOI',
      items: [
        { href: '/espace/emploi/candidatures', label: 'Mes candidatures', icon: 'applications' },
        { href: '/espace/emploi/sauvegardes', label: 'Emplois enregistrés', icon: 'saved' },
      ],
    })
  }

  return sections
}
