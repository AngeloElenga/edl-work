import { adminCollections } from '@/lib/admin-demo'

export type DemoReport = {
  id: string
  title: string
  status: string
  date: string
  contentType: string
  contentTitle: string
  contentHref: string
  contentLinkLabel: string
  reason: string
  description: string
  context: string
}

const details: Record<string, Omit<DemoReport, 'id' | 'title' | 'status' | 'date'>> = {
  'rep-001': {
    contentType: 'Offre d’emploi',
    contentTitle: 'Chargé de communication · Kivu Digital',
    contentHref: '/admin/jobs/job-001',
    contentLinkLabel: 'Consulter l’offre',
    reason: 'Contenu incomplet',
    description: 'Le signalement indique que certaines informations utiles au sujet du poste devraient être précisées.',
    context: 'Vérifiez le contenu de l’offre et les informations communiquées par le recruteur avant de décider de la suite.',
  },
  'rep-002': {
    contentType: 'Service',
    contentTitle: 'Création de site vitrine',
    contentHref: '/admin/services',
    contentLinkLabel: 'Consulter les services',
    reason: 'Informations à vérifier',
    description: 'Le signalement demande une vérification des informations présentées dans cette offre de service.',
    context: 'L’examen de ce signalement fictif est déjà en cours. Consultez les services pour retrouver le contenu concerné.',
  },
}

export const demoReports: DemoReport[] = adminCollections.reports.records.flatMap(record => {
  const detail = details[record.id]
  return detail ? [{ id: record.id, title: record.name, status: record.status, date: record.date, ...detail }] : []
})
