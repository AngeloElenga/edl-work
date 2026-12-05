import type { Metadata } from 'next'
import Link from 'next/link'
import { notFound } from 'next/navigation'
import { Download, Mail, MapPin, Phone } from 'lucide-react'
import { ApplicationStatusBadge } from '@/components/espace/application-status-badge'
import { Avatar } from '@/components/espace/avatar'
import { EducationItem, ExperienceItem } from '@/components/espace/career-items'
import { BackLink, Section } from '@/components/espace/ui'
import { MatchCard } from '@/components/jobs/match-card'
import { ApplicationSummary } from '@/components/recruitment/application-summary'
import { ProposeInterview } from '@/components/recruitment/propose-interview'
import { StatusForm } from '@/components/recruitment/status-form'
import { formatDate, formatDateTime } from '@/lib/format'
import { serverData } from '@/lib/server/api'
import { getManagedOrganization } from '@/lib/server/organization'
import { getManagedJob } from '@/lib/server/recruitment'
import type { City } from '@/lib/types/jobs'
import type { ReviewedApplication } from '@/lib/types/recruitment'
import { placeLabel } from '@/lib/geo'

export const metadata: Metadata = { title: 'Candidature' }

export default async function ReviewApplicationPage({ params }: { params: Promise<{ id: string; applicationId: string }> }) {
  const { id, applicationId } = await params
  const [organization, application, cities] = await Promise.all([
    getManagedOrganization(id),
    serverData<ReviewedApplication>(`/manage/applications/${encodeURIComponent(applicationId)}`),
    serverData<City[]>('/geo/cities', { auth: false, revalidate: 3600 }),
  ])
  if (!organization || !application) notFound()
  const job = await getManagedJob(application.job.id)
  const candidate = application.candidate
  const canInterview = !['withdrawn', 'rejected', 'closed', 'hired'].includes(application.status)

  return (
    <>
      <BackLink href={`/espace/organisations/${organization.id}/offres/${application.job.id}/candidatures`}>Candidatures · {application.job.title}</BackLink>
      <div className="mt-6 grid grid-cols-1 items-start gap-5 xl:grid-cols-[minmax(0,1.65fr)_minmax(300px,1fr)]">
        <div className="flex flex-col gap-5">
          <section className="rounded-xl border border-border bg-card p-6">
            <div className="flex flex-wrap items-start gap-4">
              <Avatar name={candidate.full_name} url={candidate.avatar_url} className="size-16 rounded-2xl border-0 text-xl" />
              <div className="min-w-0 flex-1">
                <h2 className="text-2xl font-bold">{candidate.full_name}</h2>
                {candidate.headline && <p className="mt-1 text-sm text-muted-foreground">{candidate.headline}</p>}
                <p className="mt-2 text-xs text-muted-foreground"><span className="font-mono">{candidate.edl_id}</span> · {candidate.trust_level}{candidate.availability && ` · ${candidate.availability}`}</p>
              </div>
              <ApplicationStatusBadge status={application.status} label={application.status_label} />
            </div>
            <div className="mt-5 flex flex-wrap gap-x-6 gap-y-2 border-t border-border pt-4 text-sm text-muted-foreground">
              {candidate.phone && <a href={`tel:${candidate.phone}`} className="flex items-center gap-2 hover:text-primary"><Phone size={15} />{candidate.phone}</a>}
              {candidate.email && <a href={`mailto:${candidate.email}`} className="flex items-center gap-2 hover:text-primary"><Mail size={15} />{candidate.email}</a>}
              {placeLabel(candidate) && <span className="flex items-center gap-2"><MapPin size={15} />{placeLabel(candidate)}</span>}
            </div>
            <div className="mt-4 flex flex-wrap gap-2">
              {application.has_resume && <a href={`/bff/manage/applications/${application.id}/resume`} className="inline-flex items-center gap-2 rounded-lg border border-border px-4 py-3 text-sm font-semibold hover:bg-muted"><Download size={16} />Télécharger le CV</a>}
              <Link href={`/profils/${candidate.edl_id}`} target="_blank" className="inline-flex items-center gap-2 rounded-lg border border-border px-4 py-3 text-sm font-semibold hover:bg-muted">Profil public</Link>
            </div>
          </section>

          {(application.cover_letter || application.answers.some(Boolean)) && (
            <Section title="Message du candidat">
              {application.cover_letter && <p className="mt-4 whitespace-pre-line text-sm leading-7 text-muted-foreground">{application.cover_letter}</p>}
              {job?.questions.map((question) => application.answers[question.index] ? (
                <div key={question.index} className="mt-4 border-t border-border pt-4 text-sm">
                  <p className="font-semibold">{question.label}</p>
                  <p className="mt-1 whitespace-pre-line text-muted-foreground">{application.answers[question.index]}</p>
                </div>
              ) : null)}
            </Section>
          )}

          {candidate.experiences.length > 0 && <Section title="Expériences"><div className="mt-5 flex flex-col gap-6">{candidate.experiences.map((item) => <ExperienceItem key={item.id} experience={item} />)}</div></Section>}
          {candidate.educations.length > 0 && <Section title="Formation"><div className="mt-5 flex flex-col gap-6">{candidate.educations.map((item) => <EducationItem key={item.id} education={item} />)}</div></Section>}
          {candidate.skills.length > 0 && <Section title="Compétences"><div className="mt-4 flex flex-wrap gap-2">{candidate.skills.map((skill) => <span key={skill} className="rounded-lg bg-secondary px-3 py-2 text-xs font-semibold text-primary">{skill}</span>)}</div></Section>}
        </div>

        <div className="flex flex-col gap-5 xl:sticky xl:top-6">
          {application.match && <MatchCard match={application.match} />}
          <ApplicationSummary applicationId={application.id} />
          <Section title="Décision"><div className="mt-4"><StatusForm application={application} /></div></Section>
          {canInterview && <Section title="Entretien"><div className="mt-4"><ProposeInterview applicationId={application.id} organizationId={organization.id} cities={cities ?? []} /></div></Section>}
          <Section title="Historique">
            <ul className="mt-4 space-y-3 text-sm">
              <li className="text-muted-foreground">Reçue le {formatDate(application.applied_at)}</li>
              {[...(application.history ?? [])].reverse().map((entry, index) => (
                <li key={index} className="border-t border-border pt-3">
                  <p className="font-semibold">{entry.to_label}</p>
                  <p className="text-xs text-muted-foreground">{formatDateTime(entry.at)}{entry.by && ` · ${entry.by}`}</p>
                  {entry.comment && <p className="mt-1 whitespace-pre-line text-muted-foreground">{entry.comment}</p>}
                </li>
              ))}
            </ul>
          </Section>
        </div>
      </div>
    </>
  )
}
