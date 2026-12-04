import type { Metadata } from 'next'
import Link from 'next/link'
import { notFound } from 'next/navigation'
import { CalendarDays, ChevronRight, MapPin, Phone, ScanLine, Video } from 'lucide-react'
import { InterviewStatusBadge } from '@/components/espace/interview-status-badge'
import { primaryButton } from '@/components/espace/ui'
import { Alert } from '@/components/ui/alert'
import { formatDateTime } from '@/lib/format'
import { roleAtLeast } from '@/lib/organizations'
import { serverData } from '@/lib/server/api'
import { getManagedOrganization } from '@/lib/server/organization'
import type { ManagedInterview } from '@/lib/types/recruitment'

export const metadata: Metadata = { title: 'Entretiens' }

const ICON = { in_person: MapPin, video: Video, phone: Phone }

export default async function InterviewsPage({ params, searchParams }: { params: Promise<{ id: string }>; searchParams: Promise<{ vue?: string }> }) {
  const organization = (await getManagedOrganization((await params).id))!
  if (!roleAtLeast(organization.my_role, 'recruiter')) notFound()
  const all = (await searchParams).vue === 'tous'
  const today = new Date().toISOString().slice(0, 10)
  const interviews = await serverData<ManagedInterview[]>(`/organizations/${organization.id}/interviews${all ? '' : `?from=${today}`}`)
  const base = `/espace/organisations/${organization.id}`

  return (
    <section className="rounded-xl border border-border bg-card">
      <div className="flex flex-wrap items-center justify-between gap-4 border-b border-border p-5 sm:p-6">
        <nav aria-label="Filtrer" className="flex gap-1 rounded-lg bg-muted p-1">
          <Link href={`${base}/entretiens`} aria-current={!all ? 'page' : undefined} className="rounded-md px-3 py-1.5 text-sm font-semibold text-muted-foreground aria-[current=page]:bg-card aria-[current=page]:text-primary aria-[current=page]:shadow-sm">À venir</Link>
          <Link href={`${base}/entretiens?vue=tous`} aria-current={all ? 'page' : undefined} className="rounded-md px-3 py-1.5 text-sm font-semibold text-muted-foreground aria-[current=page]:bg-card aria-[current=page]:text-primary aria-[current=page]:shadow-sm">Tous</Link>
        </nav>
        <Link href={`${base}/entretiens/scanner`} className={primaryButton}><ScanLine size={16} />Scanner un QR de présence</Link>
      </div>
      {!interviews && <Alert tone="error" className="m-5">Les entretiens ne peuvent pas être chargés pour le moment.</Alert>}
      {interviews?.length === 0 && <p className="p-10 text-center text-sm text-muted-foreground">Aucun entretien {all ? '' : 'à venir'}. Proposez-en un depuis une candidature.</p>}
      <div className="divide-y divide-border">
        {interviews?.map((interview) => {
          const Icon = ICON[interview.type]
          return (
            <Link key={interview.id} href={`${base}/entretiens/${interview.id}`} className="flex flex-wrap items-center gap-4 p-5 hover:bg-muted/60 sm:px-6">
              <span className="flex size-11 shrink-0 items-center justify-center rounded-lg bg-secondary text-primary"><Icon size={19} /></span>
              <div className="min-w-0 flex-1">
                <p className="text-sm font-bold">{interview.candidate.full_name}</p>
                <p className="mt-1 text-xs text-muted-foreground">{interview.job.title}</p>
                <p className="mt-1 flex items-center gap-1.5 text-xs text-muted-foreground"><CalendarDays size={13} />{interview.scheduled_at ? formatDateTime(interview.scheduled_at) : `${interview.slots.length} créneau${interview.slots.length > 1 ? 'x' : ''} proposé${interview.slots.length > 1 ? 's' : ''}`}</p>
              </div>
              <InterviewStatusBadge interview={interview} />
              <ChevronRight size={17} className="text-muted-foreground" />
            </Link>
          )
        })}
      </div>
    </section>
  )
}
