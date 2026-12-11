import type { Metadata } from 'next'
import { UsersRound } from 'lucide-react'
import { DiscoverPage } from '@/components/common/discover-page'
import { EmptyState } from '@/components/common/empty-state'
import { Pagination } from '@/components/common/pagination'
import { ProviderFilterBar, ServiceSearchForm } from '@/components/services/filters'
import { ProviderCard } from '@/components/services/provider-card'
import { PROVIDER_FILTER_KEYS, queryString, readFilters } from '@/lib/services'
import { serverApi, serverData } from '@/lib/server/api'
import { getServiceCategories } from '@/lib/server/services'
import { getFeatures } from '@/lib/server/session'
import type { Paginated } from '@/lib/types/api'
import type { City } from '@/lib/types/jobs'
import type { ProviderCard as Provider } from '@/lib/types/services'

export const metadata: Metadata = { title: 'Prestataires', description: 'Prestataires et indépendants de toute la RDC : domaines, réalisations, avis vérifiés.' }

export default async function ProvidersPage({ searchParams }: { searchParams: Promise<Record<string, string | string[] | undefined>> }) {
  const features = await getFeatures()
  if (!features.services) return <DiscoverPage kind="services" />

  const filters = readFilters(await searchParams, PROVIDER_FILTER_KEYS)
  const [results, categories, cities] = await Promise.all([
    serverApi<Paginated<Provider>>(`/providers?${queryString(filters)}`, { auth: false, revalidate: 60 }),
    getServiceCategories(),
    serverData<City[]>('/geo/cities', { auth: false, revalidate: 3600 }),
  ])
  const total = results?.meta.total ?? 0

  return (
    <>
      <section className="bg-secondary py-14">
        <div className="container-site">
          <p className="text-xs font-bold tracking-[.15em] text-primary">SERVICES · PRESTATAIRES</p>
          <h1 className="mt-3 text-4xl font-bold tracking-tight">Trouvez le bon prestataire</h1>
          <p className="mt-3 text-muted-foreground">Les avis viennent uniquement de clients ayant conclu un contrat sur la plateforme.</p>
          <ServiceSearchForm base="/services/prestataires" filters={filters} cities={cities ?? []} placeholder="Métier, compétence ou nom" />
        </div>
      </section>
      <section className="container-site py-12">
        <div className="flex flex-wrap items-end justify-between gap-3">
          <ProviderFilterBar filters={filters} categories={categories ?? []} />
          <p className="text-sm text-muted-foreground">{total} prestataire{total > 1 ? 's' : ''}</p>
        </div>
        {results === null ? (
          <p className="mt-8 text-sm text-destructive">L’annuaire ne peut pas être chargé pour le moment.</p>
        ) : results.data.length === 0 ? (
          <div className="mt-8"><EmptyState icon={UsersRound} title="Aucun prestataire ne correspond">Essayez un autre domaine ou une autre ville.</EmptyState></div>
        ) : (
          <>
            <div className="mt-8 grid grid-cols-1 gap-5 sm:grid-cols-2 lg:grid-cols-3">{results.data.map((provider) => <ProviderCard key={provider.edl_id} provider={provider} />)}</div>
            <div className="mt-8"><Pagination page={results.meta.current_page} lastPage={results.meta.last_page} href={(page) => `/services/prestataires?${queryString(filters, { page: String(page) })}`} /></div>
          </>
        )}
      </section>
    </>
  )
}
