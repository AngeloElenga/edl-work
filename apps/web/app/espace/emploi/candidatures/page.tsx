import type { Metadata } from 'next'
import Link from 'next/link'
import { ArrowRight, ChevronRight } from 'lucide-react'
import { Pagination } from '@/components/common/pagination'
import { ApplicationStatusBadge } from '@/components/espace/application-status-badge'
import { PageHeader } from '@/components/espace/page-header'
import { primaryButton } from '@/components/espace/ui'
import { Alert } from '@/components/ui/alert'
import { formatDate, initials } from '@/lib/format'
import { serverApi } from '@/lib/server/api'
import type { Paginated } from '@/lib/types/api'
import type { MyApplication } from '@/lib/types/applications'

export const metadata: Metadata = { title: 'Mes candidatures' }

const FILTERS = [
  { value: '', label: 'Toutes' },
  { value: 'active', label: 'En cours' },
  { value: 'closed', label: 'Terminées' },
]

export default async function ApplicationsPage({ searchParams }: { searchParams: Promise<{ page?: string; etat?: string }> }) {
  const { page, etat } = await searchParams
  const state = etat === 'en-cours' ? 'active' : etat === 'terminees' ? 'closed' : ''
  const results = await serverApi<Paginated<MyApplication>>(`/me/applications?page=${Number(page) || 1}${state ? `&state=${state}` : ''}`)
  const toParam = (value: string) => (value === 'active' ? 'en-cours' : value === 'closed' ? 'terminees' : '')
  const href = (value: string, p?: number) => {
    const params = new URLSearchParams()
    if (toParam(value)) params.set('etat', toParam(value))
    if (p && p > 1) params.set('page', String(p))
    return `/espace/emploi/candidatures${params.size ? `?${params}` : ''}`
  }
  const total = results?.meta.total ?? 0

  return (
    <>
      <PageHeader eyebrow="MES OPPORTUNITÉS" title="Mes candidatures" description="Retrouvez et suivez vos candidatures en un seul endroit."
        actions={<Link href="/emplois" className={primaryButton}>Explorer les emplois <ArrowRight size={16} /></Link>} />
      <section className="rounded-xl border border-border bg-card">
        <div className="flex flex-wrap items-end justify-between gap-4 border-b border-border p-5 sm:p-6">
          <div>
            <h2 className="text-lg font-bold">{FILTERS.find((item) => item.value === state)?.label === 'Toutes' ? 'Toutes les candidatures' : `Candidatures ${FILTERS.find((item) => item.value === state)?.label.toLowerCase()}`}</h2>
            <p className="mt-1 text-sm text-muted-foreground">{total} candidature{total > 1 ? 's' : ''}</p>
          </div>
          <nav aria-label="Filtrer" className="flex gap-1 rounded-lg bg-muted p-1">
            {FILTERS.map((filter) => (
              <Link key={filter.value} href={href(filter.value)} aria-current={state === filter.value ? 'page' : undefined}
                className="rounded-md px-3 py-1.5 text-sm font-semibold text-muted-foreground aria-[current=page]:bg-card aria-[current=page]:text-primary aria-[current=page]:shadow-sm">{filter.label}</Link>
            ))}
          </nav>
        </div>
        {!results && <Alert tone="error" className="m-5">Vos candidatures ne peuvent pas être chargées pour le moment.</Alert>}
        {results && results.data.length > 0 ? (
          <div className="divide-y divide-border">
            {results.data.map((application) => (
              <Link href={`/espace/emploi/candidatures/${application.id}`} key={application.id} className="flex flex-wrap items-center gap-4 p-5 hover:bg-muted/60 sm:px-6">
                <span className="flex size-12 shrink-0 items-center justify-center rounded-lg bg-secondary text-xs font-bold text-primary">{initials(application.job.organization)}</span>
                <div className="min-w-0 flex-1">
                  <h3 className="text-sm font-bold">{application.job.title}</h3>
                  <p className="mt-1 text-xs text-muted-foreground">{application.job.organization}</p>
                </div>
                <div className="flex items-center gap-4">
                  <div className="text-right">
                    <ApplicationStatusBadge status={application.status} label={application.status_label} />
                    <p className="mt-2 text-xs text-muted-foreground">{formatDate(application.applied_at)}</p>
                  </div>
                  <ChevronRight size={17} className="text-muted-foreground" />
                </div>
              </Link>
            ))}
          </div>
        ) : results && (
          <div className="p-10 text-center">
            <p className="font-semibold">{state ? 'Aucune candidature dans cette catégorie.' : 'Vous n’avez pas encore postulé.'}</p>
            <Link className="mt-3 inline-block text-sm font-semibold text-primary" href={state ? href('') : '/emplois'}>{state ? 'Voir toutes les candidatures' : 'Trouver une offre'}</Link>
          </div>
        )}
      </section>
      {results && <div className="mt-5"><Pagination page={results.meta.current_page} lastPage={results.meta.last_page} href={(p) => href(state, p)} /></div>}
    </>
  )
}
