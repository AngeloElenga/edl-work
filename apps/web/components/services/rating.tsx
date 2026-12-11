import { Star } from 'lucide-react'
import { cn } from '@/lib/utils'

/** Note moyenne sur 5 avec le nombre d'avis ; « Nouveau » sans avis publié. */
export function Rating({ average, count, className }: { average: number | null; count: number; className?: string }) {
  if (average === null || count === 0) return <span className={cn('text-xs font-semibold text-muted-foreground', className)}>Nouveau · pas encore d’avis</span>

  return (
    <span className={cn('inline-flex items-center gap-1 text-sm', className)} aria-label={`Note ${average.toLocaleString('fr-FR')} sur 5, ${count} avis`}>
      <Star size={15} className="fill-amber-400 text-amber-400" aria-hidden />
      <strong>{average.toLocaleString('fr-FR', { maximumFractionDigits: 1 })}</strong>
      <span className="text-muted-foreground">({count} avis)</span>
    </span>
  )
}

export function Stars({ value, size = 15 }: { value: number; size?: number }) {
  return (
    <span className="inline-flex" aria-label={`${value} sur 5`}>
      {[1, 2, 3, 4, 5].map((n) => <Star key={n} size={size} className={n <= value ? 'fill-amber-400 text-amber-400' : 'text-muted-foreground/40'} aria-hidden />)}
    </span>
  )
}
