export type RecruitmentStatus = 'Nouvelles candidatures' | 'En examen' | 'Présélectionnées' | 'Entretien' | 'Acceptées' | 'Refusées'
export const recruitmentStatuses: RecruitmentStatus[] = ['Nouvelles candidatures', 'En examen', 'Présélectionnées', 'Entretien', 'Acceptées', 'Refusées']
export type RecruiterJob = { id: string; title: string; location: string; contract: string; mode: string; status: 'Publiée' | 'Brouillon'; date: string; description: string }
export const recruiterJobs: RecruiterJob[] = [
  { id: 'chef-de-projet', title: 'Chef de projet digital', location: 'Kinshasa', contract: 'CDI', mode: 'Hybride', status: 'Publiée', date: '12 nov. 2026', description: 'Coordonnez des projets numériques et accompagnez les équipes dans la réalisation de solutions utiles.' },
  { id: 'responsable-marketing', title: 'Responsable marketing', location: 'Kinshasa', contract: 'Temps plein', mode: 'Sur site', status: 'Publiée', date: '08 nov. 2026', description: 'Pilotez des initiatives marketing au service de la croissance de notre entreprise.' },
  { id: 'analyste-donnees', title: 'Analyste de données', location: 'Lubumbashi', contract: 'CDI', mode: 'Hybride', status: 'Brouillon', date: '02 nov. 2026', description: 'Transformez les données en informations utiles pour les équipes.' },
]
export type RecruiterApplication = { id: string; name: string; initials: string; role: string; jobId: string; status: RecruitmentStatus; date: string; location: string; skills: string[]; summary: string }
export const recruiterApplications: RecruiterApplication[] = [
  { id: 'amina', name: 'Amina Kabeya', initials: 'AK', role: 'Cheffe de projet digital', jobId: 'chef-de-projet', status: 'Nouvelles candidatures', date: '18 nov. 2026', location: 'Kinshasa', skills: ['Gestion de projet', 'Agile', 'Communication'], summary: 'Professionnelle du numérique, avec une expérience en coordination de projets et en collaboration d’équipe.' },
  { id: 'david', name: 'David Mwamba', initials: 'DM', role: 'Coordinateur de projet', jobId: 'chef-de-projet', status: 'Nouvelles candidatures', date: '17 nov. 2026', location: 'Kinshasa', skills: ['Coordination', 'Organisation', 'Digital'], summary: 'Profil orienté gestion de projet et accompagnement des équipes.' },
  { id: 'sarah', name: 'Sarah Ilunga', initials: 'SI', role: 'Chargée de marketing', jobId: 'responsable-marketing', status: 'En examen', date: '16 nov. 2026', location: 'Kinshasa', skills: ['Marketing digital', 'Stratégie', 'Communication'], summary: 'Professionnelle du marketing attachée à la créativité et aux résultats.' },
  { id: 'patrick', name: 'Patrick Mbuyi', initials: 'PM', role: 'Chef de projet', jobId: 'chef-de-projet', status: 'Présélectionnées', date: '14 nov. 2026', location: 'Lubumbashi', skills: ['Gestion de projet', 'Agile', 'Leadership'], summary: 'Profil expérimenté dans la coordination de projets et le travail en équipe.' },
  { id: 'nadia', name: 'Nadia Tshibola', initials: 'NT', role: 'Responsable marketing', jobId: 'responsable-marketing', status: 'Entretien', date: '12 nov. 2026', location: 'Kinshasa', skills: ['Marketing', 'Stratégie', 'Gestion d’équipe'], summary: 'Professionnelle de la communication et du développement de marques.' },
]
export function jobFor(id: string) { return recruiterJobs.find(job => job.id === id) }
export function countForJob(id: string) { return recruiterApplications.filter(application => application.jobId === id).length }
