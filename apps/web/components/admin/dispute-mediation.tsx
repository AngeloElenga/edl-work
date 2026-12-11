'use client'

import * as React from 'react'
import { useRouter } from 'next/navigation'
import { Gavel, Hand } from 'lucide-react'
import { MessageThread } from '@/components/services/espace/message-thread'
import { Alert } from '@/components/ui/alert'
import { Button } from '@/components/ui/button'
import { Dialog } from '@/components/ui/dialog'
import { Field } from '@/components/ui/field'
import { Select, Textarea } from '@/components/ui/input'
import { Spinner } from '@/components/ui/spinner'
import { useAction } from '@/hooks/use-action'
import { api } from '@/lib/api/client'
import { toast } from '@/lib/toast'
import type { Dispute } from '@/lib/types/services'

const OUTCOMES = [
  { value: 'agreement', label: 'Accord trouvé entre les parties' },
  { value: 'client', label: 'En faveur du client' },
  { value: 'provider', label: 'En faveur du prestataire' },
  { value: 'shared', label: 'Responsabilité partagée' },
]

const ACTIONS = [
  { value: 'resume', label: 'Le contrat reprend (ou revient à son état d’avant le litige)' },
  { value: 'complete', label: 'Le contrat est considéré comme terminé' },
  { value: 'cancel', label: 'Le contrat est annulé' },
]

/** Médiation : prendre le litige, échanger avec les deux parties, rendre une décision motivée. */
export function DisputeMediation({ dispute }: { dispute: Dispute }) {
  const router = useRouter()
  const { pending, error, run } = useAction()
  const [open, setOpen] = React.useState(false)
  const [form, setForm] = React.useState({ outcome: 'agreement', contract_action: 'resume', resolution: '' })
  const active = dispute.status === 'open' || dispute.status === 'mediation'

  const take = () => run(async () => {
    await api.post(`/admin/disputes/${dispute.id}/take`)
    toast.success('Litige pris en médiation.')
    router.refresh()
  })

  const resolve = () => run(async () => {
    await api.post(`/admin/disputes/${dispute.id}/resolve`, form)
    setOpen(false)
    toast.success('Décision enregistrée et envoyée aux deux parties.')
    router.refresh()
  })

  return (
    <div className="space-y-5">
      {active && (
        <div className="flex flex-wrap gap-2">
          {dispute.status === 'open' && <Button size="xl" variant="outline" onClick={take} disabled={pending}><Hand size={16} />Prendre en médiation</Button>}
          <Button size="xl" onClick={() => setOpen(true)}><Gavel size={16} />Rendre la décision</Button>
        </div>
      )}
      <section className="rounded-xl border border-border bg-card p-5 sm:p-6">
        <h2 className="text-lg font-bold">Échanges du litige</h2>
        <p className="mt-1 text-sm text-muted-foreground">Vos messages sont vus des deux parties, signés « Médiation EDL ».</p>
        <div className="mt-4">
          <MessageThread messages={dispute.messages} postUrl={`/admin/disputes/${dispute.id}/messages`} fileUrl={(message) => `/bff/disputes/${dispute.id}/messages/${message.id}/file`}
            disabled={active ? null : 'Litige clos.'} placeholder="Message aux deux parties…" onSent={() => router.refresh()} />
        </div>
      </section>
      <Dialog open={open} onClose={() => setOpen(false)} title="Décision de la médiation">
        <div className="space-y-4">
          <Field label="Décision" htmlFor="outcome"><Select id="outcome" value={form.outcome} onChange={(e) => setForm({ ...form, outcome: e.target.value })}>{OUTCOMES.map((o) => <option key={o.value} value={o.value}>{o.label}</option>)}</Select></Field>
          <Field label="Suite du contrat" htmlFor="contract_action"><Select id="contract_action" value={form.contract_action} onChange={(e) => setForm({ ...form, contract_action: e.target.value })}>{ACTIONS.map((o) => <option key={o.value} value={o.value}>{o.label}</option>)}</Select></Field>
          <Field label="Motivation (envoyée aux deux parties, inscrite au journal)" htmlFor="resolution" error={error?.field('resolution')} hint="Faits retenus, preuves examinées, ce que chaque partie doit faire (ex. régler le jalon 1, reprendre les travaux).">
            <Textarea id="resolution" value={form.resolution} onChange={(e) => setForm({ ...form, resolution: e.target.value })} rows={6} maxLength={5000} />
          </Field>
          <p className="text-xs text-muted-foreground">La plateforme ne déplace aucune somme : la décision est une recommandation écrite, qui n’empêche pas un recours devant les juridictions.</p>
          {error && !error.field('resolution') && <Alert tone="error">{error.message}</Alert>}
          <div className="flex justify-end gap-2">
            <Button variant="outline" size="xl" onClick={() => setOpen(false)}>Retour</Button>
            <Button size="xl" onClick={resolve} disabled={pending || form.resolution.trim().length < 30}>{pending && <Spinner />}Enregistrer la décision</Button>
          </div>
        </div>
      </Dialog>
    </div>
  )
}
