import type { Metadata } from 'next'
import Link from 'next/link'
import { redirect } from 'next/navigation'
import { FileText } from 'lucide-react'
import { EmptyState } from '@/components/common/empty-state'
import { Pagination } from '@/components/common/pagination'
import { PageHeader } from '@/components/espace/page-header'
import { QuoteRowActions } from '@/components/services/espace/quote-row-actions'
import { Badge } from '@/components/ui/badge'
import { formatDate, formatMoney, formatRelative } from '@/lib/format'
import { QUOTE_TONES } from '@/lib/services'
import { serverApi } from '@/lib/server/api'
import { getCurrentUser, getFeatures } from '@/lib/server/session'
import type { Paginated } from '@/lib/types/api'
import type { Quote } from '@/lib/types/services'
import { cn } from '@/lib/utils'

export const metadata: Metadata = { title: 'Mes devis' }

const TABS = [{ value: 'all', label: 'Tous' }, { value: 'open', label: 'En lice' }, { value: 'closed', label: 'Décidés' }]

export default async function MyQuotesPage({ searchParams }: { searchParams: Promise<{ state?: string; page?: string }> }) {
  const [user, features, params] = await Promise.all([getCurrentUser(), getFeatures(), searchParams])
  if (!user || !features.services || user.staff_roles.length > 0) redirect('/espace')

  const state = TABS.some((tab) => tab.value === params.state) ? params.state! : 'all'
  const quotes = await serverApi<Paginated<Quote>>(`/me/quotes?state=${state}&page=${Number(params.page) || 1}`)

  return (
    <>
      <PageHeader eyebrow="PRESTATIONS" title="Mes devis" description="Vos propositions et la décision des clients. Un devis en lice reste modifiable." />
      <nav className="mb-5 flex gap-2" aria-label="Filtrer">
        {TABS.map((tab) => <Link key={tab.value} href={`/espace/prestations/devis?state=${tab.value}`} aria-current={state === tab.value ? 'page' : undefined} className={cn('rounded-lg px-3 py-2 text-sm font-semibold', state === tab.value ? 'bg-primary text-primary-foreground' : 'border border-border bg-card hover:bg-muted')}>{tab.label}</Link>)}
      </nav>
      {!quotes?.data.length ? (
        <EmptyState icon={FileText} title="Aucun devis ici">Trouvez une mission qui vous correspond et proposez votre prix. <Link href="/espace/prestations" className="font-semibold text-primary">Missions pour moi</Link></EmptyState>
      ) : (
        <>
          <div className="space-y-3">
            {quotes.data.map((quote) => (
              <article key={quote.id} className="flex flex-wrap items-center gap-4 rounded-xl border border-border bg-card p-5">
                <div className="min-w-0 flex-1">
                  <div className="flex flex-wrap items-center gap-2">
                    <Badge tone={QUOTE_TONES[quote.status]}>{quote.status_label}</Badge>
                    {quote.shortlisted && quote.status === 'submitted' && <Badge tone="success">Présélectionné</Badge>}
                    {quote.mission && quote.mission.status !== 'open' && quote.status === 'submitted' && <Badge tone="neutral">{quote.mission.status_label}</Badge>}
                  </div>
                  <h2 className="mt-2 font-bold">{quote.mission ? <Link href={`/services/missions/${quote.mission.id}`} className="hover:text-primary">{quote.mission.title}</Link> : 'Mission retirée'}</h2>
                  <p className="mt-1 text-sm text-muted-foreground">
                    {formatMoney(quote.amount, quote.currency)} · {quote.delivery_days} jour{quote.delivery_days > 1 ? 's' : ''} · {quote.milestones.length} jalon{quote.milestones.length > 1 ? 's' : ''} · envoyé {formatRelative(quote.created_at)}
                    {quote.valid_until && ` · valable jusqu’au ${formatDate(quote.valid_until)}`}
                  </p>
                  {quote.decision_reason && quote.status === 'rejected' && <p className="mt-2 text-sm text-muted-foreground">Motif : {quote.decision_reason}</p>}
                </div>
                <QuoteRowActions quote={quote} />
              </article>
            ))}
          </div>
          <div className="mt-6"><Pagination page={quotes.meta.current_page} lastPage={quotes.meta.last_page} href={(page) => `/espace/prestations/devis?state=${state}&page=${page}`} /></div>
        </>
      )}
    </>
  )
}
