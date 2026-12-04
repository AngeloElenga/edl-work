import type { Metadata } from 'next'
import Link from 'next/link'
import { ArrowRight, CalendarDays, MapPin, Phone, Video } from 'lucide-react'
import { InterviewStatusBadge } from '@/components/espace/interview-status-badge'
import { PageHeader } from '@/components/espace/page-header'
import { Alert } from '@/components/ui/alert'
import { formatDateTime } from '@/lib/format'
import { serverData } from '@/lib/server/api'
import type { Interview } from '@/lib/types/profile'

export const metadata: Metadata = { title: 'Mes entretiens' }

const TYPE_ICON = { in_person: MapPin, video: Video, phone: Phone }

export default async function InterviewsPage() {
  const interviews = await serverData<Interview[]>('/me/interviews')

  return (
    <>
      <PageHeader eyebrow="MES OPPORTUNITÉS" title="Mes entretiens" description="Préparez vos prochains échanges en toute sérénité." />
      {!interviews && <Alert tone="error">Vos entretiens ne peuvent pas être chargés pour le moment.</Alert>}
      {interviews && interviews.length === 0 && (
        <section className="max-w-3xl rounded-xl border border-border bg-card p-8 text-center">
          <CalendarDays className="mx-auto text-primary" size={26} />
          <p className="mt-3 font-semibold">Aucun entretien pour l’instant</p>
          <p className="mt-1 text-sm text-muted-foreground">Quand un recruteur vous propose un entretien, vous le retrouvez ici et vous êtes prévenu.</p>
        </section>
      )}
      <div className="flex max-w-3xl flex-col gap-4">
        {interviews?.map((interview) => {
          const Icon = TYPE_ICON[interview.type]
          const when = interview.scheduled_at
            ? formatDateTime(interview.scheduled_at)
            : interview.slots.length ? `${interview.slots.length} créneau${interview.slots.length > 1 ? 'x' : ''} proposé${interview.slots.length > 1 ? 's' : ''}` : 'Date à définir'
          return (
            <Link key={interview.id} href={`/espace/emploi/entretiens/${interview.id}`} className="rounded-xl border border-border bg-card p-6 transition-shadow hover:shadow-lg hover:shadow-primary/5">
              <div className="flex flex-wrap items-start gap-4">
                <span className="flex size-12 items-center justify-center rounded-lg bg-secondary text-primary"><Icon size={21} /></span>
                <div className="min-w-0 flex-1">
                  <p className="text-xs font-bold text-primary">{interview.type_label.toUpperCase()}</p>
                  <h2 className="mt-2 text-lg font-bold">{interview.job.title}</h2>
                  <p className="mt-1 text-sm text-muted-foreground">{interview.job.organization}</p>
                  <p className="mt-3 flex items-center gap-2 text-sm text-muted-foreground"><CalendarDays size={16} />{when}</p>
                </div>
                <InterviewStatusBadge interview={interview} />
              </div>
              <p className="mt-4 inline-flex items-center gap-2 text-sm font-semibold text-primary">Voir les détails <ArrowRight size={15} /></p>
            </Link>
          )
        })}
      </div>
    </>
  )
}
