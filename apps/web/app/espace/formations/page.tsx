import type { Metadata } from 'next'
import Link from 'next/link'
import { ArrowRight, GraduationCap, Lightbulb } from 'lucide-react'
import { EmptyState } from '@/components/common/empty-state'
import { Pagination } from '@/components/common/pagination'
import { PageHeader } from '@/components/espace/page-header'
import { primaryButton } from '@/components/espace/ui'
import { CourseCard } from '@/components/trainings/course-card'
import { ProgressBar } from '@/components/trainings/progress-bar'
import { Alert } from '@/components/ui/alert'
import { Badge } from '@/components/ui/badge'
import { formatDate, initials } from '@/lib/format'
import { mediaUrl } from '@/lib/media'
import { serverApi, serverData } from '@/lib/server/api'
import { ENROLLMENT_TONES } from '@/lib/trainings'
import type { Paginated } from '@/lib/types/api'
import type { CourseCard as Card, Enrollment } from '@/lib/types/trainings'

export const metadata: Metadata = { title: 'Mes formations' }

const FILTERS = [
  { value: 'all', param: '', label: 'Toutes' },
  { value: 'active', param: 'en-cours', label: 'En cours' },
  { value: 'completed', param: 'terminees', label: 'Terminées' },
]

export default async function MyTrainingsPage({ searchParams }: { searchParams: Promise<{ page?: string; etat?: string }> }) {
  const { page, etat } = await searchParams
  const filter = FILTERS.find((item) => item.param === (etat ?? '')) ?? FILTERS[0]
  const [results, suggestions] = await Promise.all([
    serverApi<Paginated<Enrollment>>(`/me/enrollments?state=${filter.value}&page=${Number(page) || 1}`),
    serverData<(Card & { reason: string })[]>('/me/course-suggestions'),
  ])
  const href = (param: string, p?: number) => {
    const params = new URLSearchParams()
    if (param) params.set('etat', param)
    if (p && p > 1) params.set('page', String(p))
    return `/espace/formations${params.size ? `?${params}` : ''}`
  }

  return (
    <>
      <PageHeader eyebrow="FORMATION" title="Mes formations" description="Suivez vos cours, vos séances et vos attestations."
        actions={<Link href="/formations" className={primaryButton}>Explorer les formations <ArrowRight size={16} /></Link>} />

      <section className="rounded-xl border border-border bg-card">
        <div className="flex flex-wrap items-end justify-between gap-4 border-b border-border p-5 sm:p-6">
          <div>
            <h2 className="text-lg font-bold">{filter.value === 'all' ? 'Toutes mes formations' : `Formations ${filter.label.toLowerCase()}`}</h2>
            <p className="mt-1 text-sm text-muted-foreground">{results?.meta.total ?? 0} formation{(results?.meta.total ?? 0) > 1 ? 's' : ''}</p>
          </div>
          <nav aria-label="Filtrer" className="flex gap-1 rounded-lg bg-muted p-1">
            {FILTERS.map((item) => (
              <Link key={item.value} href={href(item.param)} aria-current={filter.value === item.value ? 'page' : undefined}
                className="rounded-md px-3 py-1.5 text-sm font-semibold text-muted-foreground aria-[current=page]:bg-card aria-[current=page]:text-primary aria-[current=page]:shadow-sm">{item.label}</Link>
            ))}
          </nav>
        </div>
        {!results && <Alert tone="error" className="m-5">Vos formations ne peuvent pas être chargées pour le moment.</Alert>}
        {results && results.data.length === 0 && (
          <div className="p-5"><EmptyState icon={GraduationCap} title="Aucune formation ici">Parcourez le catalogue pour trouver une formation en ligne ou près de chez vous.</EmptyState></div>
        )}
        {results && results.data.length > 0 && (
          <div className="divide-y divide-border">
            {results.data.map((enrollment) => {
              const logo = mediaUrl(enrollment.course.cover_url ?? enrollment.course.organization.logo_url)
              return (
                <Link href={`/espace/formations/${enrollment.id}`} key={enrollment.id} className="flex flex-wrap items-center gap-4 p-5 hover:bg-muted/60 sm:px-6">
                  {logo ? (
                    // eslint-disable-next-line @next/next/no-img-element
                    <img src={logo} alt="" className="size-12 shrink-0 rounded-lg object-cover" />
                  ) : (
                    <span className="flex size-12 shrink-0 items-center justify-center rounded-lg bg-secondary text-xs font-bold text-primary">{initials(enrollment.course.organization.name)}</span>
                  )}
                  <div className="min-w-0 flex-1">
                    <h3 className="text-sm font-bold">{enrollment.course.title}</h3>
                    <p className="mt-1 text-xs text-muted-foreground">
                      {enrollment.course.organization.name} · {enrollment.course.format_label}
                      {enrollment.due_at && ` · À terminer avant le ${formatDate(enrollment.due_at)}`}
                    </p>
                    {enrollment.status !== 'pending_payment' && enrollment.course.format !== 'in_person' && (
                      <div className="mt-2 flex max-w-xs items-center gap-2"><ProgressBar value={enrollment.progress_percent} className="flex-1" /><span className="text-xs text-muted-foreground">{enrollment.progress_percent} %</span></div>
                    )}
                  </div>
                  <div className="flex flex-wrap gap-2">
                    {enrollment.overdue && <Badge tone="danger">Échéance dépassée</Badge>}
                    {enrollment.certificate && <Badge tone="success">Attestation</Badge>}
                    <Badge tone={ENROLLMENT_TONES[enrollment.status]}>{enrollment.status_label}</Badge>
                  </div>
                </Link>
              )
            })}
          </div>
        )}
        {results && <div className="border-t border-border p-4"><Pagination page={results.meta.current_page} lastPage={results.meta.last_page} href={(p) => href(filter.param, p)} /></div>}
      </section>

      {suggestions && suggestions.length > 0 && (
        <section className="mt-6">
          <h2 className="flex items-center gap-2 text-lg font-bold"><Lightbulb size={19} className="text-primary" />Formations pour vos objectifs</h2>
          <p className="mt-1 text-sm text-muted-foreground">Compétences demandées par les offres que vous suivez et qui manquent encore à votre profil.</p>
          <div className="mt-4 grid grid-cols-1 gap-5 sm:grid-cols-2 xl:grid-cols-3">
            {suggestions.map((course) => (
              <div key={course.id} className="flex flex-col gap-2">
                <CourseCard course={course} />
                <p className="px-1 text-xs text-muted-foreground">{course.reason}</p>
              </div>
            ))}
          </div>
        </section>
      )}
    </>
  )
}
