'use client'

import * as React from 'react'
import Link from 'next/link'
import { usePathname } from 'next/navigation'
import { Bell } from 'lucide-react'
import { api } from '@/lib/api/client'

/** Cloche commune à toute l'application : le nombre de non lues est actualisé à chaque page et toutes les 2 minutes. */
export function NotificationBell() {
  const pathname = usePathname()
  const [count, setCount] = React.useState(0)

  React.useEffect(() => {
    let active = true
    const load = () => api.get<{ data: { unread: number } }>('/me/notifications/unread-count')
      .then((body) => { if (active) setCount(body.data.unread) })
      .catch(() => undefined)

    load()
    const timer = window.setInterval(load, 120_000)
    return () => {
      active = false
      window.clearInterval(timer)
    }
  }, [pathname])

  return (
    <Link href="/espace/notifications" aria-label={count > 0 ? `Notifications, ${count} non lues` : 'Notifications'} className="relative flex size-10 items-center justify-center rounded-lg text-muted-foreground hover:bg-secondary hover:text-primary">
      <Bell size={19} aria-hidden />
      {count > 0 && (
        <span className="absolute right-1 top-1 flex min-w-4.5 items-center justify-center rounded-full bg-destructive px-1 text-[10px] font-bold text-white">
          {count > 99 ? '99+' : count}
        </span>
      )}
    </Link>
  )
}
