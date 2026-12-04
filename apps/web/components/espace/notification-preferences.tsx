'use client'

import * as React from 'react'
import { Alert } from '@/components/ui/alert'
import { Spinner } from '@/components/ui/spinner'
import { useAction } from '@/hooks/use-action'
import { api } from '@/lib/api/client'
import type { NotificationPreferenceRow } from '@/lib/types/profile'
import { primaryButton } from './ui'

/** Par catégorie : l'application est toujours prévenue ; e-mail et SMS au choix (sécurité verrouillée). */
export function NotificationPreferences({ rows: initial }: { rows: NotificationPreferenceRow[] }) {
  const { pending, error, run } = useAction()
  const [rows, setRows] = React.useState(initial)
  const [saved, setSaved] = React.useState(false)

  const toggle = (category: string, channel: 'mail' | 'sms') => {
    setSaved(false)
    setRows(rows.map((row) => (row.category === category ? { ...row, [channel]: !row[channel] } : row)))
  }

  const save = () => run(async () => {
    await api.put('/me/notification-preferences', {
      preferences: rows.filter((row) => !row.locked).flatMap((row) => [
        { category: row.category, channel: 'mail', enabled: row.mail },
        { category: row.category, channel: 'sms', enabled: row.sms },
      ]),
    })
    setSaved(true)
  })

  return (
    <div className="mt-4">
      <div className="overflow-x-auto">
        <table className="w-full text-sm">
          <thead>
            <tr className="text-left text-xs text-muted-foreground">
              <th className="pb-2 font-semibold">Sujet</th>
              <th className="pb-2 text-center font-semibold">E-mail</th>
              <th className="pb-2 text-center font-semibold">SMS</th>
            </tr>
          </thead>
          <tbody className="divide-y divide-border">
            {rows.map((row) => (
              <tr key={row.category}>
                <td className="py-3 pr-3">{row.label}{row.locked && <span className="block text-xs text-muted-foreground">Toujours envoyé, pour votre sécurité</span>}</td>
                {(['mail', 'sms'] as const).map((channel) => (
                  <td key={channel} className="py-3 text-center">
                    <input type="checkbox" checked={row[channel]} disabled={row.locked} onChange={() => toggle(row.category, channel)} className="size-4 accent-primary" aria-label={`${row.label} par ${channel === 'mail' ? 'e-mail' : 'SMS'}`} />
                  </td>
                ))}
              </tr>
            ))}
          </tbody>
        </table>
      </div>
      <p className="mt-3 text-xs text-muted-foreground">Toutes les notifications restent visibles dans la cloche de l’application.</p>
      {error && <Alert tone="error" className="mt-3">{error.message}</Alert>}
      {saved && <Alert tone="success" className="mt-3">Préférences enregistrées.</Alert>}
      <button type="button" onClick={save} disabled={pending} className={`${primaryButton} mt-4`}>{pending && <Spinner />} Enregistrer les préférences</button>
    </div>
  )
}
