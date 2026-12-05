import type { Metadata } from 'next'
import Link from 'next/link'
import { GraduationCap, Plus, ScanLine } from 'lucide-react'
import { EmptyState } from '@/components/common/empty-state'
import { linkButton, primaryButton } from '@/components/espace/ui'
import { Alert } from '@/components/ui/alert'
import { Badge } from '@/components/ui/badge'
import { formatMoney } from '@/lib/format'
import { roleAtLeast } from '@/lib/organizations'
import { serverApi, serverData } from '@/lib/server/api'
import { getManagedOrganization } from '@/lib/server/organization'
import { coursePrice } from '@/lib/trainings'
import type { Paginated } from '@/lib/types/api'
import type { ManagedCourse, TrainingStats } from '@/lib/types/trainings'

export const metadata: Metadata = { title: 'Formations' }

const STATUS_TONES = { draft: 'neutral', published: 'success', archived: 'neutral', suspended: 'danger' } as const

function Stat({ label, value, hint }: { label: string; value: React.ReactNode; hint?: string }) {
  return (
    <div className="rounded-xl border border-border bg-card p-4">
      <p className="text-xs font-semibold text-muted-foreground">{label}</p>
      <p className="mt-1 text-2xl font-bold">{value}</p>
      {hint && <p className="mt-0.5 text-xs text-muted-foreground">{hint}</p>}
    </div>
  )
}

export default async function OrganizationCoursesPage({ params }: { params: Promise<{ id: string }> }) {
  const organization = (await getManagedOrganization((await params).id))!
  const manager = roleAtLeast(organization.my_role, 'recruiter')
  const base = `/espace/organisations/${organization.id}/formations`
  const [courses, stats] = await Promise.all([
    serverApi<Paginated<ManagedCourse>>(`/organizations/${organization.id}/courses`),
    manager ? serverData<TrainingStats>(`/organizations/${organization.id}/training-stats`) : Promise.resolve(null),
  ])
  const revenue = Object.entries(stats?.revenue ?? {}).map(([currency, amount]) => formatMoney(amount, currency as 'USD' | 'CDF')).join(' · ')

  return (
    <>
      <div className="mb-5 flex flex-wrap items-center justify-between gap-3">
        <div>
          <h2 className="text-xl font-bold">Formations</h2>
          <p className="mt-1 text-sm text-muted-foreground">{manager ? 'Créez vos formations, publiez-les et suivez vos apprenants.' : 'Les formations dont vous êtes formateur.'}</p>
        </div>
        <div className="flex flex-wrap gap-2">
          <Link href={`${base}/scanner`} className={linkButton}><ScanLine size={16} />Scanner la présence</Link>
          {manager && <Link href={`${base}/nouvelle`} className={primaryButton}><Plus size={16} />Nouvelle formation</Link>}
        </div>
      </div>

      {stats && (
        <div className="mb-6 grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-4">
          <Stat label="Apprenants" value={stats.learners} hint={`${stats.active} en cours`} />
          <Stat label="Taux de réussite" value={stats.completion_rate !== null ? `${stats.completion_rate} %` : '—'} hint={`${stats.completed} formation(s) terminée(s)`} />
          <Stat label="Règlements à confirmer" value={stats.pending_payments} hint={stats.refunds_due ? `${stats.refunds_due} remboursement(s) à effectuer` : undefined} />
          <Stat label="Recettes confirmées" value={revenue || '—'} hint={stats.rating.average !== null ? `Note moyenne ${stats.rating.average.toLocaleString('fr-FR')} / 5 (${stats.rating.count} avis)` : undefined} />
        </div>
      )}

      {!courses && <Alert tone="error">Les formations ne peuvent pas être chargées pour le moment.</Alert>}
      {courses?.data.length === 0 && (
        <EmptyState icon={GraduationCap} title="Aucune formation">
          {manager ? 'Créez votre première formation : en ligne, en présentiel ou mixte.' : 'Aucune formation ne vous est confiée pour le moment.'}
        </EmptyState>
      )}
      {courses && courses.data.length > 0 && (
        <div className="divide-y divide-border rounded-xl border border-border bg-card">
          {courses.data.map((course) => (
            <Link key={course.id} href={`${base}/${course.id}`} className="flex flex-wrap items-center gap-4 p-5 hover:bg-muted/60">
              <div className="min-w-0 flex-1">
                <h3 className="font-bold">{course.title}</h3>
                <p className="mt-1 text-xs text-muted-foreground">
                  {course.format_label} · {coursePrice(course.price)} · {course.lessons_count ?? 0} leçon(s) · {course.sessions_count ?? 0} séance(s)
                  {course.visibility === 'internal' && ' · Interne'}
                </p>
              </div>
              <div className="flex flex-wrap items-center gap-2">
                <span className="text-sm text-muted-foreground">{course.enrollments_count ?? 0} inscrit(s)</span>
                {(course.pending_payments_count ?? 0) > 0 && <Badge tone="warning">{course.pending_payments_count} règlement(s) à confirmer</Badge>}
                <Badge tone={STATUS_TONES[course.status]}>{course.status_label}</Badge>
              </div>
            </Link>
          ))}
        </div>
      )}
    </>
  )
}
