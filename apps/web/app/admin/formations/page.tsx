import type { Metadata } from 'next'
import Link from 'next/link'
import { ExternalLink } from 'lucide-react'
import { ReasonAction } from '@/components/admin/reason-action'
import { Pagination } from '@/components/common/pagination'
import { PageHeader } from '@/components/espace/page-header'
import { Alert } from '@/components/ui/alert'
import { Badge } from '@/components/ui/badge'
import { formatDate } from '@/lib/format'
import { serverApi } from '@/lib/server/api'
import { coursePrice } from '@/lib/trainings'
import type { Paginated } from '@/lib/types/api'
import type { ManagedCourse } from '@/lib/types/trainings'

export const metadata: Metadata = { title: 'Formations' }

const FILTERS = [
  { value: '', label: 'Publiées et archivées' },
  { value: 'published', label: 'Publiées' },
  { value: 'suspended', label: 'Suspendues' },
]

export default async function AdminCoursesPage({ searchParams }: { searchParams: Promise<{ page?: string; statut?: string; q?: string }> }) {
  const { page, statut = '', q } = await searchParams
  const query = new URLSearchParams({ page: String(Number(page) || 1) })
  if (statut) query.set('status', statut)
  if (q) query.set('q', q)
  const results = await serverApi<Paginated<ManagedCourse>>(`/admin/courses?${query}`)
  const href = (value: string, p?: number) => `/admin/formations?${new URLSearchParams({ ...(value ? { statut: value } : {}), ...(q ? { q } : {}), ...(p && p > 1 ? { page: String(p) } : {}) })}`

  return (
    <>
      <PageHeader eyebrow="MODÉRATION" title="Formations" description="Suspendre une formation la retire du catalogue ; l’organisme voit le motif et les inscrits gardent leur accès." />
      <div className="mb-5 flex flex-wrap items-center justify-between gap-3">
        <nav aria-label="Filtrer" className="inline-flex gap-1 rounded-lg bg-muted p-1">
          {FILTERS.map((filter) => (
            <Link key={filter.value} href={href(filter.value)} aria-current={statut === filter.value ? 'page' : undefined}
              className="rounded-md px-3 py-1.5 text-sm font-semibold text-muted-foreground aria-[current=page]:bg-card aria-[current=page]:text-primary aria-[current=page]:shadow-sm">{filter.label}</Link>
          ))}
        </nav>
        <form action="/admin/formations" className="flex gap-2">
          {statut && <input type="hidden" name="statut" value={statut} />}
          <input name="q" defaultValue={q} placeholder="Titre" aria-label="Rechercher une formation" className="h-10 rounded-lg border border-border bg-card px-3 text-sm outline-none focus-visible:border-primary" />
        </form>
      </div>
      {!results && <Alert tone="error">Les formations ne peuvent pas être chargées.</Alert>}
      {results?.data.length === 0 && <p className="rounded-xl border border-border bg-card p-8 text-center text-sm text-muted-foreground">Aucune formation.</p>}
      <div className="flex flex-col gap-3">
        {results?.data.map((course) => (
          <article key={course.id} className="rounded-xl border border-border bg-card p-5">
            <div className="flex flex-wrap items-start justify-between gap-3">
              <div className="min-w-0">
                <h2 className="font-bold"><Link href={`/formations/${course.slug}`} className="inline-flex items-center gap-1.5 hover:text-primary">{course.title}<ExternalLink size={14} /></Link></h2>
                <p className="mt-1 text-sm text-muted-foreground">{course.organization.name} · {course.format_label} · {coursePrice(course.price)} · {course.enrollments_count ?? 0} inscrit(s){course.published_at ? ` · publiée le ${formatDate(course.published_at)}` : ''}</p>
                {course.moderation_reason && <p className="mt-2 text-sm text-destructive">Motif : {course.moderation_reason}</p>}
              </div>
              <Badge tone={course.status === 'suspended' ? 'danger' : course.status === 'published' ? 'success' : 'neutral'}>{course.status_label}</Badge>
            </div>
            <div className="mt-3 flex flex-wrap gap-2">
              {course.status !== 'suspended'
                ? <ReasonAction label="Suspendre" title="Suspendre la formation" description="Elle disparaît du catalogue. L’organisme voit le motif." endpoint={`/admin/courses/${course.id}/suspend`} tone="danger" />
                : <ReasonAction label="Rétablir" title="Rétablir la formation" endpoint={`/admin/courses/${course.id}/restore`} minLength={5} />}
            </div>
          </article>
        ))}
      </div>
      {results && <div className="mt-5"><Pagination page={results.meta.current_page} lastPage={results.meta.last_page} href={(p) => href(statut, p)} /></div>}
    </>
  )
}
