'use client'

import * as React from 'react'
import { useRouter } from 'next/navigation'
import { Alert } from '@/components/ui/alert'
import { Field } from '@/components/ui/field'
import { Textarea } from '@/components/ui/input'
import { Spinner } from '@/components/ui/spinner'
import { useAction } from '@/hooks/use-action'
import { api } from '@/lib/api/client'
import { formatDateTime } from '@/lib/format'
import type { Interview } from '@/lib/types/profile'
import { cn } from '@/lib/utils'
import { ConfirmDialog } from './confirm-dialog'
import { primaryButton } from './ui'

const secondary = 'inline-flex items-center justify-center gap-2 rounded-lg border border-border bg-card px-4 py-3 text-sm font-semibold hover:bg-muted disabled:opacity-50'

/** Réponse du candidat : confirmer un créneau, en demander d'autres, ou annuler. */
export function InterviewActions({ interview }: { interview: Interview }) {
  const router = useRouter()
  const { pending, error, run } = useAction()
  const cancel = useAction()
  const [slotId, setSlotId] = React.useState<number | null>(interview.slots[0]?.id ?? null)
  const [mode, setMode] = React.useState<'choose' | 'other'>('choose')
  const [message, setMessage] = React.useState('')
  const [cancelling, setCancelling] = React.useState(false)
  const [reason, setReason] = React.useState('')
  const [done, setDone] = React.useState<string | null>(null)

  const canAnswer = interview.status === 'proposed'
  const canCancel = ['proposed', 'reschedule_requested', 'confirmed'].includes(interview.status)

  const confirm = () => run(async () => {
    await api.post(`/me/interviews/${interview.id}/confirm`, { slot_id: slotId })
    setDone('Entretien confirmé. Le recruteur est prévenu.')
    router.refresh()
  })

  const askOther = () => run(async () => {
    await api.post(`/me/interviews/${interview.id}/other-slots`, { message })
    setDone('Votre demande a été transmise à l’entreprise.')
    router.refresh()
  })

  const doCancel = () => cancel.run(async () => {
    await api.post(`/me/interviews/${interview.id}/cancel`, { reason })
    setCancelling(false)
    router.refresh()
  })

  if (!canAnswer && !canCancel) return null

  return (
    <section className="rounded-xl border border-border bg-card p-5 sm:p-6">
      <h2 className="text-lg font-bold">{canAnswer ? 'Répondre à l’invitation' : 'Gérer l’entretien'}</h2>
      {done && <Alert tone="success" className="mt-4">{done}</Alert>}
      {error && <Alert tone="error" className="mt-4">{error.field('message') ?? error.field('slot_id') ?? error.message}</Alert>}

      {canAnswer && mode === 'choose' && (
        <>
          <fieldset className="mt-4 space-y-2">
            <legend className="text-sm font-semibold">Choisissez un créneau</legend>
            {interview.slots.map((slot) => (
              <label key={slot.id} className={cn('flex cursor-pointer items-center gap-3 rounded-lg border p-3 text-sm', slotId === slot.id ? 'border-primary bg-secondary' : 'border-border hover:bg-muted')}>
                <input type="radio" name="slot" checked={slotId === slot.id} onChange={() => setSlotId(slot.id)} className="accent-primary" />
                <span className="font-medium">{formatDateTime(slot.starts_at)}</span>
                <span className="text-muted-foreground">· {interview.duration_minutes} min</span>
              </label>
            ))}
          </fieldset>
          <div className="mt-5 flex flex-wrap gap-2">
            <button type="button" onClick={confirm} disabled={pending || slotId === null} className={primaryButton}>{pending && <Spinner />} Confirmer ce créneau</button>
            <button type="button" onClick={() => setMode('other')} className={secondary}>Aucun ne me convient</button>
          </div>
        </>
      )}

      {canAnswer && mode === 'other' && (
        <div className="mt-4">
          <Field label="Message au recruteur" htmlFor="message" hint="Indiquez vos disponibilités (jours, heures).">
            <Textarea id="message" value={message} onChange={(e) => setMessage(e.target.value)} rows={4} maxLength={1000} />
          </Field>
          <div className="mt-4 flex flex-wrap gap-2">
            <button type="button" onClick={askOther} disabled={pending || message.trim().length < 5} className={primaryButton}>{pending && <Spinner />} Demander d’autres créneaux</button>
            <button type="button" onClick={() => setMode('choose')} className={secondary}>Retour aux créneaux</button>
          </div>
        </div>
      )}

      {canCancel && (
        <button type="button" onClick={() => { cancel.setError(null); setCancelling(true) }} className="mt-5 text-sm font-semibold text-destructive hover:underline">Annuler l’entretien</button>
      )}

      <ConfirmDialog open={cancelling} title="Annuler l’entretien ?" confirmLabel="Annuler l’entretien" pending={cancel.pending} error={cancel.error} onConfirm={doCancel} onClose={() => setCancelling(false)}>
        <p>Le recruteur sera prévenu. Indiquez brièvement la raison.</p>
        <Textarea value={reason} onChange={(e) => setReason(e.target.value)} rows={3} maxLength={1000} className="mt-3" aria-label="Motif" />
      </ConfirmDialog>
    </section>
  )
}
