import type { Metadata } from 'next'
import Link from 'next/link'
import { redirect } from 'next/navigation'
import { ArrowRight, CalendarDays, GraduationCap, Plus, Presentation, QrCode, UsersRound } from 'lucide-react'
import { EmptyState } from '@/components/common/empty-state'
import { PageHeader } from '@/components/espace/page-header'
import { linkButton, primaryButton } from '@/components/espace/ui'
import { OrganizationLogo } from '@/components/jobs/organization-logo'
import { Alert } from '@/components/ui/alert'
import { Badge } from '@/components/ui/badge'
import { formatDateTime } from '@/lib/format'
import { roleAtLeast } from '@/lib/organizations'
import { serverApi, serverData } from '@/lib/server/api'
import { getCurrentUser, getFeatures } from '@/lib/server/session'
import { coursePrice } from '@/lib/trainings'
import type { Paginated } from '@/lib/types/api'
import type { ManagedCourse } from '@/lib/types/trainings'
import type { MyOrganization } from '@/lib/types/user'

export const metadata: Metadata = { title: 'Formations que j’anime' }

const STATUS_TONES = { draft: 'neutral', published: 'success', archived: 'neutral', suspended: 'danger' } as const

/** Espace du formateur : toutes les formations qu'il anime ou gère, quelle que soit l'organisation. */
export default async function TeachingPage() {
  const [user, features] = await Promise.all([getCurrentUser(), getFeatures()])
  if (!user) return null
  if (!user.capabilities.teach || !features.trainings) redirect('/espace')

  const [courses, organizations] = await Promise.all([
    serverApi<Paginated<ManagedCourse>>('/me/teaching'),
    serverData<MyOrganization[]>('/me/organizations').then((list) => list ?? []),
  ])
  // Organismes où la personne peut créer des formations.
  const creators = organizations.filter((organization) => organization.type === 'training_organization' && roleAtLeast(organization.my_role, 'recruiter'))
  const list = courses?.data ?? []
  const published = list.filter((course) => course.status === 'published').length
  const learners = list.reduce((total, course) => total + (course.enrollments_count ?? 0), 0)
  const upcoming = list
    .filter((course) => course.next_session)
    .sort((a, b) => a.next_session!.starts_at.localeCompare(b.next_session!.starts_at))
    .slice(0, 4)

  return (
    <>
      <PageHeader
        eyebrow="ENSEIGNEMENT"
        title="Formations que j’anime"
        description="Vos formations, vos séances à venir et vos apprenants, dans tous les organismes où vous enseignez."
        actions={
          <div className="flex flex-wrap gap-2">
            <Link href="/espace/enseignement/presences" className={linkButton}><QrCode size={16} />Pointer les présences</Link>
            {creators.length === 1 && <Link href={`/espace/organisations/${creators[0].id}/formations/nouvelle`} className={primaryButton}><Plus size={16} />Nouvelle formation</Link>}
            {creators.length === 0 && <Link href="/espace/organisations/nouvelle?type=training_organization" className={primaryButton}><Plus size={16} />Créer mon organisme de formation</Link>}
          </div>
        }
      />

      {creators.length > 1 && (
        <div className="mb-6 flex flex-wrap gap-2">
          {creators.map((organization) => (
            <Link key={organization.id} href={`/espace/organisations/${organization.id}/formations/nouvelle`} className={linkButton}><Plus size={16} />Nouvelle formation · {organization.name}</Link>
          ))}
        </div>
      )}

      <div className="mb-6 grid grid-cols-1 gap-3 sm:grid-cols-3">
        {[
          { label: 'Formations', value: list.length, hint: `${published} publiée(s)`, icon: Presentation },
          { label: 'Apprenants inscrits', value: learners, hint: 'Toutes formations confondues', icon: UsersRound },
          { label: 'Séances à venir', value: upcoming.length, hint: upcoming[0] ? `Prochaine : ${formatDateTime(upcoming[0].next_session!.starts_at)}` : 'Aucune programmée', icon: CalendarDays },
        ].map(({ label, value, hint, icon: Icon }) => (
          <div key={label} className="rounded-xl border border-border bg-card p-5">
            <span className="flex size-10 items-center justify-center rounded-lg bg-secondary text-primary"><Icon size={19} /></span>
            <p className="mt-4 text-3xl font-bold tracking-tight">{String(value).padStart(2, '0')}</p>
            <p className="mt-1 text-sm font-semibold">{label}</p>
            <p className="mt-2 text-xs text-muted-foreground">{hint}</p>
          </div>
        ))}
      </div>

      {upcoming.length > 0 && (
        <section className="mb-6 rounded-xl border border-border bg-card p-5 sm:p-6">
          <h2 className="text-lg font-bold">Prochaines séances</h2>
          <div className="mt-4 divide-y divide-border">
            {upcoming.map((course) => (
              <Link key={course.id} href={`/espace/organisations/${course.organization.id}/formations/${course.id}/seances`} className="flex items-center gap-3 py-3 hover:text-primary">
                <CalendarDays size={18} className="shrink-0 text-primary" />
                <span className="min-w-0 flex-1">
                  <span className="block truncate text-sm font-bold">{course.title}</span>
                  <span className="block text-xs text-muted-foreground">{formatDateTime(course.next_session!.starts_at)} · {course.next_session!.mode === 'online' ? 'En ligne' : course.next_session!.city ?? 'Présentiel'}</span>
                </span>
                <ArrowRight size={16} className="text-muted-foreground" />
              </Link>
            ))}
          </div>
        </section>
      )}

      {!courses && <Alert tone="error">Vos formations ne peuvent pas être chargées pour le moment.</Alert>}
      {courses && list.length === 0 && (
        <EmptyState icon={GraduationCap} title="Aucune formation pour l’instant">
          {creators.length
            ? 'Créez votre première formation : en ligne, en présentiel ou mixte.'
            : <>Pour enseigner, créez votre organisme de formation, ou rejoignez celui qui vous emploie : communiquez-lui votre identifiant <strong className="font-mono">{user.edl_id}</strong> pour qu’il vous invite, puis qu’il vous désigne formateur d’une formation.</>}
        </EmptyState>
      )}

      {list.length > 0 && (
        <div className="divide-y divide-border rounded-xl border border-border bg-card">
          {list.map((course) => (
            <Link key={course.id} href={`/espace/organisations/${course.organization.id}/formations/${course.id}`} className="flex flex-wrap items-center gap-4 p-5 hover:bg-muted/60">
              <OrganizationLogo name={course.organization.name} url={course.organization.logo_url} className="size-11" />
              <div className="min-w-0 flex-1">
                <h3 className="font-bold">{course.title}</h3>
                <p className="mt-1 text-xs text-muted-foreground">
                  {course.organization.name} · {course.format_label} · {coursePrice(course.price)} · {course.lessons_count ?? 0} leçon(s) · {course.sessions_count ?? 0} séance(s)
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
