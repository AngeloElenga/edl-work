import type { Metadata } from 'next'
import Link from 'next/link'
import { Briefcase } from 'lucide-react'
import { DiscoverPage } from '@/components/common/discover-page'
import { EmptyState } from '@/components/common/empty-state'
import { Pagination } from '@/components/common/pagination'
import { MissionFilterBar, ServiceSearchForm } from '@/components/services/filters'
import { MissionCard } from '@/components/services/mission-card'
import { MISSION_FILTER_KEYS, queryString, readFilters } from '@/lib/services'
import { serverApi, serverData } from '@/lib/server/api'
import { getServiceCategories } from '@/lib/server/services'
import { getFeatures } from '@/lib/server/session'
import type { Paginated } from '@/lib/types/api'
import type { City } from '@/lib/types/jobs'
import type { MissionCard as Mission } from '@/lib/types/services'

export const metadata: Metadata = { title: 'Missions ouvertes', description: 'Missions de sous-traitance ouvertes aux devis dans toute la RDC.' }

export default async function MissionsPage({ searchParams }: { searchParams: Promise<Record<string, string | string[] | undefined>> }) {
  const features = await getFeatures()
  if (!features.services) return <DiscoverPage kind="services" />

  const filters = readFilters(await searchParams, MISSION_FILTER_KEYS)
  const [results, categories, cities] = await Promise.all([
    serverApi<Paginated<Mission>>(`/missions?${queryString(filters)}`),
    getServiceCategories(),
    serverData<City[]>('/geo/cities', { auth: false, revalidate: 3600 }),
  ])
  const total = results?.meta.total ?? 0

  return (
    <>
      <section className="bg-secondary py-14">
        <div className="container-site">
          <p className="text-xs font-bold tracking-[.15em] text-primary">SERVICES · MISSIONS</p>
          <h1 className="mt-3 text-4xl font-bold tracking-tight">Missions ouvertes aux devis</h1>
          <p className="mt-3 text-muted-foreground">Travaux, projets et prestations publiés par des particuliers et des organisations. Les missions à distance se réalisent de partout.</p>
          <ServiceSearchForm base="/services/missions" filters={filters} cities={cities ?? []} placeholder="Mission, métier ou compétence" />
        </div>
      </section>
      <section className="container-site py-12">
        <div className="flex flex-wrap items-end justify-between gap-3">
          <MissionFilterBar filters={filters} categories={categories ?? []} />
          <p className="text-sm text-muted-foreground">{total} mission{total > 1 ? 's' : ''}</p>
        </div>
        {results === null ? (
          <p className="mt-8 text-sm text-destructive">Les missions ne peuvent pas être chargées pour le moment. Réessayez dans un instant.</p>
        ) : results.data.length === 0 ? (
          <div className="mt-8">
            <EmptyState icon={Briefcase} title="Aucune mission ne correspond">
              Élargissez votre recherche (autre ville, autre domaine) ou <Link href="/espace/prestations" className="font-semibold text-primary">voyez les missions suggérées pour votre profil</Link>.
            </EmptyState>
          </div>
        ) : (
          <>
            <div className="mt-8 grid grid-cols-1 gap-5 sm:grid-cols-2 lg:grid-cols-3">{results.data.map((mission) => <MissionCard key={mission.id} mission={mission} />)}</div>
            <div className="mt-8"><Pagination page={results.meta.current_page} lastPage={results.meta.last_page} href={(page) => `/services/missions?${queryString(filters, { page: String(page) })}`} /></div>
          </>
        )}
      </section>
    </>
  )
}
