import { Sparkles } from 'lucide-react'
import type { Match } from '@/lib/types/jobs'
import { cn } from '@/lib/utils'

const COLORS: Record<Match['level'], string> = {
  strong: 'bg-emerald-500',
  good: 'bg-primary',
  partial: 'bg-amber-500',
  weak: 'bg-muted-foreground',
}

export function MatchBadge({ match, className }: { match: Match; className?: string }) {
  return (
    <span className={cn('inline-flex items-center gap-1 rounded-full bg-secondary px-2.5 py-1 text-xs font-semibold text-primary', className)} title={match.level_label}>
      <Sparkles size={12} aria-hidden />{match.score} %
    </span>
  )
}

/** Détail de la correspondance : chaque critère avec son explication. Aide à décider, n'exclut personne. */
export function MatchCard({ match, title = 'Correspondance avec le profil', note }: { match: Match; title?: string; note?: string }) {
  return (
    <section className="rounded-xl border border-border bg-card p-5">
      <div className="flex items-center justify-between gap-3">
        <h2 className="flex items-center gap-2 font-bold"><Sparkles size={17} className="text-primary" />{title}</h2>
        <span className="text-2xl font-bold">{match.score} %</span>
      </div>
      <p className="mt-1 text-sm font-semibold text-muted-foreground">{match.level_label}</p>
      <ul className="mt-4 space-y-3">
        {match.criteria.map((criterion) => (
          <li key={criterion.key} className="text-sm">
            <div className="flex items-center justify-between gap-2"><span className="font-semibold">{criterion.label}</span><span className="text-xs text-muted-foreground">{criterion.score}/{criterion.max}</span></div>
            <div className="mt-1 h-1.5 overflow-hidden rounded-full bg-muted"><div className={cn('h-full rounded-full', COLORS[match.level])} style={{ width: `${(criterion.score / criterion.max) * 100}%` }} /></div>
            <p className="mt-1 text-xs leading-5 text-muted-foreground">{criterion.detail}</p>
          </li>
        ))}
      </ul>
      <p className="mt-4 text-xs text-muted-foreground">{note ?? 'Calcul indicatif à partir du profil : il ne remplace pas l’avis du recruteur.'}</p>
    </section>
  )
}
