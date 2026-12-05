import type { Metadata } from 'next'
import Link from 'next/link'
import { Pagination } from '@/components/common/pagination'
import { DiscoverPage } from '@/components/common/discover-page'
import { List, Map as MapIcon } from 'lucide-react'
import { JobCard } from '@/components/jobs/job-card'
import { JobsMap } from '@/components/jobs/jobs-map'
import { JobFilters, JobSearchForm } from '@/components/jobs/job-filters'
import { JOB_FILTER_KEYS, jobQuery, type JobFilters as Filters } from '@/lib/jobs'
import { serverApi, serverData } from '@/lib/server/api'
import { getFeatures } from '@/lib/server/session'
import type { Paginated } from '@/lib/types/api'
import type { City, Commune, Job, JobCategory } from '@/lib/types/jobs'

export const metadata: Metadata = { title: 'Emplois', description: 'Offres d’emploi et de stage dans toute la RDC, publiées par des entreprises vérifiées.' }

export default async function JobsPage({ searchParams }: { searchParams: Promise<Record<string, string | string[] | undefined>> }) {
  const features = await getFeatures()
  if (!features.jobs) return <DiscoverPage kind="emplois" />

  const raw = await searchParams
  const filters: Filters = {}
  for (const key of JOB_FILTER_KEYS) {
    const value = raw[key]
    if (typeof value === 'string' && value !== '') filters[key] = value
  }

  const map = features.geo_maps === true && filters.vue === 'carte'
  const [results, categories, cities, communes] = await Promise.all([
    serverApi<Paginated<Job>>(`/jobs?${jobQuery(filters, { vue: undefined })}&per_page=${map ? 50 : 21}`),
    serverData<JobCategory[]>('/job-categories', { auth: false, revalidate: 3600 }),
    serverData<City[]>('/geo/cities', { auth: false, revalidate: 3600 }),
    filters.city_id ? serverData<Commune[]>(`/geo/communes?city_id=${encodeURIComponent(filters.city_id)}`, { auth: false, revalidate: 3600 }) : Promise.resolve([] as Commune[]),
  ])
  const total = results?.meta.total ?? 0

  return (
    <>
      <section className="bg-secondary py-14">
        <div className="container-site">
          <p className="text-xs font-bold tracking-[.15em] text-primary">EMPLOIS</p>
          <h1 className="mt-3 text-4xl font-bold tracking-tight">Trouvez votre prochaine opportunité.</h1>
          <p className="mt-3 text-muted-foreground">Explorez les possibilités et donnez un nouvel élan à votre carrière.</p>
          <JobSearchForm filters={filters} cities={cities ?? []} />
        </div>
      </section>
      <section className="container-site py-12">
        <div className="flex flex-wrap items-end justify-between gap-3">
          <div>
            <h2 className="text-2xl font-bold">Offres à découvrir</h2>
            <p className="mt-2 text-sm text-muted-foreground">Offres publiées par des organisations présentes sur la plateforme.</p>
          </div>
          <p className="text-sm text-muted-foreground">{total} résultat{total > 1 ? 's' : ''}</p>
        </div>
        <div className="mt-6 flex flex-wrap items-start justify-between gap-3">
          <JobFilters filters={filters} categories={categories ?? []} communes={communes ?? []} />
          {features.geo_maps && (
            <nav aria-label="Affichage" className="flex gap-1 rounded-lg bg-muted p-1">
              <Link href={`/emplois?${jobQuery(filters, { vue: undefined, page: undefined })}`} aria-current={!map ? 'page' : undefined} className="flex items-center gap-1.5 rounded-md px-3 py-1.5 text-sm font-semibold text-muted-foreground aria-[current=page]:bg-card aria-[current=page]:text-primary aria-[current=page]:shadow-sm"><List size={15} />Liste</Link>
              <Link href={`/emplois?${jobQuery(filters, { vue: 'carte', page: undefined })}`} aria-current={map ? 'page' : undefined} className="flex items-center gap-1.5 rounded-md px-3 py-1.5 text-sm font-semibold text-muted-foreground aria-[current=page]:bg-card aria-[current=page]:text-primary aria-[current=page]:shadow-sm"><MapIcon size={15} />Carte</Link>
            </nav>
          )}
        </div>
        {!results ? (
          <div className="mt-7 rounded-xl border border-border bg-card p-10 text-center">
            <p className="font-semibold">Les offres ne peuvent pas être chargées pour le moment.</p>
            <p className="mt-2 text-sm text-muted-foreground">Réessayez dans un instant.</p>
          </div>
        ) : map ? (
          <div className="mt-7"><JobsMap jobs={results.data} /></div>
        ) : results.data.length ? (
          <div className="mt-7 grid grid-cols-1 gap-4 md:grid-cols-3">{results.data.map((job) => <JobCard key={job.id} job={job} />)}</div>
        ) : (
          <div className="mt-7 rounded-xl border border-border bg-card p-10 text-center">
            <p className="font-semibold">Aucune offre ne correspond à votre recherche.</p>
            <Link className="mt-3 inline-block text-sm text-primary" href="/emplois">Effacer les filtres</Link>
          </div>
        )}
        {results && !map && <div className="mt-8"><Pagination page={results.meta.current_page} lastPage={results.meta.last_page} href={(page) => `/emplois?${jobQuery(filters, { page: String(page) })}`} /></div>}
      </section>
    </>
  )
}
