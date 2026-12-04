import { Building2 } from 'lucide-react'
import { mediaUrl } from '@/lib/media'
import { cn } from '@/lib/utils'

export function OrganizationLogo({ name, url, className }: { name: string; url: string | null; className?: string }) {
  const src = mediaUrl(url)
  if (src) {
    // eslint-disable-next-line @next/next/no-img-element
    return <img src={src} alt={`Logo ${name}`} className={cn('size-12 shrink-0 rounded-xl border border-border bg-card object-contain', className)} loading="lazy" />
  }
  return (
    <span className={cn('flex size-12 shrink-0 items-center justify-center rounded-xl bg-secondary text-primary', className)} aria-hidden>
      <Building2 className="size-5" />
    </span>
  )
}
