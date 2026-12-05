import { CalendarDays, MapPin, Video } from 'lucide-react'
import { Badge } from '@/components/ui/badge'
import { formatDate } from '@/lib/format'
import { placeLabel } from '@/lib/geo'
import type { CourseSession } from '@/lib/types/trainings'

const time = (value: string) => new Date(value).toLocaleTimeString('fr-FR', { hour: '2-digit', minute: '2-digit', timeZone: 'Africa/Kinshasa' })

export function sessionWhen(session: CourseSession): string {
  return `${formatDate(session.starts_at, { weekday: 'long', day: 'numeric', month: 'long', year: 'numeric' })}, ${time(session.starts_at)} – ${time(session.ends_at)}`
}

export function sessionPlace(session: CourseSession): string {
  return session.mode === 'online' ? 'Classe virtuelle' : placeLabel(session.location, { address: true }) || 'Lieu communiqué aux inscrits'
}

/** Séances d'une formation ; `extra` ajoute du contenu par séance (lien, présence, QR…). */
export function SessionList({ sessions, extra }: { sessions: CourseSession[]; extra?: (session: CourseSession) => React.ReactNode }) {
  if (sessions.length === 0) return <p className="text-sm text-muted-foreground">Aucune séance programmée pour le moment.</p>

  return (
    <ul className="space-y-3">
      {sessions.map((session) => (
        <li key={session.id} className={`rounded-xl border border-border p-4 ${session.status === 'cancelled' ? 'bg-muted/50' : 'bg-card'}`}>
          <div className="flex flex-wrap items-start justify-between gap-2">
            <div className="min-w-0">
              {session.title && <p className="font-semibold">{session.title}</p>}
              <p className="flex items-center gap-2 text-sm"><CalendarDays size={15} className="shrink-0 text-primary" /><span className="first-letter:uppercase">{sessionWhen(session)}</span></p>
              <p className="mt-1 flex items-center gap-2 text-sm text-muted-foreground">
                {session.mode === 'online' ? <Video size={15} className="shrink-0" /> : <MapPin size={15} className="shrink-0" />}
                {sessionPlace(session)}
              </p>
            </div>
            <Badge tone={session.status === 'cancelled' ? 'danger' : session.status === 'completed' ? 'neutral' : 'primary'}>{session.status_label}</Badge>
          </div>
          {session.status === 'cancelled' && session.cancel_reason && <p className="mt-2 text-sm text-muted-foreground">Motif : {session.cancel_reason}</p>}
          {extra?.(session)}
        </li>
      ))}
    </ul>
  )
}
