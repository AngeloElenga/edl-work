'use client'

import * as React from 'react'
import { useRouter } from 'next/navigation'
import { Avatar } from '@/components/espace/avatar'
import { Alert } from '@/components/ui/alert'
import { useAction } from '@/hooks/use-action'
import { api } from '@/lib/api/client'
import type { RosterEntry } from '@/lib/types/trainings'

const time = (value: string) => new Date(value).toLocaleTimeString('fr-FR', { hour: '2-digit', minute: '2-digit', timeZone: 'Africa/Kinshasa' })

/** Liste d'appel : la présence se coche à la main quand le QR n'est pas possible. */
export function Roster({ sessionId, learners }: { sessionId: string; learners: RosterEntry[] }) {
  const router = useRouter()
  const [entries, setEntries] = React.useState(learners)
  const [busy, setBusy] = React.useState<string | null>(null)
  const { error, run } = useAction()

  React.useEffect(() => setEntries(learners), [learners])

  const toggle = (entry: RosterEntry) => {
    setBusy(entry.enrollment_id)
    run(async () => {
      await api.post(`/manage/sessions/${sessionId}/attendance`, { enrollment_id: entry.enrollment_id, present: !entry.present })
      setEntries((list) => list.map((item) => (item.enrollment_id === entry.enrollment_id ? { ...item, present: !entry.present, method: 'manual', checked_in_at: entry.present ? null : new Date().toISOString() } : item)))
      router.refresh()
    }).finally(() => setBusy(null))
  }

  if (entries.length === 0) return <p className="rounded-xl border border-dashed border-border p-6 text-center text-sm text-muted-foreground">Aucun apprenant inscrit (inscription active) pour le moment.</p>

  return (
    <div className="space-y-3">
      {error && <Alert tone="error">{error.message}</Alert>}
      <ul className="divide-y divide-border rounded-xl border border-border bg-card">
        {entries.map((entry) => (
          <li key={entry.enrollment_id} className="flex items-center gap-3 px-4 py-3">
            <Avatar name={entry.full_name} url={entry.avatar_url} className="size-10 rounded-full text-sm" />
            <div className="min-w-0 flex-1">
              <p className="truncate font-semibold">{entry.full_name}</p>
              <p className="text-xs text-muted-foreground">{entry.edl_id}{entry.present && entry.checked_in_at ? ` · ${entry.method === 'qr' ? 'QR' : 'saisie'} à ${time(entry.checked_in_at)}` : ''}</p>
            </div>
            <label className="flex items-center gap-2 text-sm font-medium">
              <input type="checkbox" checked={entry.present} disabled={busy === entry.enrollment_id} onChange={() => toggle(entry)} className="size-5 accent-primary" />
              Présent
            </label>
          </li>
        ))}
      </ul>
    </div>
  )
}
