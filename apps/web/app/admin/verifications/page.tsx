import type { Metadata } from 'next'
import Link from 'next/link'
import { ChevronRight } from 'lucide-react'
import { PageHeader } from '@/components/espace/page-header'
import { Alert } from '@/components/ui/alert'
import { formatDate } from '@/lib/format'
import { serverApi } from '@/lib/server/api'
import type { Paginated } from '@/lib/types/api'
import type { OrganizationDetail } from '@/lib/types/user'

export const metadata: Metadata = { title: 'Vérifications' }

const FILTERS = [
  { value: 'pending', label: 'En attente' },
  { value: 'verified', label: 'Vérifiées' },
  { value: 'rejected', label: 'Refusées' },
]

export default async function VerificationsPage({ searchParams }: { searchParams: Promise<{ statut?: string }> }) {
  const raw = (await searchParams).statut
  const status = FILTERS.some((item) => item.value === raw) ? raw! : 'pending'
  const results = await serverApi<Paginated<OrganizationDetail>>(`/admin/organizations/verifications?status=${status}`)

  return (
    <>
      <PageHeader eyebrow="ADMINISTRATION" title="Vérification des organisations" description="Contrôlez les justificatifs avant d’accorder un badge." />
      <nav aria-label="Filtrer" className="mb-5 inline-flex gap-1 rounded-lg bg-muted p-1">
        {FILTERS.map((filter) => (
          <Link key={filter.value} href={`/admin/verifications?statut=${filter.value}`} aria-current={status === filter.value ? 'page' : undefined}
            className="rounded-md px-3 py-1.5 text-sm font-semibold text-muted-foreground aria-[current=page]:bg-card aria-[current=page]:text-primary aria-[current=page]:shadow-sm">{filter.label}</Link>
        ))}
      </nav>
      {!results && <Alert tone="error">La file ne peut pas être chargée.</Alert>}
      {results && (
        <section className="overflow-hidden rounded-xl border border-border bg-card">
          {results.data.length === 0 && <p className="p-8 text-center text-sm text-muted-foreground">Rien à afficher.</p>}
          <div className="divide-y divide-border">
            {results.data.map((organization) => (
              <Link key={organization.id} href={`/admin/verifications/${organization.id}`} className="flex flex-wrap items-center gap-4 p-4 hover:bg-muted/60 sm:px-6">
                <div className="min-w-0 flex-1">
                  <p className="text-sm font-bold">{organization.name}</p>
                  <p className="mt-1 text-xs text-muted-foreground">{organization.registration_label} · demandé le {formatDate(organization.verification.requested_at)}</p>
                </div>
                <span className="rounded-full bg-secondary px-2.5 py-1 text-xs font-semibold text-primary">{organization.verification.status_label}</span>
                <ChevronRight size={17} className="text-muted-foreground" />
              </Link>
            ))}
          </div>
        </section>
      )}
    </>
  )
}
