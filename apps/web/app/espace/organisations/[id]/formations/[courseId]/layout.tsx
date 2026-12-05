import Link from 'next/link'
import { notFound } from 'next/navigation'
import { ExternalLink } from 'lucide-react'
import { BackLink } from '@/components/espace/ui'
import { OrganizationTabs, type OrganizationTab } from '@/components/organizations/organization-tabs'
import { Badge } from '@/components/ui/badge'
import { getManagedCourse } from '@/lib/server/trainings'

const STATUS_TONES = { draft: 'neutral', published: 'success', archived: 'neutral', suspended: 'danger' } as const

export default async function CourseLayout({ params, children }: { params: Promise<{ id: string; courseId: string }>; children: React.ReactNode }) {
  const { id, courseId } = await params
  const course = await getManagedCourse(courseId)
  if (!course || course.organization.id !== id) notFound()

  const base = `/espace/organisations/${id}/formations/${course.id}`
  const tabs: OrganizationTab[] = [
    { href: base, label: 'Aperçu et réglages', exact: true },
    { href: `${base}/contenu`, label: 'Contenu' },
    ...(course.format !== 'online' ? [{ href: `${base}/seances`, label: 'Séances' }] : []),
    { href: `${base}/inscrits`, label: 'Inscrits' },
  ]

  return (
    <div>
      <BackLink href={`/espace/organisations/${id}/formations`}>Formations</BackLink>
      <div className="mt-4 flex flex-wrap items-start justify-between gap-3">
        <div>
          <h2 className="text-2xl font-bold tracking-tight">{course.title}</h2>
          <p className="mt-1 flex flex-wrap items-center gap-2 text-sm text-muted-foreground">
            <Badge tone={STATUS_TONES[course.status]}>{course.status_label}</Badge>
            {course.format_label}{course.visibility === 'internal' && ' · Formation interne'}
          </p>
        </div>
        {course.status === 'published' && <Link href={`/formations/${course.slug}`} className="inline-flex items-center gap-1.5 text-sm font-semibold text-primary">Voir la fiche publique <ExternalLink size={14} /></Link>}
      </div>
      {course.status === 'suspended' && course.moderation_reason && (
        <p className="mt-3 rounded-lg border border-destructive/25 bg-destructive/5 p-3 text-sm text-destructive">Suspendue par la modération : {course.moderation_reason}</p>
      )}
      <div className="mt-4"><OrganizationTabs tabs={tabs} /></div>
      <div className="mt-6">{children}</div>
    </div>
  )
}
