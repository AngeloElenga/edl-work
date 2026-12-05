import type { Metadata } from 'next'
import Link from 'next/link'
import { ExternalLink } from 'lucide-react'
import { ReasonAction } from '@/components/admin/reason-action'
import { Pagination } from '@/components/common/pagination'
import { PageHeader } from '@/components/espace/page-header'
import { Alert } from '@/components/ui/alert'
import { formatDateTime } from '@/lib/format'
import { serverApi } from '@/lib/server/api'
import type { Paginated } from '@/lib/types/api'

export const metadata: Metadata = { title: 'Offres à vérifier' }

type FlaggedJob = {
  id: string
  slug: string
  title: string
  organization: { id: string; name: string }
  risk: 'medium' | 'high'
  reasons: string[]
  reviewed_at: string | null
  published_at: string | null
}

export default async function ModerationPage({ searchParams }: { searchParams: Promise<{ page?: string }> }) {
  const page = Number((await searchParams).page) || 1
  const results = await serverApi<Paginated<FlaggedJob>>(`/admin/jobs/review?page=${page}`)

  return (
    <>
      <PageHeader eyebrow="MODÉRATION" title="Offres à vérifier" description="Offres publiées signalées par l’examen automatique (règles et IA). Rien n’est suspendu automatiquement : vous décidez." />
      {!results && <Alert tone="error">La liste ne peut pas être chargée.</Alert>}
      {results?.data.length === 0 && <p className="rounded-xl border border-border bg-card p-8 text-center text-sm text-muted-foreground">Aucune offre à vérifier.</p>}
      <div className="flex flex-col gap-4">
        {results?.data.map((job) => (
          <article key={job.id} className="rounded-xl border border-border bg-card p-5">
            <div className="flex flex-wrap items-start justify-between gap-3">
              <div>
                <h2 className="font-bold"><Link href={`/emplois/${job.slug}`} target="_blank" className="inline-flex items-center gap-1.5 hover:text-primary">{job.title}<ExternalLink size={14} /></Link></h2>
                <p className="mt-1 text-sm text-muted-foreground"><Link href={`/admin/verifications/${job.organization.id}`} className="hover:text-primary">{job.organization.name}</Link> · publiée {formatDateTime(job.published_at)}</p>
              </div>
              <span className={`rounded-full px-2.5 py-1 text-xs font-semibold ${job.risk === 'high' ? 'bg-destructive/10 text-destructive' : 'bg-amber-50 text-amber-800 dark:bg-amber-500/10 dark:text-amber-300'}`}>{job.risk === 'high' ? 'Risque élevé' : 'Risque moyen'}</span>
            </div>
            <ul className="mt-3 list-disc space-y-1 pl-5 text-sm text-muted-foreground">{job.reasons.map((reason) => <li key={reason}>{reason}</li>)}</ul>
            <div className="mt-4 flex flex-wrap gap-2">
              <ReasonAction label="L’offre est correcte" title="Marquer l’offre comme vérifiée" endpoint={`/admin/jobs/${job.id}/review/clear`} minLength={5} />
              <ReasonAction label="Suspendre l’offre" title="Suspendre l’offre" description="Elle n’est plus visible ; l’organisation voit le motif." endpoint={`/admin/jobs/${job.id}/suspend`} tone="danger" />
            </div>
          </article>
        ))}
      </div>
      {results && <div className="mt-5"><Pagination page={results.meta.current_page} lastPage={results.meta.last_page} href={(p) => `/admin/moderation?page=${p}`} /></div>}
    </>
  )
}
