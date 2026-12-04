'use client'

import Link from 'next/link'
import { usePathname } from 'next/navigation'

export type OrganizationTab = { href: string; label: string; exact?: boolean }

export function OrganizationTabs({ tabs }: { tabs: OrganizationTab[] }) {
  const pathname = usePathname()

  return (
    <nav aria-label="Sections de l’organisation" className="-mx-1 flex gap-1 overflow-x-auto border-b border-border px-1">
      {tabs.map((tab) => {
        const active = tab.exact ? pathname === tab.href : pathname.startsWith(tab.href)
        return (
          <Link key={tab.href} href={tab.href} aria-current={active ? 'page' : undefined}
            className="shrink-0 border-b-2 border-transparent px-3 py-3 text-sm font-semibold text-muted-foreground hover:text-foreground aria-[current=page]:border-primary aria-[current=page]:text-primary">
            {tab.label}
          </Link>
        )
      })}
    </nav>
  )
}
