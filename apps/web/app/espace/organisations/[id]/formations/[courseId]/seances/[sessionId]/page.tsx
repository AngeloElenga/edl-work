import type { Metadata } from 'next'
import Link from 'next/link'
import { notFound } from 'next/navigation'
import { ScanLine } from 'lucide-react'
import { BackLink, linkButton } from '@/components/espace/ui'
import { Roster } from '@/components/trainings/manage/roster'
import { sessionPlace, sessionWhen } from '@/components/trainings/session-list'
import { serverData } from '@/lib/server/api'
import type { CourseSession, RosterEntry } from '@/lib/types/trainings'

export const metadata: Metadata = { title: 'Liste d’appel' }

export default async function RosterPage({ params }: { params: Promise<{ id: string; courseId: string; sessionId: string }> }) {
  const { id, courseId, sessionId } = await params
  const data = await serverData<{ session: CourseSession; learners: RosterEntry[]; present_count: number }>(`/manage/sessions/${encodeURIComponent(sessionId)}/attendance`)
  if (!data) notFound()

  return (
    <div className="max-w-3xl">
      <BackLink href={`/espace/organisations/${id}/formations/${courseId}/seances`}>Séances</BackLink>
      <div className="mb-5 mt-4 flex flex-wrap items-end justify-between gap-3">
        <div>
          <h3 className="text-lg font-bold first-letter:uppercase">{data.session.title ?? sessionWhen(data.session)}</h3>
          <p className="mt-1 text-sm text-muted-foreground">{data.session.title && <span className="first-letter:uppercase">{sessionWhen(data.session)} · </span>}{sessionPlace(data.session)}</p>
          <p className="mt-1 text-sm font-semibold">{data.present_count} présent(s) sur {data.learners.length}</p>
        </div>
        <Link href={`/espace/organisations/${id}/formations/scanner`} className={linkButton}><ScanLine size={16} />Scanner les QR</Link>
      </div>
      <Roster sessionId={sessionId} learners={data.learners} />
      <p className="mt-3 text-xs text-muted-foreground">La saisie manuelle est possible à partir du début de la séance. Chaque présence est journalisée avec son auteur.</p>
    </div>
  )
}
