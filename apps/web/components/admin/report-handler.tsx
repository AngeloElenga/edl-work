'use client'

import * as React from 'react'
import { useRouter } from 'next/navigation'
import { Alert } from '@/components/ui/alert'
import { Textarea } from '@/components/ui/input'
import { Spinner } from '@/components/ui/spinner'
import { useAction } from '@/hooks/use-action'
import { api } from '@/lib/api/client'
import { toast } from '@/lib/toast'

/** Clôture d'un signalement : sanction appliquée (résolu) ou signalement non fondé (rejeté). */
export function ReportHandler({ reportId }: { reportId: number }) {
  const router = useRouter()
  const { pending, error, run } = useAction()
  const [note, setNote] = React.useState('')

  const handle = (decision: 'resolved' | 'dismissed') => run(async () => {
    await api.post(`/admin/reports/${reportId}/handle`, { decision, note })
    toast.success(decision === 'resolved' ? 'Signalement traité.' : 'Signalement classé sans suite.')
    router.refresh()
  })

  return (
    <div className="mt-4 space-y-2 border-t border-border pt-4">
      <Textarea value={note} onChange={(e) => setNote(e.target.value)} rows={2} maxLength={2000} placeholder="Note de traitement (inscrite au journal)" aria-label="Note de traitement" />
      {error && <Alert tone="error">{error.field('note') ?? error.message}</Alert>}
      <div className="flex flex-wrap gap-2">
        <button type="button" onClick={() => handle('resolved')} disabled={pending || note.trim().length < 5} className="inline-flex items-center gap-2 rounded-lg bg-primary px-4 py-2.5 text-sm font-semibold text-primary-foreground disabled:opacity-50">{pending && <Spinner />}Résolu (mesure prise)</button>
        <button type="button" onClick={() => handle('dismissed')} disabled={pending || note.trim().length < 5} className="rounded-lg border border-border px-4 py-2.5 text-sm font-semibold hover:bg-muted disabled:opacity-50">Non fondé</button>
      </div>
    </div>
  )
}
