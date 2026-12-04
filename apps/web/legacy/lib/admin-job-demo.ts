import { adminCollections } from '@/lib/admin-demo'

export type ModerationJob = {
  id: string
  title: string
  organization: string
  location: string
  status: string
  date: string
  contract: string
  workMode: string
  description: string
  responsibilities: string[]
  requirements: string[]
  reviewNote: string
}

const details: Record<string, Omit<ModerationJob, 'id' | 'title' | 'status' | 'date'>> = {
  'job-001': {
    organization: 'Kivu Digital', location: 'Goma', contract: 'CDI', workMode: 'Sur site',
    description: 'Une équipe de communication recherche une personne pour contribuer à la visibilité de ses projets et à la création de contenus.',
    responsibilities: ['Participer à la création de supports de communication.', 'Coordonner les publications avec les équipes internes.', 'Suivre les actions de communication et leurs résultats.'],
    requirements: ['Expérience en communication ou domaine similaire.', 'Bonne capacité rédactionnelle en français.', 'Sens de l’organisation et esprit d’équipe.'],
    reviewNote: 'L’offre est en attente d’examen. Vérifiez la clarté du poste et des informations fournies avant toute décision.',
  },
  'job-002': {
    organization: 'Baobab Conseil', location: 'Kinshasa', contract: 'CDI', workMode: 'Hybride',
    description: 'Rejoignez une équipe numérique pour concevoir des interfaces accessibles et contribuer à des projets web.',
    responsibilities: ['Développer des interfaces web accessibles.', 'Collaborer avec les équipes produit et design.', 'Participer à la qualité et à la maintenance du code.'],
    requirements: ['Expérience en développement frontend.', 'Connaissance de JavaScript et des outils web.', 'Goût pour le travail en équipe.'],
    reviewNote: 'Cette offre de démonstration est déjà publiée.',
  },
  'job-003': {
    organization: 'Horizon Formation', location: 'Lubumbashi', contract: 'CDD', workMode: 'Sur site',
    description: 'Une structure de formation recherche un profil pour accompagner le suivi administratif de ses activités.',
    responsibilities: ['Organiser le suivi administratif des activités.', 'Coordonner les échanges avec les équipes.', 'Préparer et classer les documents de suivi.'],
    requirements: ['Expérience en gestion administrative.', 'Maîtrise des outils bureautiques.', 'Rigueur et sens de la confidentialité.'],
    reviewNote: 'Cette offre de démonstration est déjà publiée.',
  },
}

export const moderationJobs: ModerationJob[] = adminCollections.jobs.records.flatMap(record => {
  const detail = details[record.id]
  return detail ? [{ id: record.id, title: record.name, status: record.status, date: record.date, ...detail }] : []
})
