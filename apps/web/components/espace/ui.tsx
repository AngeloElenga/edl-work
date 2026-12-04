import Link from 'next/link'
import { ArrowRight } from 'lucide-react'

/** Styles des boutons-liens de l'espace (maquette d'origine). */
export const linkButton = 'inline-flex items-center justify-center gap-2 rounded-lg border border-border bg-card px-4 py-3 text-sm font-semibold text-foreground hover:bg-muted'
export const primaryButton = 'inline-flex items-center justify-center gap-2 rounded-lg bg-primary px-4 py-3 text-sm font-semibold text-primary-foreground hover:opacity-90 disabled:opacity-50'

export function Section({ title, description, href, link = 'Voir tout', action, className = '', children }: {
  title: string
  description?: React.ReactNode
  href?: string
  link?: string
  action?: React.ReactNode
  className?: string
  children: React.ReactNode
}) {
  return (
    <section className={`rounded-xl border border-border bg-card p-5 sm:p-6 ${className}`}>
      <div className="flex items-start justify-between gap-3">
        <div>
          <h2 className="text-lg font-bold">{title}</h2>
          {description && <p className="mt-1 text-sm leading-6 text-muted-foreground">{description}</p>}
        </div>
        {href && <Link href={href} className="shrink-0 text-sm font-semibold text-primary">{link} <ArrowRight size={14} className="inline" /></Link>}
        {action}
      </div>
      {children}
    </section>
  )
}

export function BackLink({ href, children }: { href: string; children: React.ReactNode }) {
  return <Link href={href} className="inline-flex items-center gap-2 text-sm font-semibold text-primary">← {children}</Link>
}
