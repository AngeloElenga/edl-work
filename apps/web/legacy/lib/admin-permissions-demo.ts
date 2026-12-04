// Illustrative frontend data only. Laravel owns the real roles and authorization.
export const demoPermissions = [
  { id: 'users.view', label: 'Consulter les utilisateurs', group: 'Administration' },
  { id: 'users.manage', label: 'Gérer les utilisateurs', group: 'Administration' },
  { id: 'roles.manage', label: 'Gérer les rôles et permissions', group: 'Administration' },
  { id: 'audit.view', label: 'Consulter le journal d’audit', group: 'Administration' },
  { id: 'jobs.moderate', label: 'Modérer les offres', group: 'Plateforme' },
  { id: 'recruitment.manage', label: 'Gérer le recrutement de son entreprise', group: 'Recrutement' },
  { id: 'team.manage', label: 'Gérer son équipe de recrutement', group: 'Recrutement' },
  { id: 'candidate.manage_own', label: 'Gérer son profil et ses candidatures', group: 'Candidat' },
  { id: 'training.manage_own', label: 'Gérer ses formations', group: 'Formation' },
  { id: 'services.manage_own', label: 'Gérer ses services', group: 'Services' },
] as const
export type DemoPermissionId = typeof demoPermissions[number]['id']
export type DemoRole = { id: string; label: string; description: string; permissions: DemoPermissionId[] }
export const demoRoles: DemoRole[] = [
  { id: 'super_admin', label: 'Super administrateur', description: 'Configuration et supervision de la plateforme.', permissions: demoPermissions.map(p => p.id) },
  { id: 'admin', label: 'Administrateur', description: 'Administration et modération de la plateforme.', permissions: ['users.view', 'users.manage', 'audit.view', 'jobs.moderate'] },
  { id: 'recruitment_manager', label: 'Responsable recrutement', description: 'Pilotage du recrutement et de son équipe.', permissions: ['recruitment.manage', 'team.manage'] },
  { id: 'recruiter', label: 'Recruteur', description: 'Gestion des offres et candidatures de son entreprise.', permissions: ['recruitment.manage'] },
  { id: 'candidate', label: 'Candidat', description: 'Gestion de son profil et de ses candidatures.', permissions: ['candidate.manage_own'] },
  { id: 'trainer', label: 'Formateur', description: 'Gestion de ses formations.', permissions: ['training.manage_own'] },
  { id: 'service_provider', label: 'Prestataire de services', description: 'Gestion de ses offres de services.', permissions: ['services.manage_own'] },
]
export const demoUserRoles: Record<string, string> = { 'usr-001': 'candidate', 'usr-002': 'recruiter', 'usr-003': 'trainer', 'usr-004': 'candidate' }
