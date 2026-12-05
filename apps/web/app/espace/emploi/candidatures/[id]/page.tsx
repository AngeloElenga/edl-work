import type { Metadata } from 'next'
import Link from 'next/link'
import { notFound } from 'next/navigation'
import { CheckCircle2, FileText } from 'lucide-react'
import { ApplicationStatusBadge } from '@/components/espace/application-status-badge'
import { BackLink, Section } from '@/components/espace/ui'
import { WithdrawApplication } from '@/components/espace/withdraw-application'
import { formatDate, formatDateTime, initials } from '@/lib/format'
import { serverData } from '@/lib/server/api'
import type { MyApplication } from '@/lib/types/applications'

export const metadata: Metadata = { title: 'Candidature' }

export default async function ApplicationPage({ params }: { params: Promise<{ id: string }> }) {
  const application = await serverData<MyApplication>(`/me/applications/${encodeURIComponent((await params).id)}`)
  if (!application) notFound()

  const timeline = [...(application.timeline ?? [])].reverse()

  return (
    <>
      <BackLink href="/espace/emploi/candidatures">Retour aux candidatures</BackLink>
      <div className="mt-6 grid grid-cols-1 items-start gap-5 xl:grid-cols-[minmax(0,1.65fr)_minmax(280px,1fr)]">
        <div className="flex flex-col gap-5">
          <section className="rounded-xl border border-border bg-card p-6">
            <div className="flex flex-wrap items-start gap-4">
              <span className="flex size-14 items-center justify-center rounded-xl bg-secondary text-sm font-bold text-primary">{initials(application.job.organization)}</span>
              <div className="min-w-0 flex-1">
                <p className="text-xs font-semibold text-primary">CANDIDATURE</p>
                <h1 className="mt-2 text-2xl font-bold">{application.job.title}</h1>
                <p className="mt-2 text-sm text-muted-foreground"><Link href={`/entreprises/${application.job.organization_slug}`} className="hover:text-primary">{application.job.organization}</Link> · <Link href={`/emplois/${application.job.slug}`} className="text-primary">Revoir l’offre</Link></p>
              </div>
              <ApplicationStatusBadge status={application.status} label={application.status_label} />
            </div>
          </section>

          <Section title="Suivi de candidature" description="Vous êtes prévenu à chaque nouvelle étape.">
            <div className="mt-6 flex flex-col">
              {timeline.map((event, i) => (
                <div key={`${event.status}-${i}`} className="flex gap-4">
                  <div className="flex flex-col items-center">
                    <span className={`flex size-8 shrink-0 items-center justify-center rounded-full ${i === 0 ? 'bg-primary text-primary-foreground' : 'bg-secondary text-primary'}`}><CheckCircle2 size={16} /></span>
                    {i < timeline.length - 1 && <span className="min-h-10 w-px flex-1 bg-border" />}
                  </div>
                  <div className="pb-6">
                    <h3 className="text-sm font-bold">{event.status_label}</h3>
                    <p className="mt-1 text-xs text-muted-foreground">{formatDateTime(event.at)}</p>
                  </div>
                </div>
              ))}
              {timeline.length === 0 && <p className="text-sm text-muted-foreground">Candidature envoyée le {formatDate(application.applied_at)}.</p>}
            </div>
          </Section>

          {(application.resume || application.cover_letter) && (
            <Section title="Ce que vous avez envoyé">
              {application.resume && <p className="mt-4 flex items-center gap-2 text-sm"><FileText size={16} className="text-primary" />{application.resume.title ?? application.resume.original_name}</p>}
              {application.cover_letter && <p className="mt-4 whitespace-pre-line text-sm leading-7 text-muted-foreground">{application.cover_letter}</p>}
            </Section>
          )}
        </div>

        <Section title="Détails">
          <div className="mt-5 flex flex-col gap-4 text-sm">
            <div><p className="text-muted-foreground">Date de candidature</p><p className="mt-1 font-semibold">{formatDate(application.applied_at)}</p></div>
            <div><p className="text-muted-foreground">Statut actuel</p><div className="mt-2"><ApplicationStatusBadge status={application.status} label={application.status_label} /></div></div>
            {!application.is_final && (
              <div className="border-t border-border pt-4">
                <p className="mb-3 leading-6 text-muted-foreground">Vous n’êtes plus intéressé ? Vous pouvez retirer votre candidature.</p>
                <WithdrawApplication id={application.id} jobTitle={application.job.title} />
              </div>
            )}
          </div>
        </Section>
      </div>
    </>
  )
}
