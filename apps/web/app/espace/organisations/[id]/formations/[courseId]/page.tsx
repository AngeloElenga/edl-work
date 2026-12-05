import type { Metadata } from 'next'
import { Section } from '@/components/espace/ui'
import { CourseActions, CoverEditor, InstructorsEditor } from '@/components/trainings/manage/course-actions'
import { CourseForm } from '@/components/trainings/manage/course-form'
import { formatMoney } from '@/lib/format'
import { roleAtLeast } from '@/lib/organizations'
import { serverData } from '@/lib/server/api'
import { getManagedOrganization } from '@/lib/server/organization'
import { getCourseCategories, getManagedCourse } from '@/lib/server/trainings'
import type { TrainingStats } from '@/lib/types/trainings'
import type { OrganizationMember } from '@/lib/types/user'

export const metadata: Metadata = { title: 'Formation' }

function Figure({ label, value }: { label: string; value: React.ReactNode }) {
  return (
    <div className="rounded-lg bg-muted/60 p-3">
      <p className="text-xs text-muted-foreground">{label}</p>
      <p className="mt-0.5 text-lg font-bold">{value}</p>
    </div>
  )
}

export default async function CourseOverviewPage({ params }: { params: Promise<{ id: string; courseId: string }> }) {
  const { id, courseId } = await params
  const [organization, course] = await Promise.all([getManagedOrganization(id), getManagedCourse(courseId)])
  const manager = roleAtLeast(organization!.my_role, 'recruiter')
  const [stats, members, categories] = await Promise.all([
    serverData<TrainingStats>(`/manage/courses/${course!.id}/stats`),
    manager ? serverData<OrganizationMember[]>(`/organizations/${id}/members`) : Promise.resolve(null),
    manager ? getCourseCategories() : Promise.resolve(null),
  ])
  const revenue = Object.entries(stats?.revenue ?? {}).map(([currency, amount]) => formatMoney(amount, currency as 'USD' | 'CDF')).join(' · ')

  return (
    <div className="grid grid-cols-1 items-start gap-5 xl:grid-cols-[1.6fr_1fr]">
      <div className="space-y-5">
        {manager && (
          <Section title="Publication" description={course!.status === 'draft' ? 'Ajoutez le contenu (et les séances), puis publiez.' : undefined}>
            <div className="mt-4"><CourseActions course={course!} organizationId={id} /></div>
          </Section>
        )}
        {stats && (
          <Section title="Indicateurs">
            <div className="mt-4 grid grid-cols-1 gap-3 sm:grid-cols-3">
              <Figure label="Apprenants" value={stats.learners} />
              <Figure label="En cours" value={stats.active} />
              <Figure label="Terminé" value={`${stats.completed}${stats.completion_rate !== null ? ` (${stats.completion_rate} %)` : ''}`} />
              <Figure label="Note moyenne aux examens" value={stats.average_score !== null ? `${stats.average_score} %` : '—'} />
              <Figure label="Attestations valides" value={stats.certificates} />
              <Figure label="Avis" value={stats.rating.average !== null ? `${stats.rating.average.toLocaleString('fr-FR')} / 5 (${stats.rating.count})` : '—'} />
              {manager && <Figure label="Règlements à confirmer" value={stats.pending_payments} />}
              {manager && <Figure label="Remboursements à effectuer" value={stats.refunds_due} />}
              {manager && <Figure label="Recettes confirmées" value={revenue || '—'} />}
            </div>
          </Section>
        )}
        {manager && <CourseForm organizationId={id} course={course!} categories={categories ?? []} />}
      </div>
      {manager && (
        <div className="space-y-5">
          <Section title="Image de couverture"><div className="mt-4"><CoverEditor course={course!} /></div></Section>
          <Section title="Formateurs"><div className="mt-4"><InstructorsEditor course={course!} members={(members ?? []).map((member) => ({ user_id: member.user_id, full_name: member.full_name }))} /></div></Section>
        </div>
      )}
    </div>
  )
}
