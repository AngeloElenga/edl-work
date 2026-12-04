import Link from 'next/link'
import { ChevronLeft, ChevronRight } from 'lucide-react'
import { cn } from '@/lib/utils'

/** Pagination par liens : chaque page a sa propre adresse. */
export function Pagination({ page, lastPage, href }: { page: number; lastPage: number; href: (page: number) => string }) {
  if (lastPage <= 1) return null

  const link = 'flex h-10 items-center gap-1 rounded-lg border border-border bg-card px-3 text-sm font-medium hover:bg-muted'
  return (
    <nav aria-label="Pagination" className="flex items-center justify-between gap-3">
      {page > 1 ? <Link href={href(page - 1)} className={link}><ChevronLeft className="size-4" aria-hidden />Précédente</Link> : <span />}
      <span className="text-sm text-muted-foreground">Page {page} sur {lastPage}</span>
      {page < lastPage ? <Link href={href(page + 1)} className={cn(link)}>Suivante<ChevronRight className="size-4" aria-hidden /></Link> : <span />}
    </nav>
  )
}
