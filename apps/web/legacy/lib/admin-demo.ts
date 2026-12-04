export type AdminRecord = { id: string; name: string; detail: string; status: string; date: string }
export type AdminCollection = { title: string; description: string; singular: string; records: AdminRecord[] }

export const adminCollections: Record<string, AdminCollection> = {
  users: { title: 'Utilisateurs', description: 'Consultez les profils et leur statut sur la plateforme.', singular: 'utilisateur', records: [
    { id: 'usr-001', name: 'Amina Kabeya', detail: 'Candidate · Kinshasa', status: 'Actif', date: '12 juin 2026' },
    { id: 'usr-002', name: 'David Mbuyi', detail: 'Recruteur · Lubumbashi', status: 'Actif', date: '10 juin 2026' },
    { id: 'usr-003', name: 'Sarah Ilunga', detail: 'Formatrice · Goma', status: 'En attente', date: '8 juin 2026' },
    { id: 'usr-004', name: 'Patrick Kanku', detail: 'Candidat · Kinshasa', status: 'Actif', date: '4 juin 2026' },
  ] },
  organizations: { title: 'Organisations', description: 'Retrouvez les entreprises et structures inscrites.', singular: 'organisation', records: [
    { id: 'org-001', name: 'Kivu Digital', detail: 'Technologie · Goma', status: 'Active', date: '11 juin 2026' },
    { id: 'org-002', name: 'Baobab Conseil', detail: 'Conseil · Kinshasa', status: 'En attente', date: '9 juin 2026' },
    { id: 'org-003', name: 'Horizon Formation', detail: 'Formation · Lubumbashi', status: 'Active', date: '2 juin 2026' },
  ] },
  jobs: { title: 'Offres d’emploi', description: 'Suivez les offres et les contenus à examiner.', singular: 'offre', records: [
    { id: 'job-001', name: 'Chargé de communication', detail: 'Kivu Digital · Goma', status: 'À examiner', date: '14 juin 2026' },
    { id: 'job-002', name: 'Développeur frontend', detail: 'Baobab Conseil · Kinshasa', status: 'Publiée', date: '12 juin 2026' },
    { id: 'job-003', name: 'Responsable administratif', detail: 'Horizon Formation · Lubumbashi', status: 'Publiée', date: '8 juin 2026' },
  ] },
  applications: { title: 'Candidatures', description: 'Vue d’ensemble des candidatures soumises.', singular: 'candidature', records: [
    { id: 'app-001', name: 'Amina Kabeya', detail: 'Développeur frontend', status: 'En cours', date: '14 juin 2026' },
    { id: 'app-002', name: 'Patrick Kanku', detail: 'Responsable administratif', status: 'Reçue', date: '11 juin 2026' },
  ] },
  skills: { title: 'Formations', description: 'Consultez les formations proposées sur la plateforme.', singular: 'formation', records: [
    { id: 'skill-001', name: 'Initiation à la gestion de projet', detail: 'Horizon Formation · En ligne', status: 'Publiée', date: '12 juin 2026' },
    { id: 'skill-002', name: 'Compétences numériques', detail: 'Horizon Formation · Kinshasa', status: 'À examiner', date: '7 juin 2026' },
  ] },
  services: { title: 'Services', description: 'Supervisez les offres de services professionnels.', singular: 'service', records: [
    { id: 'srv-001', name: 'Accompagnement CV', detail: 'Conseil carrière · Kinshasa', status: 'Publié', date: '13 juin 2026' },
    { id: 'srv-002', name: 'Création de site vitrine', detail: 'Numérique · En ligne', status: 'À examiner', date: '9 juin 2026' },
  ] },
  categories: { title: 'Catégories', description: 'Consultez la classification des contenus de la plateforme.', singular: 'catégorie', records: [
    { id: 'cat-001', name: 'Numérique & technologie', detail: 'Emplois et services', status: 'Active', date: '5 juin 2026' },
    { id: 'cat-002', name: 'Gestion & administration', detail: 'Emplois et formations', status: 'Active', date: '5 juin 2026' },
    { id: 'cat-003', name: 'Conseil & accompagnement', detail: 'Services', status: 'Active', date: '5 juin 2026' },
  ] },
  reports: { title: 'Signalements', description: 'Centralisez les éléments signalés pour examen.', singular: 'signalement', records: [
    { id: 'rep-001', name: 'Offre à vérifier', detail: 'Offre d’emploi · Contenu incomplet', status: 'À examiner', date: '14 juin 2026' },
    { id: 'rep-002', name: 'Service signalé', detail: 'Service · Informations à vérifier', status: 'En cours', date: '12 juin 2026' },
  ] },
  roles: { title: 'Rôles', description: 'Consultez les rôles prévus pour la plateforme.', singular: 'rôle', records: [
    { id: 'role-001', name: 'Administrateur', detail: 'Supervision de la plateforme', status: 'Système', date: '1 juin 2026' },
    { id: 'role-002', name: 'Modérateur', detail: 'Examen des contenus et signalements', status: 'Système', date: '1 juin 2026' },
    { id: 'role-003', name: 'Recruteur', detail: 'Gestion du recrutement', status: 'Système', date: '1 juin 2026' },
    { id: 'role-004', name: 'Candidat', detail: 'Recherche et candidatures', status: 'Système', date: '1 juin 2026' },
  ] },
  permissions: { title: 'Permissions', description: 'Référentiel indicatif des accès, à appliquer côté serveur.', singular: 'permission', records: [
    { id: 'perm-001', name: 'users.view', detail: 'Consulter les utilisateurs', status: 'Lecture', date: '1 juin 2026' },
    { id: 'perm-002', name: 'jobs.moderate', detail: 'Modérer les offres', status: 'Modification', date: '1 juin 2026' },
    { id: 'perm-003', name: 'roles.manage', detail: 'Gérer les rôles et permissions', status: 'Modification', date: '1 juin 2026' },
    { id: 'perm-004', name: 'audit.view', detail: 'Consulter le journal d’audit', status: 'Lecture', date: '1 juin 2026' },
  ] },
  'audit-logs': { title: 'Journal d’audit', description: 'Consultez les événements récents de la plateforme.', singular: 'événement', records: [
    { id: 'log-001', name: 'Offre soumise à examen', detail: 'Modération · job-001', status: 'Création', date: '14 juin 2026' },
    { id: 'log-002', name: 'Nouvelle organisation inscrite', detail: 'Organisations · org-002', status: 'Création', date: '9 juin 2026' },
    { id: 'log-003', name: 'Profil utilisateur créé', detail: 'Utilisateurs · usr-003', status: 'Création', date: '8 juin 2026' },
  ] },
}

// Read-only permissions for fictional preview data, not an authenticated session.
export const demoAdminPermissions = new Set(['dashboard.view', ...Object.keys(adminCollections).map(key => `${key}.view`), 'settings.view'])
export const canViewAdminSection = (section: string) => demoAdminPermissions.has(`${section}.view`)

export const adminMetrics = [
  { label: 'Utilisateurs', value: '1 284', hint: 'comptes inscrits', href: '/admin/users' },
  { label: 'Candidats actifs', value: '936', hint: 'profils actifs', href: '/admin/users' },
  { label: 'Entreprises', value: '148', hint: 'organisations inscrites', href: '/admin/organizations' },
  { label: 'Offres publiées', value: '326', hint: 'opportunités en ligne', href: '/admin/jobs' },
  { label: 'Candidatures', value: '2 407', hint: 'candidatures reçues', href: '/admin/applications' },
  { label: 'Formations', value: '64', hint: 'formations proposées', href: '/admin/skills' },
  { label: 'Prestataires', value: '87', hint: 'professionnels inscrits', href: '/admin/services' },
]
export const adminActivity = [
  { title: 'Une offre attend votre attention', detail: 'Chargé de communication · Kivu Digital', time: 'Aujourd’hui', href: '/admin/jobs/job-001' },
  { title: 'Un nouveau signalement a été reçu', detail: 'Offre d’emploi · Contenu incomplet', time: 'Aujourd’hui', href: '/admin/reports/rep-001' },
  { title: 'Une organisation a rejoint la plateforme', detail: 'Baobab Conseil · Kinshasa', time: 'Il y a 2 jours', href: '/admin/organizations' },
]
export const adminChartData = [
  { month: 'Jan.', utilisateurs: 110, candidatures: 80 }, { month: 'Fév.', utilisateurs: 145, candidatures: 115 }, { month: 'Mars', utilisateurs: 130, candidatures: 140 }, { month: 'Avr.', utilisateurs: 175, candidatures: 125 }, { month: 'Mai', utilisateurs: 205, candidatures: 170 }, { month: 'Juin', utilisateurs: 240, candidatures: 205 },
]
