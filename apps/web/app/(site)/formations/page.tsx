import type { Metadata } from 'next'
import Link from 'next/link'
import { GraduationCap } from 'lucide-react'
import { DiscoverPage } from '@/components/common/discover-page'
import { EmptyState } from '@/components/common/empty-state'
import { Pagination } from '@/components/common/pagination'
import { CourseCard } from '@/components/trainings/course-card'
import { CourseFilterBar, CourseSearchForm } from '@/components/trainings/course-filters'
import { COURSE_FILTER_KEYS, courseQuery, type CourseFilters } from '@/lib/trainings'
import { serverApi, serverData } from '@/lib/server/api'
import { getFeatures } from '@/lib/server/session'
import type { Paginated } from '@/lib/types/api'
import type { City } from '@/lib/types/jobs'
import type { CourseCard as Card } from '@/lib/types/trainings'

export const metadata: Metadata = { title: 'Formations', description: 'Formations en ligne et en présentiel dans toute la RDC, avec attestations vérifiables.' }

export default async function TrainingsPage({ searchParams }: { searchParams: Promise<Record<string, string | string[] | undefined>> }) {
  const features = await getFeatures()
  if (!features.trainings) return <DiscoverPage kind="formations" />

  const raw = await searchParams
  const filters: CourseFilters = {}
  for (const key of COURSE_FILTER_KEYS) {
    const value = raw[key]
    if (typeof value === 'string' && value !== '') filters[key] = value
  }

  const [results, categories, cities] = await Promise.all([
    serverApi<Paginated<Card>>(`/courses?${courseQuery(filters)}`),
    serverData<{ id: number; name: string }[]>('/course-categories', { auth: false, revalidate: 3600 }),
    serverData<City[]>('/geo/cities', { auth: false, revalidate: 3600 }),
  ])
  const total = results?.meta.total ?? 0

  return (
    <>
      <section className="bg-secondary py-14">
        <div className="container-site">
          <p className="text-xs font-bold tracking-[.15em] text-primary">FORMATIONS</p>
          <h1 className="mt-3 text-4xl font-bold tracking-tight">Apprendre aujourd’hui, avancer demain.</h1>
          <p className="mt-3 text-muted-foreground">Formations en ligne et en présentiel, proposées par des organismes et des entreprises de toute la RDC.</p>
          <CourseSearchForm filters={filters} cities={cities ?? []} />
          <p className="mt-4 text-sm text-muted-foreground">Une attestation à contrôler ? <Link href="/attestations" className="font-semibold text-primary hover:underline">Vérifier une attestation</Link></p>
        </div>
      </section>
      <section className="container-site py-12">
        <div className="flex flex-wrap items-end justify-between gap-3">
          <div>
            <h2 className="text-2xl font-bold">Formations à découvrir</h2>
            <p className="mt-2 text-sm text-muted-foreground">Les formations en ligne se suivent de partout ; les séances en présentiel indiquent leur ville.</p>
          </div>
          <p className="text-sm text-muted-foreground">{total} résultat{total > 1 ? 's' : ''}</p>
        </div>
        <div className="mt-6"><CourseFilterBar filters={filters} categories={categories ?? []} /></div>
        {results === null ? (
          <p className="mt-8 text-sm text-destructive">Le catalogue ne peut pas être chargé pour le moment. Réessayez dans un instant.</p>
        ) : results.data.length === 0 ? (
          <div className="mt-8"><EmptyState icon={GraduationCap} title="Aucune formation ne correspond">Élargissez votre recherche : autre ville, autre catégorie ou formations en ligne.</EmptyState></div>
        ) : (
          <>
            <div className="mt-8 grid grid-cols-1 gap-5 sm:grid-cols-2 lg:grid-cols-3">
              {results.data.map((course) => <CourseCard key={course.id} course={course} />)}
            </div>
            <div className="mt-8"><Pagination page={results.meta.current_page} lastPage={results.meta.last_page} href={(page) => `/formations?${courseQuery(filters, { page: String(page) })}`} /></div>
          </>
        )}
      </section>
    </>
  )
}
