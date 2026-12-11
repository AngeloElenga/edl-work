'use client'

import Link from 'next/link'
import { usePathname } from 'next/navigation'
import {
  ArrowLeft, Award, Bell, ClipboardList, FileSignature, Presentation, QrCode, Scale, Wrench, BookOpen, BookmarkCheck, BriefcaseBusiness, CalendarDays, CircleHelp, FileText, GraduationCap,
  BadgeCheck, Building2, Flag, LayoutDashboard, MailOpen, MapPinned, Menu, Plus, ScrollText, Settings, ShieldAlert, ShieldCheck, Sparkles, ToggleRight, UserRound, UsersRound, type LucideIcon,
} from 'lucide-react'
import { Logo } from '@/components/layout/logo'
import { NotificationBell } from '@/components/layout/notification-bell'
import { LogoutButton } from '@/components/layout/logout-button'
import { UserMenu } from '@/components/layout/user-menu'
import { ThemeToggle } from '@/components/theme/theme-toggle'
import type { NavIcon, NavSection } from '@/lib/espace-nav'

const ICONS: Record<NavIcon, LucideIcon> = {
  dashboard: LayoutDashboard, bell: Bell, applications: FileText, saved: BookmarkCheck, profile: UserRound, interviews: CalendarDays,
  experiences: BriefcaseBusiness, education: GraduationCap, skills: Sparkles, documents: BookOpen, settings: Settings, security: ShieldCheck, organization: Building2, plus: Plus, invitations: MailOpen,
  users: UsersRound, verification: BadgeCheck, reports: Flag, switches: ToggleRight, audit: ScrollText, admin: ShieldCheck, moderation: ShieldAlert, map: MapPinned, trainings: GraduationCap, certificate: Award, teaching: Presentation, scanner: QrCode, missions: ClipboardList, contracts: FileSignature, quotes: FileText, provider: Wrench, disputes: Scale,
}

const link = 'flex items-center gap-3 rounded-lg px-3 py-2.5 text-sm font-medium text-muted-foreground transition-colors hover:bg-secondary hover:text-primary aria-[current=page]:bg-secondary aria-[current=page]:font-semibold aria-[current=page]:text-primary'

function isActive(pathname: string, href: string, exact?: boolean) {
  return exact ? pathname === href : pathname === href || pathname.startsWith(`${href}/`)
}

function Navigation({ sections, pathname, area }: { sections: NavSection[]; pathname: string; area: string }) {
  return (
    <>
      {sections.map((section, index) => (
        <div key={section.title} className={index > 0 ? 'mt-8' : undefined}>
          <p className="px-3 text-[11px] font-bold tracking-[.13em] text-muted-foreground">{section.title}</p>
          <div className="mt-3 flex flex-col gap-1">
            {section.items.map(({ href, label, icon, exact }) => {
              const Icon = ICONS[icon]
              return <Link key={href} href={href} aria-current={isActive(pathname, href, exact) ? 'page' : undefined} className={link}><Icon size={18} />{label}</Link>
            })}
          </div>
        </div>
      ))}
      <div className="mt-8 border-t border-border pt-4">
        {area !== 'Mon espace' && <Link href="/espace" className={link}><LayoutDashboard size={18} />Mon espace</Link>}
        <Link href="/" className={link}><ArrowLeft size={18} />Retour au site</Link>
        <LogoutButton />
      </div>
    </>
  )
}

/** Mise en page de l'espace personnel : menu latéral, barre du haut, contenu. */
export function EspaceShell({ sections, area = 'Mon espace', help = true, children }: { sections: NavSection[]; area?: string; help?: boolean; children: React.ReactNode }) {
  const pathname = usePathname()
  const current = sections.flatMap((section) => section.items).filter((item) => isActive(pathname, item.href, item.exact)).sort((a, b) => b.href.length - a.href.length)[0]
  const title = current?.label ?? area

  return (
    <div className="min-h-screen bg-background lg:flex">
      <aside className="hidden min-h-screen w-64 shrink-0 border-r border-border bg-card px-5 py-6 lg:block">
        <div className="px-2"><Logo /></div>
        <nav aria-label="Mon espace" className="mt-10"><Navigation sections={sections} pathname={pathname} area={area} /></nav>
        {help && <div className="mt-9 rounded-xl bg-secondary p-4">
          <CircleHelp size={19} className="text-primary" />
          <p className="mt-3 text-sm font-bold">Un coup de pouce ?</p>
          <p className="mt-1 text-xs leading-5 text-muted-foreground">Découvrez les opportunités qui vous correspondent.</p>
          <Link href="/emplois" className="mt-3 inline-block text-xs font-bold text-primary">Explorer les emplois →</Link>
        </div>}
      </aside>
      <div className="min-w-0 flex-1">
        <header className="flex h-20 items-center justify-between gap-4 border-b border-border bg-card px-5 sm:px-8">
          <div className="flex items-center gap-3">
            <details className="relative lg:hidden" key={pathname}>
              <summary aria-label="Ouvrir la navigation" className="flex size-10 cursor-pointer list-none items-center justify-center rounded-lg border border-border"><Menu size={19} /></summary>
              <nav aria-label="Mon espace" className="absolute left-0 top-12 z-50 max-h-[80vh] w-64 overflow-y-auto rounded-xl border border-border bg-card p-4 shadow-xl"><Navigation sections={sections} pathname={pathname} area={area} /></nav>
            </details>
            <div>
              <p className="hidden text-xs text-muted-foreground sm:block">{area} <span className="mx-1">/</span> {title}</p>
              <p className="mt-1 text-sm font-bold">{title}</p>
            </div>
          </div>
          <div className="flex items-center gap-2 sm:gap-3">
            <ThemeToggle />
            <NotificationBell />
            <div className="hidden h-8 w-px bg-border sm:block" />
            <UserMenu />
          </div>
        </header>
        <main className="mx-auto max-w-[1400px] px-5 py-6 sm:px-8 sm:py-8">{children}</main>
      </div>
    </div>
  )
}
