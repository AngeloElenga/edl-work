'use client'

import * as React from 'react'
import Link from 'next/link'
import { Bell, ChevronDown, LayoutDashboard, LogOut, Settings, ShieldCheck, UserRound } from 'lucide-react'
import { useSession } from '@/components/providers/session-provider'
import { initials } from '@/lib/format'
import { mediaUrl } from '@/lib/media'

export function UserMenu() {
  const { user, logout } = useSession()
  const [open, setOpen] = React.useState(false)
  const ref = React.useRef<HTMLDivElement>(null)

  React.useEffect(() => {
    if (!open) return
    const close = (event: MouseEvent | KeyboardEvent) => {
      if (event instanceof KeyboardEvent ? event.key === 'Escape' : !ref.current?.contains(event.target as Node)) setOpen(false)
    }
    document.addEventListener('mousedown', close)
    document.addEventListener('keydown', close)
    return () => {
      document.removeEventListener('mousedown', close)
      document.removeEventListener('keydown', close)
    }
  }, [open])

  if (!user) return null

  const items = user.staff_roles.length > 0
    ? [
        { href: '/admin', label: 'Administration', icon: ShieldCheck },
        { href: '/espace/notifications', label: 'Notifications', icon: Bell },
        { href: '/espace/parametres', label: 'Paramètres', icon: Settings },
      ]
    : [
        { href: '/espace', label: 'Mon espace', icon: LayoutDashboard },
        { href: '/espace/profil', label: 'Mon profil', icon: UserRound },
        { href: '/espace/notifications', label: 'Notifications', icon: Bell },
        { href: '/espace/parametres', label: 'Paramètres', icon: Settings },
      ]

  return (
    <div ref={ref} className="relative">
      <button
        type="button"
        onClick={() => setOpen((value) => !value)}
        aria-expanded={open}
        aria-haspopup="menu"
        className="flex items-center gap-2 rounded-lg py-1 pl-1 pr-2 text-sm font-semibold hover:bg-secondary"
      >
        {user.avatar_url
          // eslint-disable-next-line @next/next/no-img-element
          ? <img src={mediaUrl(user.avatar_url)!} alt="" className="size-9 rounded-full object-cover" />
          : <span className="flex size-9 items-center justify-center rounded-full bg-secondary text-xs font-bold text-primary">{initials(user.full_name)}</span>}
        <span className="hidden max-w-32 truncate sm:inline">{user.first_name}</span>
        <ChevronDown className="size-4 text-muted-foreground" aria-hidden />
      </button>

      {open && (
        <div role="menu" className="absolute right-0 z-50 mt-2 w-64 overflow-hidden rounded-xl border border-border bg-card shadow-lg">
          <div className="border-b border-border px-4 py-3">
            <p className="truncate font-semibold">{user.full_name}</p>
            <p className="font-mono text-xs text-muted-foreground">{user.edl_id}</p>
          </div>
          <div className="p-1.5">
            {items.map(({ href, label, icon: Icon }) => (
              <Link key={href} href={href} role="menuitem" onClick={() => setOpen(false)} className="flex items-center gap-2.5 rounded-lg px-2.5 py-2 text-sm hover:bg-muted">
                <Icon className="size-4 text-muted-foreground" aria-hidden />
                {label}
              </Link>
            ))}
            <button type="button" role="menuitem" onClick={logout} className="flex w-full items-center gap-2.5 rounded-lg px-2.5 py-2 text-left text-sm text-destructive hover:bg-destructive/5">
              <LogOut className="size-4" aria-hidden />
              Se déconnecter
            </button>
          </div>
        </div>
      )}
    </div>
  )
}
