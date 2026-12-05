import type { Metadata } from 'next'
import Link from 'next/link'
import { Bookmark } from 'lucide-react'
import { EmptyState } from '@/components/common/empty-state'
import { Pagination } from '@/components/common/pagination'
import { PageHeader } from '@/components/espace/page-header'
import { CourseCard } from '@/components/trainings/course-card'
import { Alert } from '@/components/ui/alert'
import { serverApi } from '@/lib/server/api'
import type { Paginated } from '@/lib/types/api'
import type { CourseCard as Card } from '@/lib/types/trainings'

export const metadata: Metadata = { title: 'Formations favorites' }

export default async function SavedCoursesPage({ searchParams }: { searchParams: Promise<{ page?: string }> }) {
  const page = Number((await searchParams).page) || 1
  const results = await serverApi<Paginated<Card>>(`/me/saved-courses?page=${page}`)

  return (
    <>
      <PageHeader eyebrow="FORMATION" title="Formations favorites" description="Les formations mises de côté pour plus tard." />
      {!results && <Alert tone="error">Vos favoris ne peuvent pas être chargés pour le moment.</Alert>}
      {results?.data.length === 0 && <EmptyState icon={Bookmark} title="Aucun favori">Ajoutez des formations à vos favoris depuis le <Link href="/formations" className="font-semibold text-primary">catalogue</Link>.</EmptyState>}
      {results && results.data.length > 0 && (
        <>
          <div className="grid grid-cols-1 gap-5 sm:grid-cols-2 xl:grid-cols-3">{results.data.map((course) => <CourseCard key={course.id} course={course} />)}</div>
          <div className="mt-6"><Pagination page={results.meta.current_page} lastPage={results.meta.last_page} href={(p) => `/espace/formations/favoris?page=${p}`} /></div>
        </>
      )}
    </>
  )
}
