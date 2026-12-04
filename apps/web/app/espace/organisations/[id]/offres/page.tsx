import type { Metadata } from 'next'
import Link from 'next/link'
import { notFound } from 'next/navigation'
import { ChevronRight, Eye, FileText, Plus } from 'lucide-react'
import { Pagination } from '@/components/common/pagination'
import { primaryButton } from '@/components/espace/ui'
import { JobStatusBadge } from '@/components/recruitment/job-status-badge'
import { Alert } from '@/components/ui/alert'
import { formatDate } from '@/lib/format'
import { roleAtLeast } from '@/lib/organizations'
import { serverApi } from '@/lib/server/api'
import { getManagedOrganization } from '@/lib/server/organization'
import type { Paginated } from '@/lib/types/api'
import type { ManagedJob } from '@/lib/types/recruitment'

export const metadata: Metadata = { title: 'Offres' }

const FILTERS = [
  { value: '', label: 'Toutes' },
  { value: 'published', label: 'Publiées' },
  { value: 'draft', label: 'Brouillons' },
  { value: 'closed', label: 'Clôturées' },
]

export default async function JobsPage({ params, searchParams }: { params: Promise<{ id: string }>; searchParams: Promise<{ statut?: string; page?: string }> }) {
  const organization = (await getManagedOrganization((await params).id))!
  if (!roleAtLeast(organization.my_role, 'recruiter')) notFound()
  const { statut = '', page } = await searchParams
  const status = FILTERS.some((item) => item.value === statut) ? statut : ''
  const results = await serverApi<Paginated<ManagedJob>>(`/organizations/${organization.id}/jobs?page=${Number(page) || 1}${status ? `&status=${status}` : ''}`)
  const base = `/espace/organisations/${organization.id}`
  const href = (value: string, p?: number) => `${base}/offres?${new URLSearchParams({ ...(value ? { statut: value } : {}), ...(p && p > 1 ? { page: String(p) } : {}) })}`

  return (
    <section className="rounded-xl border border-border bg-card">
      <div className="flex flex-wrap items-center justify-between gap-4 border-b border-border p-5 sm:p-6">
        <nav aria-label="Filtrer" className="flex gap-1 rounded-lg bg-muted p-1">
          {FILTERS.map((filter) => (
            <Link key={filter.value} href={href(filter.value)} aria-current={status === filter.value ? 'page' : undefined}
              className="rounded-md px-3 py-1.5 text-sm font-semibold text-muted-foreground aria-[current=page]:bg-card aria-[current=page]:text-primary aria-[current=page]:shadow-sm">{filter.label}</Link>
          ))}
        </nav>
        <Link href={`${base}/offres/nouvelle`} className={primaryButton}><Plus size={16} />Nouvelle offre</Link>
      </div>
      {!results && <Alert tone="error" className="m-5">Les offres ne peuvent pas être chargées pour le moment.</Alert>}
      {results?.data.length === 0 && (
        <div className="p-10 text-center">
          <p className="font-semibold">Aucune offre {status ? 'dans cette catégorie' : 'pour l’instant'}.</p>
          <Link href={`${base}/offres/nouvelle`} className="mt-3 inline-block text-sm font-semibold text-primary">Rédiger une offre</Link>
        </div>
      )}
      <div className="divide-y divide-border">
        {results?.data.map((job) => (
          <Link key={job.id} href={`${base}/offres/${job.id}`} className="flex flex-wrap items-center gap-4 p-5 hover:bg-muted/60 sm:px-6">
            <div className="min-w-0 flex-1">
              <h3 className="text-sm font-bold">{job.title}</h3>
              <p className="mt-1 flex flex-wrap gap-x-3 gap-y-1 text-xs text-muted-foreground">
                <span>{job.contract_type_label}</span>
                <span className="inline-flex items-center gap-1"><FileText size={12} />{job.applications_count ?? 0} candidature{(job.applications_count ?? 0) > 1 ? 's' : ''}</span>
                <span className="inline-flex items-center gap-1"><Eye size={12} />{job.views_count} vue{job.views_count > 1 ? 's' : ''}</span>
                <span>{job.published_at ? `publiée le ${formatDate(job.published_at)}` : `créée le ${formatDate(job.created_at)}`}</span>
              </p>
            </div>
            <JobStatusBadge status={job.status} label={job.status_label} />
            <ChevronRight size={17} className="text-muted-foreground" />
          </Link>
        ))}
      </div>
      {results && results.meta.last_page > 1 && <div className="border-t border-border p-5"><Pagination page={results.meta.current_page} lastPage={results.meta.last_page} href={(p) => href(status, p)} /></div>}
    </section>
  )
}
