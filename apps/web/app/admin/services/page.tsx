import type { Metadata } from 'next'
import Link from 'next/link'
import { ExternalLink, ShieldAlert } from 'lucide-react'
import { ReasonAction } from '@/components/admin/reason-action'
import { ServiceCategories } from '@/components/admin/service-categories'
import { Pagination } from '@/components/common/pagination'
import { PageHeader } from '@/components/espace/page-header'
import { Section } from '@/components/espace/ui'
import { Alert } from '@/components/ui/alert'
import { Badge } from '@/components/ui/badge'
import { formatDate } from '@/lib/format'
import { budgetLabel, MISSION_TONES } from '@/lib/services'
import { serverApi, serverData } from '@/lib/server/api'
import type { Paginated } from '@/lib/types/api'
import type { MissionCard, ServiceCategory } from '@/lib/types/services'

export const metadata: Metadata = { title: 'Missions et catégories' }

const FILTERS = [
  { value: '', label: 'Toutes publiées' },
  { value: 'risk', label: 'À vérifier' },
  { value: 'suspended', label: 'Suspendues' },
]

export default async function AdminServicesPage({ searchParams }: { searchParams: Promise<{ page?: string; filtre?: string; q?: string }> }) {
  const { page, filtre = '', q } = await searchParams
  const query = new URLSearchParams({ page: String(Number(page) || 1) })
  if (filtre === 'risk') query.set('risk', 'medium')
  if (filtre === 'suspended') query.set('status', 'suspended')
  if (q) query.set('q', q)
  const [results, categories] = await Promise.all([
    serverApi<Paginated<MissionCard>>(`/admin/missions?${query}`),
    serverData<(ServiceCategory & { missions_count?: number })[]>('/admin/service-categories'),
  ])
  const href = (value: string, p?: number) => `/admin/services?${new URLSearchParams({ ...(value ? { filtre: value } : {}), ...(q ? { q } : {}), ...(p && p > 1 ? { page: String(p) } : {}) })}`

  return (
    <>
      <PageHeader eyebrow="MODÉRATION" title="Missions et catégories" description="Les missions sont examinées à leur publication (argent demandé aux prestataires, contact hors plateforme, activité illicite) : un signal pour vous, jamais une suspension automatique." />
      <div className="mb-5 flex flex-wrap items-center justify-between gap-3">
        <nav aria-label="Filtrer" className="inline-flex gap-1 rounded-lg bg-muted p-1">
          {FILTERS.map((filter) => (
            <Link key={filter.value} href={href(filter.value)} aria-current={filtre === filter.value ? 'page' : undefined}
              className="rounded-md px-3 py-1.5 text-sm font-semibold text-muted-foreground aria-[current=page]:bg-card aria-[current=page]:text-primary aria-[current=page]:shadow-sm">{filter.label}</Link>
          ))}
        </nav>
        <form action="/admin/services" className="flex gap-2">
          {filtre && <input type="hidden" name="filtre" value={filtre} />}
          <input name="q" defaultValue={q} placeholder="Titre ou référence" aria-label="Rechercher une mission" className="h-10 rounded-lg border border-border bg-card px-3 text-sm outline-none focus-visible:border-primary" />
        </form>
      </div>
      {!results && <Alert tone="error">Les missions ne peuvent pas être chargées.</Alert>}
      {results?.data.length === 0 && <p className="rounded-xl border border-border bg-card p-8 text-center text-sm text-muted-foreground">Aucune mission.</p>}
      <div className="flex flex-col gap-3">
        {results?.data.map((mission) => (
          <article key={mission.id} className="rounded-xl border border-border bg-card p-5">
            <div className="flex flex-wrap items-start justify-between gap-3">
              <div className="min-w-0">
                <h2 className="font-bold"><Link href={`/services/missions/${mission.id}`} className="inline-flex items-center gap-1.5 hover:text-primary">{mission.title}<ExternalLink size={14} /></Link></h2>
                <p className="mt-1 text-sm text-muted-foreground">{mission.reference} · {mission.client.name} · {budgetLabel(mission.budget)} · {mission.quotes_count} devis{mission.published_at ? ` · publiée le ${formatDate(mission.published_at)}` : ''}</p>
                {mission.moderation?.risk && mission.moderation.risk !== 'low' && (
                  <div className="mt-2 rounded-lg bg-amber-50 p-3 text-sm text-amber-900 dark:bg-amber-500/10 dark:text-amber-200">
                    <p className="flex items-center gap-1.5 font-semibold"><ShieldAlert size={15} />Risque {mission.moderation.risk === 'high' ? 'élevé' : 'moyen'}</p>
                    <ul className="mt-1 list-disc pl-5">{mission.moderation.reasons.map((reason) => <li key={reason}>{reason}</li>)}</ul>
                  </div>
                )}
                {mission.moderation?.moderation_reason && <p className="mt-2 text-sm text-destructive">Motif de suspension : {mission.moderation.moderation_reason}</p>}
              </div>
              <Badge tone={MISSION_TONES[mission.status]}>{mission.status_label}</Badge>
            </div>
            <div className="mt-3 flex flex-wrap gap-2">
              {['open', 'closed', 'draft'].includes(mission.status) && <ReasonAction label="Suspendre" title="Suspendre la mission" description="Elle disparaît de la recherche. Le client est prévenu avec le motif." endpoint={`/admin/missions/${mission.id}/suspend`} tone="danger" />}
              {mission.status === 'suspended' && <ReasonAction label="Rétablir" title="Rétablir la mission" endpoint={`/admin/missions/${mission.id}/restore`} minLength={5} />}
            </div>
          </article>
        ))}
      </div>
      {results && <div className="mt-5"><Pagination page={results.meta.current_page} lastPage={results.meta.last_page} href={(p) => href(filtre, p)} /></div>}

      <Section title="Catégories de prestations" description="Une catégorie masquée n’est plus proposée aux clients et aux prestataires ; les missions existantes la gardent." className="mt-8">
        <div className="mt-5"><ServiceCategories categories={categories ?? []} /></div>
      </Section>
    </>
  )
}
