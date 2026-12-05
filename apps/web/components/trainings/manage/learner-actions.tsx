'use client'

import * as React from 'react'
import { useRouter } from 'next/navigation'
import { MoreHorizontal, UserPlus } from 'lucide-react'
import { Alert } from '@/components/ui/alert'
import { Button } from '@/components/ui/button'
import { Dialog } from '@/components/ui/dialog'
import { Field } from '@/components/ui/field'
import { Input, Textarea } from '@/components/ui/input'
import { Spinner } from '@/components/ui/spinner'
import { useAction } from '@/hooks/use-action'
import { api } from '@/lib/api/client'
import { formatMoney } from '@/lib/format'
import type { Learner } from '@/lib/types/trainings'
import { toast } from '@/lib/toast'

type Action = 'confirm-payment' | 'waive' | 'refunded' | 'cancel' | 'certificate'

const ACTIONS: Record<Action, { label: string; title: string; field: 'reference' | 'reason' | null; required?: boolean; danger?: boolean; text: string }> = {
  'confirm-payment': { label: 'Confirmer le règlement', title: 'Confirmer le règlement reçu', field: 'reference', text: 'L’apprenant accède aussitôt au contenu et aux séances. Indiquez la référence du paiement (Mobile Money, reçu…) pour vos comptes.' },
  waive: { label: 'Offrir l’inscription', title: 'Offrir l’inscription', field: 'reason', required: true, text: 'L’apprenant accède à la formation sans payer. Le motif est journalisé.' },
  refunded: { label: 'Marquer comme remboursé', title: 'Remboursement effectué', field: 'reference', text: 'À n’utiliser qu’une fois l’argent rendu à l’apprenant. Il en est informé.' },
  cancel: { label: 'Annuler l’inscription', title: 'Annuler l’inscription', field: 'reason', required: true, danger: true, text: 'L’apprenant perd l’accès et reçoit le motif. Un règlement reçu passe en « remboursement à effectuer ».' },
  certificate: { label: 'Délivrer l’attestation', title: 'Délivrer l’attestation', field: null, text: 'Possible seulement si les conditions de la formation sont remplies (présence, leçons, examen).' },
}

/** Actions sur une inscription, selon son état et le rôle (gestionnaire). */
export function LearnerActions({ learner, manager, certificateType }: { learner: Learner; manager: boolean; certificateType: string }) {
  const router = useRouter()
  const [open, setOpen] = React.useState<Action | null>(null)
  const [text, setText] = React.useState('')
  const { pending, error, setError, run } = useAction()

  if (!manager) return null

  const available: Action[] = []
  if (learner.payment_status === 'pending') available.push('confirm-payment', 'waive')
  if (learner.payment_status === 'refund_due') available.push('refunded')
  if (learner.status === 'active' && !learner.certificate && certificateType !== 'none') available.push('certificate')
  if ((learner.status === 'active' || learner.status === 'pending_payment') && !learner.certificate) available.push('cancel')
  if (available.length === 0) return null

  const config = open ? ACTIONS[open] : null
  const close = () => { setOpen(null); setText(''); setError(null) }

  const submit = (event: React.FormEvent) => {
    event.preventDefault()
    if (!open || !config) return
    run(async () => {
      await api.post(`/manage/enrollments/${learner.id}/${open}`, config.field ? { [config.field]: text.trim() || null } : {})
      close()
      toast.success('Inscription mise à jour.')
      router.refresh()
    })
  }

  return (
    <>
      <div className="flex flex-wrap gap-2">
        {available.slice(0, 1).map((action) => <Button key={action} size="sm" onClick={() => setOpen(action)}>{ACTIONS[action].label}</Button>)}
        {available.length > 1 && (
          <details className="relative">
            <summary className="flex h-7 cursor-pointer list-none items-center rounded-md border border-border px-2 text-xs hover:bg-muted" aria-label="Autres actions"><MoreHorizontal size={15} /></summary>
            <div className="absolute right-0 z-10 mt-1 w-56 rounded-lg border border-border bg-card p-1 shadow-lg">
              {available.slice(1).map((action) => (
                <button key={action} type="button" onClick={() => setOpen(action)} className={`block w-full rounded-md px-3 py-2 text-left text-sm hover:bg-muted ${ACTIONS[action].danger ? 'text-destructive' : ''}`}>{ACTIONS[action].label}</button>
              ))}
            </div>
          </details>
        )}
      </div>
      {config && (
        <Dialog open onClose={close} title={config.title}>
          <form onSubmit={submit} className="space-y-4">
            <p className="text-sm leading-6">
              <span className="font-semibold">{learner.learner.full_name}</span>
              {learner.amount !== null && learner.currency && <> · {formatMoney(learner.amount, learner.currency)}</>}
            </p>
            <p className="text-sm text-muted-foreground">{config.text}</p>
            {config.field === 'reference' && <Field label="Référence (facultatif)" htmlFor="learner-reference"><Input id="learner-reference" value={text} onChange={(e) => setText(e.target.value)} maxLength={100} placeholder="Ex. M-Pesa 8KJ2… ou reçu n° 42" /></Field>}
            {config.field === 'reason' && <Field label="Motif" htmlFor="learner-reason"><Textarea id="learner-reason" value={text} onChange={(e) => setText(e.target.value)} maxLength={500} required /></Field>}
            {error && <Alert tone="error">{error.message}</Alert>}
            <div className="flex justify-end gap-2">
              <Button type="button" variant="outline" size="xl" onClick={close}>Retour</Button>
              <Button type="submit" variant={config.danger ? 'destructive' : 'default'} size="xl" disabled={pending || (config.required === true && text.trim().length < 3)}>{pending && <Spinner />} {config.label}</Button>
            </div>
          </form>
        </Dialog>
      )}
    </>
  )
}

/** Formation interne : inscrire des membres de l'organisation, avec une échéance. */
export function AssignMembers({ courseId, members }: { courseId: string; members: { user_id: string; full_name: string }[] }) {
  const router = useRouter()
  const [open, setOpen] = React.useState(false)
  const [selected, setSelected] = React.useState<string[]>([])
  const [due, setDue] = React.useState('')
  const [message, setMessage] = React.useState<string | null>(null)
  const { pending, error, run } = useAction()

  const submit = (event: React.FormEvent) => {
    event.preventDefault()
    run(async () => {
      const body = await api.post<{ message?: string }>(`/manage/courses/${courseId}/assignments`, { user_ids: selected, due_at: due || null })
      setMessage(body.message ?? null)
      if (body.message) toast.success(body.message)
      setSelected([])
      setOpen(false)
      router.refresh()
    })
  }

  return (
    <>
      <Button variant="outline" size="xl" onClick={() => setOpen(true)}><UserPlus className="size-4" aria-hidden />Inscrire des membres</Button>
      {message && <p className="text-sm text-emerald-700 dark:text-emerald-300">{message}</p>}
      <Dialog open={open} onClose={() => setOpen(false)} title="Inscrire des membres de l’organisation">
        <form onSubmit={submit} className="space-y-4">
          <div className="max-h-64 space-y-1 overflow-y-auto rounded-lg border border-border p-2">
            {members.map((member) => (
              <label key={member.user_id} className="flex items-center gap-2 rounded-md px-2 py-1.5 text-sm hover:bg-muted">
                <input type="checkbox" checked={selected.includes(member.user_id)} onChange={(e) => setSelected(e.target.checked ? [...selected, member.user_id] : selected.filter((id) => id !== member.user_id))} className="size-4 accent-primary" />
                {member.full_name}
              </label>
            ))}
          </div>
          <Field label="À terminer avant le (facultatif)" htmlFor="assign-due"><Input id="assign-due" type="date" value={due} onChange={(e) => setDue(e.target.value)} /></Field>
          {error && <Alert tone="error">{error.message}</Alert>}
          <div className="flex justify-end gap-2">
            <Button type="button" variant="outline" size="xl" onClick={() => setOpen(false)}>Annuler</Button>
            <Button type="submit" size="xl" disabled={pending || selected.length === 0}>{pending && <Spinner />} Inscrire ({selected.length})</Button>
          </div>
        </form>
      </Dialog>
    </>
  )
}
