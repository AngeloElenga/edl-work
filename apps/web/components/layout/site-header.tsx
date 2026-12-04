'use client'

import Link from 'next/link'
import { usePathname } from 'next/navigation'
import { LayoutDashboard, Menu } from 'lucide-react'
import { useSession } from '@/components/providers/session-provider'
import { ThemeToggle } from '@/components/theme/theme-toggle'
import { homeFor } from '@/lib/account'
import { Logo } from './logo'
import { LogoutButton } from './logout-button'
import { NotificationBell } from './notification-bell'
import { UserMenu } from './user-menu'

export const NAV = [
  { label: 'Accueil', href: '/' },
  { label: 'Emplois', href: '/emplois' },
  { label: 'Formations', href: '/formations' },
  { label: 'Services', href: '/services' },
  { label: 'À propos', href: '/a-propos' },
]

export function Header() {
  const { user } = useSession()
  const pathname = usePathname()
  // Depuis l'accueil, pas d'adresse de retour : la connexion mène à l'espace de l'utilisateur.
  const login = pathname === '/' ? '/connexion' : `/connexion?redirect=${encodeURIComponent(pathname)}`
  const mobileLinks = user
    ? [...NAV, user.staff_roles.length ? { label: 'Administration', href: '/admin' } : { label: 'Mon espace', href: '/espace' }]
    : [...NAV, { label: 'Connexion', href: login }, { label: 'Créer un compte', href: '/inscription' }]

  return (
    <header className="border-b border-border bg-card">
      <div className="container-site flex h-20 items-center justify-between gap-6">
        <Logo />
        <nav aria-label="Navigation principale" className="hidden items-center gap-8 lg:flex">
          {NAV.map((item) => (
            <Link key={item.href} href={item.href} aria-current={pathname === item.href ? 'page' : undefined}
              className="text-sm font-medium text-foreground transition-colors hover:text-primary aria-[current=page]:text-primary">
              {item.label}
            </Link>
          ))}
        </nav>
        <div className="flex items-center gap-2 sm:gap-3">
          <ThemeToggle />
          {user ? (
            <>
              <Link href={homeFor(user)} className="hidden items-center gap-2 text-sm font-semibold hover:text-primary md:flex"><LayoutDashboard size={17} />{user.staff_roles.length ? 'Administration' : 'Mon espace'}</Link>
              <NotificationBell />
              <UserMenu />
            </>
          ) : (
            <div className="hidden items-center gap-6 md:flex">
              <Link href={login} className="text-sm font-semibold hover:text-primary">Connexion</Link>
              <Link href="/inscription" className="rounded-lg bg-primary px-5 py-3 text-sm font-semibold text-primary-foreground transition-opacity hover:opacity-90">Créer un compte</Link>
            </div>
          )}
          <details className="relative lg:hidden" key={pathname}>
            <summary className="flex size-11 cursor-pointer list-none items-center justify-center rounded-lg border border-border" aria-label="Ouvrir le menu"><Menu size={21} /></summary>
            <nav className="absolute right-0 z-50 mt-3 flex w-56 flex-col gap-1 rounded-xl border border-border bg-card p-3 shadow-xl" aria-label="Navigation mobile">
              {mobileLinks.map((item) => <Link key={item.href} href={item.href} className="rounded-lg px-3 py-2.5 text-sm hover:bg-muted">{item.label}</Link>)}
              {user && <div className="mt-1 border-t border-border pt-1"><LogoutButton /></div>}
            </nav>
          </details>
        </div>
      </div>
    </header>
  )
}
