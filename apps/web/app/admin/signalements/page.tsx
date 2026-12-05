import type { Metadata } from 'next'
import Link from 'next/link'
import { ReasonAction } from '@/components/admin/reason-action'
import { ReportHandler } from '@/components/admin/report-handler'
import { Pagination } from '@/components/common/pagination'
import { PageHeader } from '@/components/espace/page-header'
import { Alert } from '@/components/ui/alert'
import { formatDateTime } from '@/lib/format'
import { serverApi } from '@/lib/server/api'
import { getCurrentUser } from '@/lib/server/session'
import type { Paginated } from '@/lib/types/api'
import type { AdminReport } from '@/lib/types/admin'

export const metadata: Metadata = { title: 'Signalements' }

const FILTERS = [{ value: 'open', label: 'À traiter' }, { value: 'resolved', label: 'Résolus' }, { value: 'dismissed', label: 'Non fondés' }]
const SUBJECT = { user: 'Profil', organization: 'Organisation', job: 'Offre', course: 'Formation' }

function subjectLink(report: AdminReport): string | null {
  if (!report.subject) return null
  if (report.subject.type === 'user') return `/admin/utilisateurs/${report.subject.id}`
  if (report.subject.type === 'organization') return `/admin/verifications/${report.subject.id}`
  if (report.subject.type === 'course' && report.subject.slug) return `/formations/${report.subject.slug}`
  return null
}

export default async function ReportsPage({ searchParams }: { searchParams: Promise<{ statut?: string; page?: string }> }) {
  const { statut, page } = await searchParams
  const status = FILTERS.some((item) => item.value === statut) ? statut! : 'open'
  const [me, results] = await Promise.all([getCurrentUser(), serverApi<Paginated<AdminReport>>(`/admin/reports?status=${status}&page=${Number(page) || 1}`)])
  const canModerate = me?.permissions.includes('jobs.moderate') ?? false
  const canModerateContent = me?.permissions.includes('content.moderate') ?? false

  return (
    <>
      <PageHeader eyebrow="MODÉRATION" title="Signalements" description="Les plus anciens d’abord. L’auteur d’un signalement n’est jamais révélé à la personne signalée." />
      <nav aria-label="Filtrer" className="mb-5 inline-flex gap-1 rounded-lg bg-muted p-1">
        {FILTERS.map((filter) => (
          <Link key={filter.value} href={`/admin/signalements?statut=${filter.value}`} aria-current={status === filter.value ? 'page' : undefined}
            className="rounded-md px-3 py-1.5 text-sm font-semibold text-muted-foreground aria-[current=page]:bg-card aria-[current=page]:text-primary aria-[current=page]:shadow-sm">{filter.label}</Link>
        ))}
      </nav>
      {!results && <Alert tone="error">Les signalements ne peuvent pas être chargés.</Alert>}
      {results?.data.length === 0 && <p className="rounded-xl border border-border bg-card p-8 text-center text-sm text-muted-foreground">Aucun signalement.</p>}
      <div className="flex flex-col gap-4">
        {results?.data.map((report) => {
          const link = subjectLink(report)
          return (
            <article key={report.id} className="rounded-xl border border-border bg-card p-5">
              <div className="flex flex-wrap items-start justify-between gap-3">
                <div>
                  <p className="text-xs font-bold tracking-wider text-primary">{report.subject ? SUBJECT[report.subject.type].toUpperCase() : 'ÉLÉMENT SUPPRIMÉ'} · {report.reason_label.toUpperCase()}</p>
                  <h2 className="mt-1 font-bold">{report.subject ? (link ? <Link href={link} className="hover:text-primary">{report.subject.label}</Link> : report.subject.label) : '—'}</h2>
                  <p className="mt-1 text-xs text-muted-foreground">Signalé {formatDateTime(report.created_at)} par {report.reporter ? `${report.reporter.full_name} (${report.reporter.edl_id})` : 'un compte supprimé'}</p>
                </div>
                {report.open_reports_on_subject > 1 && <span className="rounded-full bg-destructive/10 px-2.5 py-1 text-xs font-semibold text-destructive">{report.open_reports_on_subject} signalements ouverts</span>}
              </div>
              {report.description && <p className="mt-3 whitespace-pre-line rounded-lg bg-muted p-3 text-sm">{report.description}</p>}
              {report.subject?.type === 'job' && canModerate && report.status === 'open' && (
                <div className="mt-3 flex flex-wrap gap-2">
                  <ReasonAction label="Suspendre l’offre" title="Suspendre l’offre" description="Elle n’est plus visible ; l’organisation voit le motif." endpoint={`/admin/jobs/${report.subject.id}/suspend`} tone="danger" />
                  <ReasonAction label="Rétablir l’offre" title="Rétablir l’offre" endpoint={`/admin/jobs/${report.subject.id}/restore`} minLength={5} />
                </div>
              )}
              {report.subject?.type === 'course' && canModerateContent && report.status === 'open' && (
                <div className="mt-3 flex flex-wrap gap-2">
                  <ReasonAction label="Suspendre la formation" title="Suspendre la formation" description="Elle disparaît du catalogue ; l’organisme voit le motif. Les inscrits gardent leur accès." endpoint={`/admin/courses/${report.subject.id}/suspend`} tone="danger" />
                  <ReasonAction label="Rétablir la formation" title="Rétablir la formation" endpoint={`/admin/courses/${report.subject.id}/restore`} minLength={5} />
                </div>
              )}
              {report.status === 'open'
                ? <ReportHandler reportId={report.id} />
                : <p className="mt-3 text-sm text-muted-foreground">{report.status_label} par {report.handled_by} le {formatDateTime(report.handled_at)} : {report.resolution_note}</p>}
            </article>
          )
        })}
      </div>
      {results && <div className="mt-5"><Pagination page={results.meta.current_page} lastPage={results.meta.last_page} href={(p) => `/admin/signalements?statut=${status}&page=${p}`} /></div>}
    </>
  )
}
