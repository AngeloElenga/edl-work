import Link from 'next/link'
import { CalendarClock, MapPin, MessageSquareText, Wifi, Zap } from 'lucide-react'
import { MatchBadge } from '@/components/jobs/match-card'
import { OrganizationLogo } from '@/components/jobs/organization-logo'
import { Avatar } from '@/components/espace/avatar'
import { Badge } from '@/components/ui/badge'
import { formatDate, formatRelative } from '@/lib/format'
import { budgetLabel } from '@/lib/services'
import type { MissionCard as Mission } from '@/lib/types/services'
import { CategoryIcon } from './category-icon'

/** Carte d'une mission dans la recherche et les suggestions. */
export function MissionCard({ mission, href }: { mission: Mission; href?: string }) {
  return (
    <article className="flex h-full flex-col rounded-xl border border-border bg-card p-5 transition-shadow hover:shadow-md">
      <div className="flex items-start justify-between gap-3">
        <span className="inline-flex items-center gap-2 text-xs font-bold tracking-wide text-primary">
          <CategoryIcon name={mission.category?.icon} size={15} />{mission.category?.name ?? 'Prestation'}
        </span>
        <div className="flex shrink-0 items-center gap-1.5">
          {mission.match && <MatchBadge match={mission.match} />}
          {mission.is_urgent && <Badge tone="danger"><Zap size={12} className="mr-0.5 inline" />Urgent</Badge>}
        </div>
      </div>
      <h3 className="mt-3 text-lg font-bold leading-snug">
        <Link href={href ?? `/services/missions/${mission.id}`} className="hover:text-primary">{mission.title}</Link>
      </h3>
      <p className="mt-2 line-clamp-3 text-sm leading-6 text-muted-foreground">{mission.excerpt}</p>
      <p className="mt-4 text-lg font-bold text-foreground">{budgetLabel(mission.budget)}</p>
      <ul className="mt-3 space-y-1.5 text-sm text-muted-foreground">
        <li className="flex items-center gap-2">{mission.workplace === 'remote' ? <Wifi size={15} /> : <MapPin size={15} />}{mission.workplace === 'remote' ? 'À distance' : `${mission.location ?? 'Lieu à préciser'}${mission.workplace === 'hybrid' ? ' · en partie à distance' : ''}`}</li>
        {mission.quotes_until && <li className="flex items-center gap-2"><CalendarClock size={15} />Devis jusqu’au {formatDate(mission.quotes_until, { day: 'numeric', month: 'long' })}</li>}
        <li className="flex items-center gap-2"><MessageSquareText size={15} />{mission.quotes_count} devis reçu{mission.quotes_count > 1 ? 's' : ''}</li>
      </ul>
      {mission.skills.length > 0 && (
        <div className="mt-4 flex flex-wrap gap-1.5">
          {mission.skills.slice(0, 4).map((skill) => <span key={skill} className="rounded-full bg-secondary px-2.5 py-1 text-xs font-medium text-secondary-foreground">{skill}</span>)}
        </div>
      )}
      <div className="mt-auto flex items-center gap-2 border-t border-border pt-4 text-xs text-muted-foreground">
        {mission.client.type === 'organization'
          ? <OrganizationLogo name={mission.client.name} url={mission.client.logo_url} className="size-7 rounded-lg" />
          : <Avatar name={mission.client.name} url={mission.client.avatar_url} className="size-7 rounded-full border-0 text-[10px]" />}
        <span className="min-w-0 flex-1 truncate font-semibold text-foreground">{mission.client.name}</span>
        {mission.published_at && <span>{formatRelative(mission.published_at)}</span>}
      </div>
    </article>
  )
}
