import type { CurrentUser, FeatureMap, MyOrganization } from '@/lib/types/user'

/**
 * Nom d'icône (et non le composant) : le menu est construit côté serveur puis
 * transmis à un composant client, qui ne peut recevoir que des données simples.
 */
export type NavIcon = 'dashboard' | 'bell' | 'applications' | 'saved' | 'profile' | 'interviews' | 'experiences' | 'education' | 'skills' | 'documents' | 'settings' | 'security' | 'organization' | 'plus' | 'invitations' | 'users' | 'verification' | 'reports' | 'switches' | 'audit' | 'admin' | 'moderation' | 'map' | 'trainings' | 'certificate' | 'teaching' | 'scanner' | 'missions' | 'contracts' | 'quotes' | 'provider' | 'disputes'

export type NavItem = { href: string; label: string; icon: NavIcon; exact?: boolean }
export type NavSection = { title: string; items: NavItem[] }

/**
 * Menu de l'espace personnel : une section par fonctionnalité ouverte,
 * construite selon les profils de l'utilisateur, ses organisations et les interrupteurs.
 * Ce n'est qu'un confort : Laravel vérifie chaque action.
 */
export function buildEspaceNav(user: CurrentUser, features: FeatureMap, organizations: MyOrganization[]): NavSection[] {
  const account: NavSection = {
    title: 'COMPTE',
    items: [
      { href: '/espace/parametres', label: 'Paramètres', icon: 'settings', exact: true },
      { href: '/espace/parametres/securite', label: 'Sécurité et connexions', icon: 'security' },
    ],
  }

  // Compte de l'équipe : pas de profil candidat ni recruteur, le travail se fait dans /admin.
  if (user.staff_roles.length > 0) {
    return [
      { title: 'ADMINISTRATION', items: [{ href: '/admin', label: 'Administration', icon: 'admin' }] },
      { title: 'MON COMPTE', items: [{ href: '/espace/notifications', label: 'Notifications', icon: 'bell' }, ...account.items] },
    ]
  }

  // Un compte qui recrute pour une organisation ne cherche pas d'emploi : ses rubriques Emploi disparaissent.
  const seeker = user.profiles.includes('candidate') && user.capabilities.seek_jobs
  const recruiter = user.capabilities.recruit || organizations.length > 0
  const teacher = user.capabilities.teach && features.trainings
  // Le parcours (expériences, diplômes, compétences, documents) sert aussi aux formateurs et prestataires.
  const career = seeker || user.profiles.includes('trainer') || user.profiles.includes('provider')

  const sections: NavSection[] = [
    {
      title: 'MON ESPACE',
      items: [
        { href: '/espace', label: 'Tableau de bord', icon: 'dashboard', exact: true },
        { href: '/espace/profil', label: 'Mon profil', icon: 'profile' },
        { href: '/espace/notifications', label: 'Notifications', icon: 'bell' },
      ],
    },
  ]

  if (seeker && features.jobs) {
    sections.push({
      title: 'EMPLOI',
      items: [
        { href: '/espace/emploi/candidatures', label: 'Mes candidatures', icon: 'applications' },
        { href: '/espace/emploi/sauvegardes', label: 'Emplois enregistrés', icon: 'saved' },
        { href: '/espace/emploi/entretiens', label: 'Mes entretiens', icon: 'interviews' },
      ],
    })
  }

  if (features.trainings) {
    sections.push({
      title: 'FORMATION',
      items: [
        { href: '/espace/formations', label: 'Mes formations', icon: 'trainings', exact: true },
        { href: '/espace/formations/favoris', label: 'Formations favorites', icon: 'saved' },
        { href: '/espace/attestations', label: 'Mes attestations', icon: 'certificate' },
      ],
    })
  }

  if (teacher) {
    sections.push({
      title: 'ENSEIGNEMENT',
      items: [
        { href: '/espace/enseignement', label: 'Formations que j’anime', icon: 'teaching', exact: true },
        { href: '/espace/enseignement/presences', label: 'Pointer les présences', icon: 'scanner' },
      ],
    })
  }

  if (features.services) {
    // Côté client : tout compte personnel peut confier une mission (pour lui ou pour son organisation).
    sections.push({
      title: 'SERVICES',
      items: [
        { href: '/espace/missions', label: 'Mes missions', icon: 'missions' },
        { href: '/espace/missions/nouvelle', label: 'Publier une mission', icon: 'plus' },
        { href: '/espace/contrats', label: 'Mes contrats', icon: 'contracts' },
      ],
    })
    // Côté prestataire : profil Prestataire, ou invitation à le créer.
    sections.push({
      title: 'PRESTATIONS',
      items: user.capabilities.provide
        ? [
            { href: '/espace/prestations', label: 'Missions pour moi', icon: 'missions', exact: true },
            { href: '/espace/prestations/devis', label: 'Mes devis', icon: 'quotes' },
            { href: '/espace/prestations/profil', label: 'Mon profil prestataire', icon: 'provider' },
            { href: '/espace/prestations/pointage', label: 'Pointer mon arrivée', icon: 'scanner' },
          ]
        : [{ href: '/espace/prestations/profil', label: 'Proposer mes services', icon: 'provider' }],
    })
  }

  if (recruiter) {
    sections.push({
      title: 'MES ORGANISATIONS',
      items: [
        ...organizations.map((organization) => ({ href: `/espace/organisations/${organization.id}`, label: organization.name, icon: 'organization' as const })),
        { href: '/espace/organisations/invitations', label: 'Invitations reçues', icon: 'invitations' },
        { href: '/espace/organisations/nouvelle', label: organizations.length ? 'Ajouter une organisation' : 'Créer mon organisation', icon: 'plus' },
      ],
    })
  }

  if (career) {
    sections.push({
      title: 'MON PARCOURS',
      items: [
        { href: '/espace/parcours/experiences', label: 'Expériences', icon: 'experiences' },
        { href: '/espace/parcours/formation', label: 'Études et diplômes', icon: 'education' },
        { href: '/espace/parcours/competences', label: 'Compétences', icon: 'skills' },
        { href: '/espace/parcours/documents', label: 'Documents & CV', icon: 'documents' },
      ],
    })
  }

  sections.push(account)
  return sections
}

/** Menu de l'administration, selon les permissions de chaque membre de l'équipe. */
export function buildAdminNav(user: CurrentUser): NavSection[] {
  const can = (permission: string) => user.permissions.includes(permission)
  const items: NavItem[] = [{ href: '/admin', label: 'Tableau de bord', icon: 'dashboard', exact: true }]
  if (can('users.view')) items.push({ href: '/admin/utilisateurs', label: 'Utilisateurs', icon: 'users' })
  if (can('organizations.verify')) items.push({ href: '/admin/verifications', label: 'Vérifications', icon: 'verification' })
  if (can('jobs.moderate')) items.push({ href: '/admin/moderation', label: 'Offres à vérifier', icon: 'moderation' })
  if (can('reports.handle')) items.push({ href: '/admin/signalements', label: 'Signalements', icon: 'reports' })

  const settings: NavItem[] = []
  if (can('geo.manage')) settings.push({ href: '/admin/geographie', label: 'Villes et quartiers', icon: 'map' })
  if (can('content.moderate')) items.push({ href: '/admin/formations', label: 'Formations', icon: 'trainings' })
  if (can('content.moderate')) items.push({ href: '/admin/services', label: 'Missions et catégories', icon: 'missions' })
  if (can('disputes.handle')) items.push({ href: '/admin/litiges', label: 'Litiges', icon: 'disputes' })
  if (can('features.manage')) settings.push({ href: '/admin/fonctionnalites', label: 'Fonctionnalités', icon: 'switches' })
  if (can('audit.view')) settings.push({ href: '/admin/journal', label: 'Journal d’audit', icon: 'audit' })

  return [
    { title: 'ADMINISTRATION', items },
    ...(settings.length ? [{ title: 'PLATEFORME', items: settings }] : []),
    {
      title: 'MON COMPTE',
      items: [
        { href: '/espace/notifications', label: 'Notifications', icon: 'bell' },
        { href: '/espace/parametres', label: 'Paramètres', icon: 'settings', exact: true },
        { href: '/espace/parametres/securite', label: 'Sécurité et connexions', icon: 'security' },
      ],
    },
  ]
}
