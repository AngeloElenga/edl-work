import type { Metadata } from 'next'
import Link from 'next/link'
import { Users } from 'lucide-react'
import { EmptyState } from '@/components/common/empty-state'
import { Pagination } from '@/components/common/pagination'
import { Avatar } from '@/components/espace/avatar'
import { AssignMembers, LearnerActions } from '@/components/trainings/manage/learner-actions'
import { ProgressBar } from '@/components/trainings/progress-bar'
import { Alert } from '@/components/ui/alert'
import { Badge } from '@/components/ui/badge'
import { formatDate, formatMoney } from '@/lib/format'
import { roleAtLeast } from '@/lib/organizations'
import { serverApi, serverData } from '@/lib/server/api'
import { getManagedOrganization } from '@/lib/server/organization'
import { getManagedCourse } from '@/lib/server/trainings'
import { ENROLLMENT_TONES, PAYMENT_TONES } from '@/lib/trainings'
import type { Paginated } from '@/lib/types/api'
import type { Learner } from '@/lib/types/trainings'
import type { OrganizationMember } from '@/lib/types/user'

export const metadata: Metadata = { title: 'Inscrits' }

const FILTERS = [
  { value: '', label: 'Tous' },
  { value: 'payment_status=pending', label: 'Règlement à confirmer' },
  { value: 'status=active', label: 'En cours' },
  { value: 'status=completed', label: 'Terminé' },
  { value: 'payment_status=refund_due', label: 'À rembourser' },
  { value: 'status=cancelled', label: 'Annulés' },
]

export default async function LearnersPage({ params, searchParams }: { params: Promise<{ id: string; courseId: string }>; searchParams: Promise<{ filtre?: string; page?: string; q?: string }> }) {
  const { id, courseId } = await params
  const { filtre = '', page, q } = await searchParams
  const filter = FILTERS.find((item) => item.value === filtre) ?? FILTERS[0]
  const [organization, course] = await Promise.all([getManagedOrganization(id), getManagedCourse(courseId)])
  const manager = roleAtLeast(organization!.my_role, 'recruiter')
  const query = new URLSearchParams(filter.value)
  if (q) query.set('q', q)
  query.set('page', String(Number(page) || 1))
  const [results, members] = await Promise.all([
    serverApi<Paginated<Learner>>(`/manage/courses/${course!.id}/learners?${query}`),
    manager && course!.visibility === 'internal' ? serverData<OrganizationMember[]>(`/organizations/${id}/members`) : Promise.resolve(null),
  ])
  const base = `/espace/organisations/${id}/formations/${course!.id}/inscrits`
  const href = (value: string, p?: number) => {
    const next = new URLSearchParams()
    if (value) next.set('filtre', value)
    if (q) next.set('q', q)
    if (p && p > 1) next.set('page', String(p))
    return `${base}${next.size ? `?${next}` : ''}`
  }

  return (
    <div>
      <div className="mb-5 flex flex-wrap items-center justify-between gap-3">
        <nav aria-label="Filtrer" className="flex flex-wrap gap-1 rounded-lg bg-muted p-1">
          {FILTERS.map((item) => (
            <Link key={item.value} href={href(item.value)} aria-current={filter.value === item.value ? 'page' : undefined}
              className="rounded-md px-3 py-1.5 text-sm font-semibold text-muted-foreground aria-[current=page]:bg-card aria-[current=page]:text-primary aria-[current=page]:shadow-sm">{item.label}</Link>
          ))}
        </nav>
        <div className="flex flex-wrap items-center gap-2">
          <form action={base} className="flex gap-2">
            {filter.value && <input type="hidden" name="filtre" value={filter.value} />}
            <input name="q" defaultValue={q} placeholder="Nom ou identifiant" aria-label="Rechercher un apprenant" className="h-10 rounded-lg border border-border bg-card px-3 text-sm outline-none focus-visible:border-primary" />
          </form>
          {members && <AssignMembers courseId={course!.id} members={members.map((member) => ({ user_id: member.user_id, full_name: member.full_name }))} />}
        </div>
      </div>

      {!results && <Alert tone="error">Les inscrits ne peuvent pas être chargés pour le moment.</Alert>}
      {results?.data.length === 0 && <EmptyState icon={Users} title="Aucun inscrit ici">{course!.status === 'published' ? 'Partagez la fiche publique de la formation pour recevoir des inscriptions.' : 'Publiez la formation pour ouvrir les inscriptions.'}</EmptyState>}
      {results && results.data.length > 0 && (
        <div className="divide-y divide-border rounded-xl border border-border bg-card">
          {results.data.map((learner) => (
            <div key={learner.id} className="flex flex-wrap items-center gap-4 p-4">
              <Link href={`${base}/${learner.id}`} className="flex min-w-0 flex-1 items-center gap-3 hover:text-primary">
                <Avatar name={learner.learner.full_name} url={learner.learner.avatar_url} className="size-11 rounded-full text-sm" />
                <span className="min-w-0">
                  <span className="block truncate font-semibold">{learner.learner.full_name}</span>
                  <span className="block truncate text-xs text-muted-foreground">
                    {learner.learner.edl_id}{learner.learner.phone ? ` · ${learner.learner.phone}` : ''} · inscrit le {formatDate(learner.enrolled_at)}
                    {learner.due_at && ` · échéance ${formatDate(learner.due_at)}`}
                  </span>
                </span>
              </Link>
              {course!.format !== 'in_person' && learner.status !== 'pending_payment' && (
                <div className="flex w-32 items-center gap-2"><ProgressBar value={learner.progress_percent} className="flex-1" /><span className="text-xs">{learner.progress_percent} %</span></div>
              )}
              {learner.attendances_count !== undefined && course!.format !== 'online' && <span className="text-xs text-muted-foreground">{learner.attendances_count} présence(s)</span>}
              <div className="flex flex-wrap items-center gap-2">
                {learner.overdue && <Badge tone="danger">En retard</Badge>}
                {learner.certificate && <Badge tone={learner.certificate.valid ? 'success' : 'danger'}>{learner.certificate.valid ? 'Attestation' : 'Attestation révoquée'}</Badge>}
                {learner.payment_status !== 'free' && <Badge tone={PAYMENT_TONES[learner.payment_status]}>{learner.payment_label}{learner.amount !== null && learner.currency ? ` · ${formatMoney(learner.amount, learner.currency)}` : ''}</Badge>}
                <Badge tone={ENROLLMENT_TONES[learner.status]}>{learner.status_label}</Badge>
              </div>
              <LearnerActions learner={learner} manager={manager} certificateType={course!.certificate_type} />
            </div>
          ))}
        </div>
      )}
      {results && <div className="mt-4"><Pagination page={results.meta.current_page} lastPage={results.meta.last_page} href={(p) => href(filter.value, p)} /></div>}
    </div>
  )
}
