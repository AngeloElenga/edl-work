import type { Metadata } from 'next'
import Link from 'next/link'
import { FileText } from 'lucide-react'
import { EmptyState } from '@/components/common/empty-state'
import { Pagination } from '@/components/common/pagination'
import { ApplicationStatusBadge } from '@/components/espace/application-status-badge'
import { PageHeader } from '@/components/espace/page-header'
import { Alert } from '@/components/ui/alert'
import { formatDate } from '@/lib/format'
import { serverApi } from '@/lib/server/api'
import type { Paginated } from '@/lib/types/api'
import type { MyApplication } from '@/lib/types/applications'

export const metadata: Metadata = { title: 'Mes candidatures' }

export default async function ApplicationsPage({ searchParams }: { searchParams: Promise<{ page?: string }> }) {
  const page = Number((await searchParams).page) || 1
  const results = await serverApi<Paginated<MyApplication>>(`/me/applications?page=${page}`)

  return (
    <>
      <PageHeader eyebrow="EMPLOI" title="Mes candidatures" description="Suivez chaque étape : vous êtes prévenu dès que le recruteur avance." />
      {!results && <Alert tone="error">Vos candidatures ne peuvent pas être chargées pour le moment.</Alert>}
      {results && results.data.length === 0 && (
        <EmptyState icon={FileText} title="Aucune candidature pour l’instant">
          <Link href="/emplois" className="font-semibold text-primary hover:underline">Trouvez une offre</Link> et postulez en quelques minutes.
        </EmptyState>
      )}
      {results && results.data.length > 0 && (
        <ul className="divide-y divide-border overflow-hidden rounded-xl border border-border bg-card">
          {results.data.map((application) => (
            <li key={application.id}>
              <Link href={`/espace/emploi/candidatures/${application.id}`} className="flex flex-wrap items-center justify-between gap-3 px-5 py-4 hover:bg-muted/50">
                <div className="min-w-0">
                  <p className="font-medium">{application.job.title}</p>
                  <p className="text-sm text-muted-foreground">{application.job.organization} · envoyée le {formatDate(application.applied_at)}</p>
                </div>
                <ApplicationStatusBadge status={application.status} label={application.status_label} />
              </Link>
            </li>
          ))}
        </ul>
      )}
      {results && <div className="mt-4"><Pagination page={results.meta.current_page} lastPage={results.meta.last_page} href={(p) => `/espace/emploi/candidatures?page=${p}`} /></div>}
    </>
  )
}
