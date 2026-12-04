import { initials } from '@/lib/format'

export function Avatar({ name, url, className = 'size-20 rounded-2xl text-2xl' }: { name: string; url: string | null; className?: string }) {
  if (url) {
    // eslint-disable-next-line @next/next/no-img-element
    return <img src={url} alt={`Photo de ${name}`} className={`shrink-0 border-4 border-card object-cover ${className}`} />
  }
  return <span className={`flex shrink-0 items-center justify-center border-4 border-card bg-primary font-bold text-primary-foreground ${className}`}>{initials(name)}</span>
}
