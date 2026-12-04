import Link from 'next/link'
import { Network } from 'lucide-react'

export function Logo({ inverse = false }: { inverse?: boolean }) {
  return (
    <Link href="/" aria-label="EDL Work, accueil" className={`inline-flex items-center gap-2.5 font-bold tracking-tight ${inverse ? 'text-inverse-foreground' : 'text-foreground'}`}>
      <span className="flex size-9 items-center justify-center rounded-xl bg-primary text-primary-foreground"><Network size={21} strokeWidth={2.3} /></span>
      <span className="text-xl">
        EDL<span className={inverse ? 'text-inverse-foreground' : 'text-primary'}> Work</span>
        <span className="block text-[8px] font-semibold tracking-[.15em] opacity-60">ELECTRONIC DIGITAL LAB</span>
      </span>
    </Link>
  )
}
