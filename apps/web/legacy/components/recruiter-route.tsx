import Link from 'next/link'
import { RecruiterShell } from '@/components/recruiter-shell'
import { RecruiterDashboard } from '@/components/recruiter-dashboard'
import { Applications, ApplicationDetail, Candidates, Company, Interviews, Unavailable } from '@/components/recruiter-pages'
import { JobDetail, JobsList, MissingJob } from '@/components/recruiter-jobs'
import { RecruiterJobForm } from '@/components/recruiter-job-form'
import { TeamPage, NotificationsPage, SettingsPage } from '@/components/recruiter-account-pages'
import { recruiterJobs } from '@/lib/recruiter-demo'
import { InterviewCheckInPreview } from '@/components/interview-checkin-preview'
import { InterviewDetailPreview } from '@/components/interview-detail-preview'
import { AccountSecurityPreview } from '@/components/account-security-preview'
import { RecruitmentPipelinePreview } from '@/components/recruitment-pipeline-preview'

export function RecruiterRoute({path,status}:{path:string[];status?:string}) { const [section = 'dashboard',id,action] = path; let title = 'Tableau de bord'; let content:React.ReactNode = <RecruiterDashboard/>;
  if (section === 'jobs') { title = 'Mes offres'; if (id === 'create') content = <RecruiterJobForm/>; else if (id && action === 'edit') { const job = recruiterJobs.find(item => item.id === id); content = job ? <RecruiterJobForm job={job}/> : <MissingJob/> } else content = id ? <JobDetail id={id}/> : <JobsList/> }
  else if (section === 'applications') { title = 'Candidatures'; content = id === 'pipeline' ? <RecruitmentPipelinePreview/> : id ? <ApplicationDetail id={id}/> : <><Applications status={status}/><Link href="/recruiter/applications/pipeline" className="mt-5 inline-flex rounded-lg border border-border bg-card px-4 py-3 text-sm font-semibold text-primary hover:bg-muted">Voir les neuf étapes du MVP</Link></> }
  else if (section === 'candidates') { title = 'Candidats'; content = <Candidates/> }
  else if (section === 'interviews') { title = 'Entretiens'; content = id === 'check-in' ? <InterviewCheckInPreview role="recruiter"/> : id === 'demo' ? <InterviewDetailPreview role="recruiter"/> : <><Interviews/><Link href="/recruiter/interviews/demo" className="mt-5 inline-flex rounded-lg border border-border bg-card px-4 py-3 text-sm font-semibold text-primary hover:bg-muted">Voir les détails et le compte rendu</Link></> }
  else if (section === 'company') { title = 'Mon entreprise'; content = <Company edit={id === 'edit' || id === 'create'} create={id === 'create'}/> }
  else if (section === 'team') { title = 'Mon équipe'; content = <TeamPage/> }
  else if (section === 'notifications') { title = 'Notifications'; content = <NotificationsPage/> }
  else if (section === 'settings') { title = 'Paramètres'; content = id === 'security' ? <AccountSecurityPreview role="recruiter"/> : <><SettingsPage/><Link href="/recruiter/settings/security" className="mt-5 inline-flex rounded-lg border border-border bg-card px-4 py-3 text-sm font-semibold text-primary hover:bg-muted">Sécurité et connexions</Link></> }
  else if (section !== 'dashboard') { title = 'Page indisponible'; content = <Unavailable title={title}/> }
  return <RecruiterShell current={`/recruiter/${path.join('/') || 'dashboard'}`} title={title}>{content}</RecruiterShell>
}
