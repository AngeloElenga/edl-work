import type { Metadata } from 'next'
import Link from 'next/link'
import { redirect } from 'next/navigation'
import { FileSignature } from 'lucide-react'
import { EmptyState } from '@/components/common/empty-state'
import { Pagination } from '@/components/common/pagination'
import { PageHeader } from '@/components/espace/page-header'
import { Badge } from '@/components/ui/badge'
import { formatDate, formatMoney } from '@/lib/format'
import { CONTRACT_TONES } from '@/lib/services'
import { serverApi } from '@/lib/server/api'
import { getCurrentUser, getFeatures } from '@/lib/server/session'
import type { Paginated } from '@/lib/types/api'
import type { ContractCard } from '@/lib/types/services'
import { cn } from '@/lib/utils'

export const metadata: Metadata = { title: 'Mes contrats' }

const ROLES = [{ value: 'all', label: 'Tous' }, { value: 'client', label: 'Comme client' }, { value: 'provider', label: 'Comme prestataire' }]
const STATES = [{ value: 'active', label: 'En cours' }, { value: 'done', label: 'Terminés' }, { value: 'all', label: 'Tous' }]

export default async function ContractsPage({ searchParams }: { searchParams: Promise<{ role?: string; state?: string; page?: string }> }) {
  const [user, features, params] = await Promise.all([getCurrentUser(), getFeatures(), searchParams])
  if (!user || !features.services || user.staff_roles.length > 0) redirect('/espace')

  const role = ROLES.some((r) => r.value === params.role) ? params.role! : 'all'
  const state = STATES.some((s) => s.value === params.state) ? params.state! : 'active'
  const contracts = await serverApi<Paginated<ContractCard>>(`/me/contracts?role=${role}&state=${state}&page=${Number(params.page) || 1}`)
  const href = (overrides: Record<string, string>) => `/espace/contrats?${new URLSearchParams({ role, state, ...overrides }).toString()}`

  return (
    <>
      <PageHeader eyebrow="SERVICES" title="Mes contrats" description="Contrats signés comme client ou comme prestataire : jalons, livraisons, règlements, messages." />
      <div className="mb-5 flex flex-wrap gap-2">
        {STATES.map((s) => <Link key={s.value} href={href({ state: s.value, page: '1' })} aria-current={state === s.value ? 'page' : undefined} className={cn('rounded-lg px-3 py-2 text-sm font-semibold', state === s.value ? 'bg-primary text-primary-foreground' : 'border border-border bg-card hover:bg-muted')}>{s.label}</Link>)}
        <span className="mx-1 w-px bg-border" />
        {ROLES.map((r) => <Link key={r.value} href={href({ role: r.value, page: '1' })} aria-current={role === r.value ? 'page' : undefined} className={cn('rounded-lg px-3 py-2 text-sm font-semibold', role === r.value ? 'bg-secondary text-primary' : 'text-muted-foreground hover:bg-muted')}>{r.label}</Link>)}
      </div>
      {!contracts?.data.length ? (
        <EmptyState icon={FileSignature} title="Aucun contrat ici">Un contrat naît quand un client accepte un devis et que le prestataire le signe.</EmptyState>
      ) : (
        <>
          <div className="divide-y divide-border rounded-xl border border-border bg-card">
            {contracts.data.map((contract) => (
              <Link key={contract.id} href={`/espace/contrats/${contract.id}`} className="flex flex-wrap items-center gap-4 p-5 hover:bg-muted/60">
                <div className="min-w-0 flex-1">
                  <div className="flex flex-wrap items-center gap-2">
                    <Badge tone={CONTRACT_TONES[contract.status]}>{contract.status_label}</Badge>
                    <span className="text-xs font-semibold text-muted-foreground">{contract.role === 'client' ? 'Vous êtes client' : 'Vous êtes prestataire'}</span>
                    {contract.progress.awaiting_review > 0 && contract.role === 'client' && <Badge tone="warning">{contract.progress.awaiting_review} livraison(s) à vérifier</Badge>}
                  </div>
                  <h2 className="mt-2 font-bold">{contract.title}</h2>
                  <p className="mt-1 text-sm text-muted-foreground">{contract.reference} · {contract.role === 'client' ? 'Prestataire' : 'Client'} : {contract.organization && contract.role === 'provider' ? contract.organization.name : contract.counterpart?.full_name}{contract.due_on ? ` · fin prévue le ${formatDate(contract.due_on)}` : ''}</p>
                </div>
                <div className="text-right">
                  <p className="font-bold">{formatMoney(contract.amount, contract.currency)}</p>
                  <p className="text-xs text-muted-foreground">{contract.progress.approved}/{contract.progress.total} jalon(s) validé(s)</p>
                </div>
              </Link>
            ))}
          </div>
          <div className="mt-6"><Pagination page={contracts.meta.current_page} lastPage={contracts.meta.last_page} href={(page) => href({ page: String(page) })} /></div>
        </>
      )}
    </>
  )
}
