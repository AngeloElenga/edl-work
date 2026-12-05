import type { Metadata } from 'next'
import Link from 'next/link'
import { ScanLine } from 'lucide-react'
import { linkButton } from '@/components/espace/ui'
import { SessionsManager } from '@/components/trainings/manage/sessions-manager'
import { Alert } from '@/components/ui/alert'
import { serverData } from '@/lib/server/api'
import { getManagedCourse } from '@/lib/server/trainings'
import type { City } from '@/lib/types/jobs'
import type { CourseSession } from '@/lib/types/trainings'

export const metadata: Metadata = { title: 'Séances' }

export default async function CourseSessionsPage({ params }: { params: Promise<{ id: string; courseId: string }> }) {
  const { id, courseId } = await params
  const [course, sessions, cities] = await Promise.all([
    getManagedCourse(courseId),
    serverData<CourseSession[]>(`/manage/courses/${encodeURIComponent(courseId)}/sessions`),
    serverData<City[]>('/geo/cities', { auth: false, revalidate: 3600 }),
  ])
  if (!sessions) return <Alert tone="error">Les séances ne peuvent pas être chargées pour le moment.</Alert>

  return (
    <div className="max-w-4xl">
      <div className="mb-5 flex flex-wrap items-center justify-between gap-3">
        <p className="max-w-2xl text-sm text-muted-foreground">Une séance par jour ou demi-journée. Les inscrits reçoivent un rappel la veille ; leur présence s’enregistre par QR code ou sur la liste d’appel.</p>
        <Link href={`/espace/organisations/${id}/formations/scanner`} className={linkButton}><ScanLine size={16} />Scanner la présence</Link>
      </div>
      <SessionsManager courseId={course!.id} sessions={sessions} cities={cities ?? []} base={`/espace/organisations/${id}/formations/${course!.id}/seances`} canEdit={course!.status !== 'suspended'} />
    </div>
  )
}
