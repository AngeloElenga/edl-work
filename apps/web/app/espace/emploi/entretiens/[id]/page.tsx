import type { Metadata } from 'next'
import Link from 'next/link'
import { notFound } from 'next/navigation'
import { CalendarDays, Clock3, Info, MapPin, Phone, ShieldCheck, Video } from 'lucide-react'
import { CheckInQr } from '@/components/espace/check-in-qr'
import { InterviewActions } from '@/components/espace/interview-actions'
import { InterviewStatusBadge } from '@/components/espace/interview-status-badge'
import { BackLink, Section } from '@/components/espace/ui'
import { formatDateTime } from '@/lib/format'
import { serverData } from '@/lib/server/api'
import type { Interview } from '@/lib/types/profile'
import { placeLabel } from '@/lib/geo'

export const metadata: Metadata = { title: 'Détails de l’entretien' }

export default async function InterviewPage({ params }: { params: Promise<{ id: string }> }) {
  const { id } = await params
  const interview = (await serverData<Interview[]>('/me/interviews'))?.find((item) => item.id === id)
  if (!interview) notFound()

  const place = placeLabel(interview.location, { address: true })
  const mapUrl = interview.location.latitude !== null && interview.location.longitude !== null
    ? `https://www.google.com/maps/dir/?api=1&destination=${interview.location.latitude},${interview.location.longitude}`
    : place ? `https://www.google.com/maps/search/?api=1&query=${encodeURIComponent(`${place}, RDC`)}` : null
  const showQr = interview.status === 'confirmed' && interview.type === 'in_person' && !interview.checked_in_at

  return (
    <>
      <BackLink href="/espace/emploi/entretiens">Retour aux entretiens</BackLink>
      <div className="mt-6 flex flex-wrap items-start justify-between gap-4">
        <div>
          <p className="text-xs font-bold tracking-widest text-primary">{interview.type_label.toUpperCase()}</p>
          <h1 className="mt-2 text-3xl font-bold tracking-tight">{interview.job.title}</h1>
          <p className="mt-2 text-sm leading-6 text-muted-foreground">{interview.job.organization}</p>
        </div>
        <InterviewStatusBadge interview={interview} />
      </div>

      <div className="mt-6 grid grid-cols-1 max-w-5xl items-start gap-5 lg:grid-cols-2">
        <div className="flex flex-col gap-5">
          <Section title="Informations de l’entretien">
            <div className="mt-5 flex flex-col gap-4 text-sm text-muted-foreground">
              <p className="flex items-start gap-3"><CalendarDays size={18} className="shrink-0" />{interview.scheduled_at ? formatDateTime(interview.scheduled_at) : 'Date à confirmer'}</p>
              <p className="flex items-start gap-3"><Clock3 size={18} className="shrink-0" />{interview.duration_minutes} minutes</p>
              {interview.type === 'in_person' && place && (
                <p className="flex items-start gap-3"><MapPin size={18} className="shrink-0" /><span>{place}{mapUrl && <> · <a href={mapUrl} target="_blank" rel="noopener noreferrer" className="font-semibold text-primary">Itinéraire</a></>}</span></p>
              )}
              {interview.type === 'video' && (
                <p className="flex items-start gap-3"><Video size={18} className="shrink-0" />
                  {interview.video_link ? <a href={interview.video_link} target="_blank" rel="noopener noreferrer" className="break-all font-semibold text-primary">Rejoindre la visioconférence</a> : 'Le lien sera visible une fois l’entretien confirmé.'}
                </p>
              )}
              {interview.type === 'phone' && <p className="flex items-start gap-3"><Phone size={18} className="shrink-0" />Le recruteur vous appellera sur votre numéro.</p>}
              {interview.instructions && <p className="flex items-start gap-3"><Info size={18} className="shrink-0" /><span className="whitespace-pre-line">{interview.instructions}</span></p>}
              {interview.cancel_reason && <p className="flex items-start gap-3 text-destructive"><Info size={18} className="shrink-0" />Annulé : {interview.cancel_reason}</p>}
              {interview.checked_in_at && <p className="flex items-start gap-3 text-primary"><ShieldCheck size={18} className="shrink-0" />Présence enregistrée le {formatDateTime(interview.checked_in_at)}</p>}
            </div>
            <Link href={`/espace/emploi/candidatures/${interview.application_id}`} className="mt-5 inline-flex text-sm font-semibold text-primary">Voir la candidature →</Link>
          </Section>
          <InterviewActions interview={interview} />
        </div>

        {showQr && (
          <Section title="Check-in le jour J" description="Présentez ce QR code à l’accueil. Il prouve votre présence et ne fonctionne que pour vous, une heure avant ou après l’entretien.">
            <div className="mt-5"><CheckInQr interviewId={interview.id} /></div>
          </Section>
        )}
      </div>
    </>
  )
}
