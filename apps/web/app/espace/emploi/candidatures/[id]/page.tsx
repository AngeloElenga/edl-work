import type { Metadata } from 'next'
import Link from 'next/link'
import { notFound } from 'next/navigation'
import { ArrowLeft, Check, FileText } from 'lucide-react'
import { ApplicationStatusBadge } from '@/components/espace/application-status-badge'
import { WithdrawApplication } from '@/components/espace/withdraw-application'
import { formatDate, formatDateTime } from '@/lib/format'
import { serverData } from '@/lib/server/api'
import type { MyApplication } from '@/lib/types/applications'
import { cn } from '@/lib/utils'

export const metadata: Metadata = { title: 'Candidature' }

/** Étapes visibles par le candidat (les 9 étapes du pipeline). */
const STEPS = ['Envoyée', 'Présélection', 'Évaluation', 'Entretien programmé', 'Entretien effectué', 'Sélection finale', 'Offre', 'Recruté']

export default async function ApplicationPage({ params }: { params: Promise<{ id: string }> }) {
  const application = await serverData<MyApplication>(`/me/applications/${encodeURIComponent((await params).id)}`)
  if (!application) notFound()

  const ended = application.is_final && application.status !== 'hired'

  return (
    <div className="space-y-6">
      <Link href="/espace/emploi/candidatures" className="inline-flex items-center gap-1 text-sm font-medium text-muted-foreground hover:text-foreground">
        <ArrowLeft className="size-4" aria-hidden /> Mes candidatures
      </Link>

      <header className="flex flex-wrap items-start justify-between gap-4 rounded-xl border border-border bg-card p-6">
        <div>
          <h1 className="text-2xl font-bold tracking-tight">{application.job.title}</h1>
          <p className="mt-1 text-muted-foreground">
            <Link href={`/entreprises/${application.job.organization_slug}`} className="hover:text-primary">{application.job.organization}</Link>
            {' · '}envoyée le {formatDate(application.applied_at)}
          </p>
          <Link href={`/emplois/${application.job.slug}`} className="mt-2 inline-block text-sm font-semibold text-primary hover:underline">Revoir l’offre</Link>
        </div>
        <ApplicationStatusBadge status={application.status} label={application.status_label} />
      </header>

      <section className="rounded-xl border border-border bg-card p-6">
        <h2 className="font-semibold">Avancement</h2>
        {ended ? (
          <p className="mt-3 text-sm text-muted-foreground">{application.status_label}{application.status_changed_at && ` le ${formatDate(application.status_changed_at)}`}.</p>
        ) : (
          <ol className="mt-4 space-y-3">
            {STEPS.map((label, index) => {
              const step = index + 1
              const done = step < application.stage || application.status === 'hired'
              const current = step === application.stage && application.status !== 'hired'
              return (
                <li key={label} className="flex items-center gap-3">
                  <span className={cn('flex size-7 items-center justify-center rounded-full border text-xs font-bold', done && 'border-primary bg-primary text-primary-foreground', current && 'border-primary text-primary', !done && !current && 'border-border text-muted-foreground')}>
                    {done ? <Check className="size-4" aria-hidden /> : step}
                  </span>
                  <span className={cn('text-sm', current ? 'font-semibold' : done ? '' : 'text-muted-foreground')}>{label}</span>
                </li>
              )
            })}
          </ol>
        )}
        {application.timeline && application.timeline.length > 0 && (
          <div className="mt-6 border-t border-border pt-4">
            <h3 className="text-sm font-semibold">Historique</h3>
            <ul className="mt-2 space-y-1 text-sm text-muted-foreground">
              {application.timeline.map((entry, i) => <li key={i}>{formatDateTime(entry.at)} — {entry.status_label}</li>)}
            </ul>
          </div>
        )}
      </section>

      {(application.resume || application.cover_letter) && (
        <section className="space-y-4 rounded-xl border border-border bg-card p-6">
          <h2 className="font-semibold">Ce que vous avez envoyé</h2>
          {application.resume && <p className="flex items-center gap-2 text-sm"><FileText className="size-4 text-primary" aria-hidden />{application.resume.title ?? application.resume.original_name}</p>}
          {application.cover_letter && <p className="whitespace-pre-line text-sm leading-relaxed text-foreground/85">{application.cover_letter}</p>}
        </section>
      )}

      {!application.is_final && <WithdrawApplication id={application.id} jobTitle={application.job.title} />}
    </div>
  )
}
