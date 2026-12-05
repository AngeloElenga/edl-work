'use client'

import * as React from 'react'
import { useRouter } from 'next/navigation'
import { Monitor, Smartphone } from 'lucide-react'
import { Alert } from '@/components/ui/alert'
import { Spinner } from '@/components/ui/spinner'
import { useAction } from '@/hooks/use-action'
import { api } from '@/lib/api/client'
import { formatRelative } from '@/lib/format'
import type { DeviceSession } from '@/lib/types/profile'
import { toast } from '@/lib/toast'

/** Appareils connectés et déconnexion à distance. */
export function SessionList({ sessions }: { sessions: DeviceSession[] }) {
  const router = useRouter()
  const { pending, error, run } = useAction()
  const others = sessions.filter((session) => !session.current)

  const revoke = (id: number) => run(async () => { await api.delete(`/auth/sessions/${id}`); toast.success('Appareil déconnecté.'); router.refresh() })
  const revokeOthers = () => run(async () => { await api.delete('/auth/sessions'); toast.success('Les autres appareils sont déconnectés.'); router.refresh() })

  return (
    <div className="mt-4 space-y-3">
      {error && <Alert tone="error">{error.message}</Alert>}
      <ul className="divide-y divide-border rounded-lg border border-border">
        {sessions.map((session) => {
          const Icon = /Android|iOS/.test(session.device_name) ? Smartphone : Monitor
          return (
            <li key={session.id} className="flex items-center gap-3 p-4">
              <Icon size={20} className="shrink-0 text-primary" />
              <div className="min-w-0 flex-1 text-sm">
                <p className="font-semibold">{session.device_name}{session.current && <span className="ml-2 rounded-md bg-secondary px-2 py-0.5 text-xs text-primary">Cet appareil</span>}</p>
                <p className="mt-0.5 text-xs text-muted-foreground">{session.ip_address ?? 'Adresse inconnue'} · actif {formatRelative(session.last_used_at ?? session.created_at)}</p>
              </div>
              {!session.current && <button type="button" onClick={() => revoke(session.id)} disabled={pending} className="text-sm font-semibold text-destructive hover:underline disabled:opacity-50">Déconnecter</button>}
            </li>
          )
        })}
      </ul>
      {others.length > 0 && (
        <button type="button" onClick={revokeOthers} disabled={pending} className="inline-flex items-center gap-2 rounded-lg border border-border px-4 py-3 text-sm font-semibold text-destructive hover:bg-destructive/5 disabled:opacity-50">
          {pending && <Spinner />} Déconnecter les autres appareils ({others.length})
        </button>
      )}
    </div>
  )
}
