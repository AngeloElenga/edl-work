import type { Metadata } from 'next'
import Link from 'next/link'
import { notFound } from 'next/navigation'
import { CalendarDays, Clock3, Info, MapPin, Phone, ShieldCheck, Star, Video } from 'lucide-react'
import { InterviewStatusBadge } from '@/components/espace/interview-status-badge'
import { BackLink, Section } from '@/components/espace/ui'
import { InterviewManager } from '@/components/recruitment/interview-manager'
import { formatDateTime } from '@/lib/format'
import { serverData } from '@/lib/server/api'
import { getManagedOrganization } from '@/lib/server/organization'
import type { ManagedInterview } from '@/lib/types/recruitment'
import { placeLabel } from '@/lib/geo'

export const metadata: Metadata = { title: 'Entretien' }

export default async function ManagedInterviewPage({ params }: { params: Promise<{ id: string; interviewId: string }> }) {
  const { id, interviewId } = await params
  const [organization, interview] = await Promise.all([
    getManagedOrganization(id),
    serverData<ManagedInterview>(`/manage/interviews/${encodeURIComponent(interviewId)}`),
  ])
  if (!organization || !interview) notFound()
  const place = placeLabel(interview.location, { address: true })

  return (
    <>
      <BackLink href={`/espace/organisations/${organization.id}/entretiens`}>Retour aux entretiens</BackLink>
      <div className="mt-5 flex flex-wrap items-start justify-between gap-3">
        <div>
          <h2 className="text-xl font-bold">{interview.candidate.full_name}</h2>
          <p className="mt-1 text-sm text-muted-foreground">{interview.job.title} · {interview.type_label}</p>
        </div>
        <InterviewStatusBadge interview={interview} />
      </div>
      <div className="mt-5 grid grid-cols-1 items-start gap-5 lg:grid-cols-2">
        <Section title="Informations">
          <div className="mt-5 flex flex-col gap-4 text-sm text-muted-foreground">
            <p className="flex items-start gap-3"><CalendarDays size={18} className="shrink-0" />{interview.scheduled_at ? formatDateTime(interview.scheduled_at) : 'En attente de confirmation du candidat'}</p>
            {!interview.scheduled_at && interview.slots.length > 0 && (
              <ul className="ml-8 list-disc space-y-1">{interview.slots.map((slot) => <li key={slot.id}>{formatDateTime(slot.starts_at)}</li>)}</ul>
            )}
            <p className="flex items-start gap-3"><Clock3 size={18} className="shrink-0" />{interview.duration_minutes} minutes</p>
            {interview.type === 'in_person' && place && <p className="flex items-start gap-3"><MapPin size={18} className="shrink-0" />{place}</p>}
            {interview.type === 'video' && interview.video_link && <a href={interview.video_link} target="_blank" rel="noopener noreferrer" className="flex items-start gap-3 break-all font-semibold text-primary"><Video size={18} className="shrink-0" />{interview.video_link}</a>}
            {interview.candidate.phone && <a href={`tel:${interview.candidate.phone}`} className="flex items-start gap-3 hover:text-primary"><Phone size={18} className="shrink-0" />{interview.candidate.phone}</a>}
            {interview.instructions && <p className="flex items-start gap-3"><Info size={18} className="shrink-0" /><span className="whitespace-pre-line">{interview.instructions}</span></p>}
            {interview.checked_in_at && <p className="flex items-start gap-3 font-semibold text-primary"><ShieldCheck size={18} className="shrink-0" />Arrivée enregistrée à {formatDateTime(interview.checked_in_at)}</p>}
            {interview.cancel_reason && <p className="flex items-start gap-3 text-destructive"><Info size={18} className="shrink-0" />Annulé : {interview.cancel_reason}</p>}
          </div>
          <Link href={`/espace/organisations/${organization.id}/candidatures/${interview.application_id}`} className="mt-5 inline-flex text-sm font-semibold text-primary">Voir la candidature →</Link>
        </Section>

        {interview.report ? (
          <Section title="Compte rendu">
            <p className="mt-3 flex items-center gap-1">{[1, 2, 3, 4, 5].map((value) => <Star key={value} size={18} className={value <= (interview.rating ?? 0) ? 'fill-amber-400 text-amber-400' : 'text-muted-foreground'} />)}<span className="ml-2 text-sm font-semibold">{interview.recommendation_label}</span></p>
            <p className="mt-3 whitespace-pre-line text-sm leading-7 text-muted-foreground">{interview.report}</p>
          </Section>
        ) : (
          <InterviewManager interview={interview} />
        )}
      </div>
    </>
  )
}
