'use client'

import * as React from 'react'
import { useRouter } from 'next/navigation'
import { CheckCheck, Trash2 } from 'lucide-react'
import { Button } from '@/components/ui/button'
import { api } from '@/lib/api/client'
import { formatRelative } from '@/lib/format'
import type { AppNotification } from '@/lib/types/notifications'
import { cn } from '@/lib/utils'

export function NotificationList({ notifications, unread }: { notifications: AppNotification[]; unread: number }) {
  const router = useRouter()
  const [items, setItems] = React.useState(notifications)
  React.useEffect(() => setItems(notifications), [notifications])

  const open = async (notification: AppNotification) => {
    if (!notification.read) {
      setItems((list) => list.map((item) => (item.id === notification.id ? { ...item, read: true } : item)))
      await api.post(`/me/notifications/${notification.id}/read`).catch(() => undefined)
    }
    if (notification.link) router.push(notification.link)
    else router.refresh()
  }

  const remove = async (id: string) => {
    setItems((list) => list.filter((item) => item.id !== id))
    await api.delete(`/me/notifications/${id}`).catch(() => undefined)
    router.refresh()
  }

  const readAll = async () => {
    setItems((list) => list.map((item) => ({ ...item, read: true })))
    await api.post('/me/notifications/read-all').catch(() => undefined)
    router.refresh()
  }

  return (
    <div className="space-y-3">
      {unread > 0 && (
        <div className="flex justify-end">
          <Button variant="outline" size="lg" onClick={readAll}><CheckCheck className="size-4" aria-hidden />Tout marquer comme lu</Button>
        </div>
      )}
      <ul className="divide-y divide-border overflow-hidden rounded-xl border border-border bg-card">
        {items.map((notification) => (
          <li key={notification.id} className={cn('flex items-start gap-3 px-5 py-4', !notification.read && 'bg-secondary/60')}>
            <span className={cn('mt-2 size-2 shrink-0 rounded-full', notification.read ? 'bg-transparent' : 'bg-primary')} aria-hidden />
            <button type="button" onClick={() => open(notification)} className="min-w-0 flex-1 text-left">
              <p className={cn('text-sm', !notification.read && 'font-semibold')}>{notification.title}</p>
              <p className="mt-0.5 text-sm text-muted-foreground">{notification.body}</p>
              <p className="mt-1 text-xs text-muted-foreground">{formatRelative(notification.created_at)}{!notification.read && <span className="sr-only"> — non lue</span>}</p>
            </button>
            <button type="button" onClick={() => remove(notification.id)} aria-label="Supprimer la notification" className="rounded-lg p-1.5 text-muted-foreground hover:bg-muted hover:text-destructive">
              <Trash2 className="size-4" />
            </button>
          </li>
        ))}
      </ul>
    </div>
  )
}
