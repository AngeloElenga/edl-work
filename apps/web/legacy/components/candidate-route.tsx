import { CandidateShell } from '@/components/candidate-shell'
import { CandidateDashboard } from '@/components/candidate-dashboard'
import Link from 'next/link'
import { ApplicationDetail, ApplicationsPage, CandidateProfile, Interviews, SavedJobs, Unavailable } from '@/components/candidate-pages'
import { CandidateNotifications, CandidateProfileEdit, CandidateSettings } from '@/components/candidate-account-pages'
import { InterviewCheckInPreview } from '@/components/interview-checkin-preview'
import { CandidateCareerPreview } from '@/components/candidate-career-preview'
import { AccountSecurityPreview } from '@/components/account-security-preview'
import { InterviewDetailPreview } from '@/components/interview-detail-preview'

export function CandidateRoute({ path, status }: { path: string[]; status?: string }) { const [section = 'dashboard', id] = path; let title = 'Tableau de bord'; let content: React.ReactNode = <CandidateDashboard/>;
  if (section === 'profile') { title = 'Mon profil'; content = id === 'edit' ? <CandidateProfileEdit/> : <CandidateProfile/> }
  else if (section === 'applications') { title = 'Mes candidatures'; content = id ? <ApplicationDetail id={id}/> : <ApplicationsPage status={status}/> }
  else if (section === 'saved-jobs') { title = 'Emplois enregistrés'; content = <SavedJobs/> }
  else if (section === 'interviews') { title = 'Mes entretiens'; content = id === 'check-in' ? <InterviewCheckInPreview role="candidate"/> : id === 'demo' ? <InterviewDetailPreview role="candidate"/> : <><Interviews/><Link href="/candidate/interviews/demo" className="mt-5 inline-flex rounded-lg border border-border bg-card px-4 py-3 text-sm font-semibold text-primary hover:bg-muted">Voir les détails de l’entretien</Link></> }
  else if (section === 'experiences' || section === 'education' || section === 'skills' || section === 'documents' || section === 'resume') { const titles = { experiences:'Mes expériences', education:'Ma formation', skills:'Mes compétences', documents:'Mes documents', resume:'Mon CV' }; title = titles[section]; content = <CandidateCareerPreview kind={section} action={id}/> }
  else if (section === 'notifications') { title = 'Notifications'; content = <CandidateNotifications/> }
  else if (section === 'settings') { title = 'Paramètres'; content = id === 'security' ? <AccountSecurityPreview role="candidate"/> : <><CandidateSettings/><Link href="/candidate/settings/security" className="mt-5 inline-flex rounded-lg border border-border bg-card px-4 py-3 text-sm font-semibold text-primary hover:bg-muted">Sécurité et connexions</Link></> }
  else if (section !== 'dashboard') { title = 'Page indisponible'; content = <Unavailable title={title}/> }
  return <CandidateShell current={`/candidate/${path.join('/') || 'dashboard'}`} title={title}>{content}</CandidateShell>
}
