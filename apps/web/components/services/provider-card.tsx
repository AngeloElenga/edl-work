import Link from 'next/link'
import { BadgeCheck, MapPin, Wifi } from 'lucide-react'
import { MatchBadge } from '@/components/jobs/match-card'
import { Avatar } from '@/components/espace/avatar'
import { formatMoney } from '@/lib/format'
import type { ProviderCard as Provider } from '@/lib/types/services'
import { cn } from '@/lib/utils'
import { Rating } from './rating'

const AVAILABILITY_DOT = { available: 'bg-emerald-500', busy: 'bg-amber-500', unavailable: 'bg-muted-foreground' } as const

/** Prestataire dans l'annuaire, les suggestions et les devis. */
export function ProviderCard({ provider, action }: { provider: Provider; action?: React.ReactNode }) {
  return (
    <article className="flex h-full flex-col rounded-xl border border-border bg-card p-5">
      <div className="flex items-start gap-3">
        <Avatar name={provider.full_name} url={provider.avatar_url} className="size-14 rounded-xl border-0 text-lg" />
        <div className="min-w-0 flex-1">
          <h3 className="flex items-center gap-1.5 font-bold">
            <Link href={`/services/prestataires/${provider.edl_id}`} className="truncate hover:text-primary">{provider.full_name}</Link>
            {provider.trust_level >= 3 && <BadgeCheck size={16} className="shrink-0 text-primary" aria-label="Identité contrôlée" />}
          </h3>
          <p className="mt-0.5 line-clamp-2 text-sm text-muted-foreground">{provider.headline}</p>
        </div>
        {provider.match && <MatchBadge match={provider.match} />}
      </div>
      <div className="mt-4 flex flex-wrap items-center gap-x-4 gap-y-1.5 text-sm">
        <Rating average={provider.rating.average} count={provider.rating.count} />
        <span className="text-muted-foreground">{provider.completed_contracts} mission{provider.completed_contracts > 1 ? 's' : ''} terminée{provider.completed_contracts > 1 ? 's' : ''}</span>
      </div>
      <ul className="mt-3 space-y-1.5 text-sm text-muted-foreground">
        {provider.location && <li className="flex items-center gap-2"><MapPin size={15} />{provider.location}</li>}
        {provider.works_remotely && <li className="flex items-center gap-2"><Wifi size={15} />Travaille aussi à distance</li>}
        <li className="flex items-center gap-2"><span className={cn('size-2 rounded-full', AVAILABILITY_DOT[provider.availability])} />{provider.availability_label}</li>
      </ul>
      <div className="mt-4 flex flex-wrap gap-1.5">
        {provider.categories.map((category) => <span key={category.id} className="rounded-full bg-secondary px-2.5 py-1 text-xs font-medium text-secondary-foreground">{category.name}</span>)}
      </div>
      <div className="mt-auto flex items-center justify-between gap-3 border-t border-border pt-4">
        <span className="text-sm font-semibold">{provider.rate ? `${formatMoney(provider.rate.amount, provider.rate.currency)} ${provider.rate.unit_label}` : 'Tarif sur devis'}</span>
        {action ?? <Link href={`/services/prestataires/${provider.edl_id}`} className="text-sm font-semibold text-primary">Voir le profil</Link>}
      </div>
    </article>
  )
}
