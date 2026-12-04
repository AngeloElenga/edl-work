import { BookOpen, BriefcaseBusiness, Building2, CircleUserRound, Wrench, type LucideIcon } from 'lucide-react'

/** Formations présentées en aperçu, en attendant l'ouverture du catalogue. */
export const PREVIEW_COURSES = [
  { title: 'Les fondamentaux de la gestion de projet', category: 'GESTION DE PROJET', detail: 'Développez les compétences pour mener vos projets avec confiance.', duration: '6 modules' },
  { title: 'Marketing digital : les essentiels', category: 'MARKETING', detail: 'Découvrez les outils et méthodes pour construire votre présence en ligne.', duration: '5 modules' },
  { title: 'Construire son identité professionnelle', category: 'CARRIÈRE', detail: 'Valorisez votre parcours et faites ressortir vos talents.', duration: '4 modules' },
]

export type DiscoverKind = 'emplois' | 'formations' | 'services' | 'identite' | 'a-propos' | 'tarifs' | 'contact'

export const DISCOVER: Record<DiscoverKind, { label: string; title: string; description: string; icon: LucideIcon; meta: string }> = {
  emplois: { label: 'EMPLOIS', title: 'Trouvez votre prochaine opportunité.', description: 'Les offres d’emploi ouvriront très bientôt. Créez votre compte pour être prêt à postuler.', icon: BriefcaseBusiness, meta: 'Emplois' },
  formations: { label: 'FORMATIONS', title: 'Apprendre aujourd’hui, avancer demain.', description: 'Développez vos compétences et préparez les prochaines étapes de votre parcours.', icon: BookOpen, meta: 'Formations' },
  services: { label: 'SERVICES', title: 'Le bon savoir-faire pour vos projets.', description: 'Découvrez un espace pensé pour connecter professionnels et clients.', icon: Wrench, meta: 'Services' },
  identite: { label: 'IDENTITÉ PROFESSIONNELLE', title: 'Votre parcours mérite d’être reconnu.', description: 'Un espace pour valoriser vos expériences, compétences et réalisations.', icon: CircleUserRound, meta: 'Identité professionnelle' },
  'a-propos': { label: 'À PROPOS', title: 'Connecter les compétences aux opportunités.', description: 'Une initiative d’Electronic Digital Lab, pensée pour rapprocher les talents et les opportunités en RDC.', icon: Building2, meta: 'À propos' },
  tarifs: { label: 'TARIFS', title: 'Une plateforme pensée pour vos ambitions.', description: 'Les offres et tarifs seront communiqués lors du lancement.', icon: BriefcaseBusiness, meta: 'Tarifs' },
  contact: { label: 'CONTACT', title: 'Parlons de vos projets.', description: 'Les coordonnées de contact seront disponibles lors du lancement de la plateforme.', icon: CircleUserRound, meta: 'Contact' },
}
