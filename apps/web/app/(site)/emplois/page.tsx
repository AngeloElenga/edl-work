import type { Metadata } from 'next'
import Link from 'next/link'
import { Pagination } from '@/components/common/pagination'
import { DiscoverPage } from '@/components/common/discover-page'
import { JobCard } from '@/components/jobs/job-card'
import { JobFilters, JobSearchForm } from '@/components/jobs/job-filters'
import { JOB_FILTER_KEYS, jobQuery, type JobFilters as Filters } from '@/lib/jobs'
import { serverApi, serverData } from '@/lib/server/api'
import { getFeatures } from '@/lib/server/session'
import type { Paginated } from '@/lib/types/api'
import type { Commune, Job, JobCategory } from '@/lib/types/jobs'

export const metadata: Metadata = { title: 'Emplois', description: 'Offres d’emploi et de stage à Kinshasa, publiées par des entreprises vérifiées.' }

export default async function JobsPage({ searchParams }: { searchParams: Promise<Record<string, string | string[] | undefined>> }) {
  if (!(await getFeatures()).jobs) return <DiscoverPage kind="emplois" />

  const raw = await searchParams
  const filters: Filters = {}
  for (const key of JOB_FILTER_KEYS) {
    const value = raw[key]
    if (typeof value === 'string' && value !== '') filters[key] = value
  }

  const [results, categories, communes] = await Promise.all([
    serverApi<Paginated<Job>>(`/jobs?${jobQuery(filters)}&per_page=21`),
    serverData<JobCategory[]>('/job-categories', { auth: false, revalidate: 3600 }),
    serverData<Commune[]>('/geo/communes', { auth: false, revalidate: 86400 }),
  ])
  const total = results?.meta.total ?? 0

  return (
    <>
      <section className="bg-secondary py-14">
        <div className="container-site">
          <p className="text-xs font-bold tracking-[.15em] text-primary">EMPLOIS</p>
          <h1 className="mt-3 text-4xl font-bold tracking-tight">Trouvez votre prochaine opportunité.</h1>
          <p className="mt-3 text-muted-foreground">Explorez les possibilités et donnez un nouvel élan à votre carrière.</p>
          <JobSearchForm filters={filters} communes={communes ?? []} />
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
        <div className="mt-6"><JobFilters filters={filters} categories={categories ?? []} /></div>
        {!results ? (
          <div className="mt-7 rounded-xl border border-border bg-card p-10 text-center">
            <p className="font-semibold">Les offres ne peuvent pas être chargées pour le moment.</p>
            <p className="mt-2 text-sm text-muted-foreground">Réessayez dans un instant.</p>
          </div>
        ) : results.data.length ? (
          <div className="mt-7 grid gap-4 md:grid-cols-3">{results.data.map((job) => <JobCard key={job.id} job={job} />)}</div>
        ) : (
          <div className="mt-7 rounded-xl border border-border bg-card p-10 text-center">
            <p className="font-semibold">Aucune offre ne correspond à votre recherche.</p>
            <Link className="mt-3 inline-block text-sm text-primary" href="/emplois">Effacer les filtres</Link>
          </div>
        )}
        {results && <div className="mt-8"><Pagination page={results.meta.current_page} lastPage={results.meta.last_page} href={(page) => `/emplois?${jobQuery(filters, { page: String(page) })}`} /></div>}
      </section>
    </>
  )
}
