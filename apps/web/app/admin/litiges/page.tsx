import type { Metadata } from 'next'
import Link from 'next/link'
import { Pagination } from '@/components/common/pagination'
import { PageHeader } from '@/components/espace/page-header'
import { Alert } from '@/components/ui/alert'
import { Badge } from '@/components/ui/badge'
import { formatMoney, formatRelative } from '@/lib/format'
import { serverApi } from '@/lib/server/api'
import type { Paginated } from '@/lib/types/api'
import type { Dispute } from '@/lib/types/services'

export const metadata: Metadata = { title: 'Litiges' }

const FILTERS = [
  { value: 'active', label: 'En cours' },
  { value: 'open', label: 'Sans médiateur' },
  { value: 'resolved', label: 'Tranchés' },
  { value: 'all', label: 'Tous' },
]

export default async function AdminDisputesPage({ searchParams }: { searchParams: Promise<{ page?: string; statut?: string }> }) {
  const { page, statut = 'active' } = await searchParams
  const results = await serverApi<Paginated<Dispute>>(`/admin/disputes?status=${encodeURIComponent(statut)}&page=${Number(page) || 1}`)

  return (
    <>
      <PageHeader eyebrow="MÉDIATION" title="Litiges" description="Contrats en désaccord : examinez les preuves (livraisons, messages, pointages), échangez avec les parties, rendez une décision motivée." />
      <nav aria-label="Filtrer" className="mb-5 inline-flex gap-1 rounded-lg bg-muted p-1">
        {FILTERS.map((filter) => (
          <Link key={filter.value} href={`/admin/litiges?statut=${filter.value}`} aria-current={statut === filter.value ? 'page' : undefined}
            className="rounded-md px-3 py-1.5 text-sm font-semibold text-muted-foreground aria-[current=page]:bg-card aria-[current=page]:text-primary aria-[current=page]:shadow-sm">{filter.label}</Link>
        ))}
      </nav>
      {!results && <Alert tone="error">Les litiges ne peuvent pas être chargés.</Alert>}
      {results?.data.length === 0 && <p className="rounded-xl border border-border bg-card p-8 text-center text-sm text-muted-foreground">Aucun litige.</p>}
      <div className="divide-y divide-border rounded-xl border border-border bg-card">
        {results?.data.map((dispute) => (
          <Link key={dispute.id} href={`/admin/litiges/${dispute.id}`} className="flex flex-wrap items-center gap-4 p-5 hover:bg-muted/60">
            <div className="min-w-0 flex-1">
              <div className="flex flex-wrap items-center gap-2">
                <Badge tone={dispute.status === 'open' ? 'danger' : dispute.status === 'mediation' ? 'warning' : 'neutral'}>{dispute.status_label}</Badge>
                <span className="text-sm font-semibold">{dispute.reason_label}</span>
                <span className="text-xs text-muted-foreground">{dispute.reference}</span>
              </div>
              <h2 className="mt-2 font-bold">{dispute.contract.title}</h2>
              <p className="mt-1 text-sm text-muted-foreground">{dispute.contract.client?.full_name} (client) · {dispute.contract.provider?.full_name} (prestataire) · ouvert {formatRelative(dispute.created_at)} par le {dispute.opened_by.side === 'client' ? 'client' : 'prestataire'}{dispute.mediator ? ` · ${dispute.mediator}` : ''}</p>
            </div>
            <p className="font-bold">{formatMoney(dispute.contract.amount, dispute.contract.currency)}</p>
          </Link>
        ))}
      </div>
      {results && <div className="mt-5"><Pagination page={results.meta.current_page} lastPage={results.meta.last_page} href={(p) => `/admin/litiges?statut=${statut}&page=${p}`} /></div>}
    </>
  )
}
