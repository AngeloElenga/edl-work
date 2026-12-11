'use client'

import * as React from 'react'
import { useRouter } from 'next/navigation'
import { Paperclip, ShieldCheck, X } from 'lucide-react'
import { Alert } from '@/components/ui/alert'
import { Badge } from '@/components/ui/badge'
import { Button } from '@/components/ui/button'
import { Field } from '@/components/ui/field'
import { Select, Textarea } from '@/components/ui/input'
import { Spinner } from '@/components/ui/spinner'
import { ConfirmDialog } from '@/components/espace/confirm-dialog'
import { useAction } from '@/hooks/use-action'
import { api } from '@/lib/api/client'
import { formatDateTime } from '@/lib/format'
import { DISPUTE_REASONS } from '@/lib/services'
import { toast } from '@/lib/toast'
import type { Contract, Dispute } from '@/lib/types/services'
import { MessageThread } from './message-thread'

/** Ouverture d'un litige : motif, faits, solution souhaitée, preuve. */
export function OpenDisputeForm({ contract }: { contract: Contract }) {
  const router = useRouter()
  const { pending, error, run } = useAction()
  const [form, setForm] = React.useState({ reason: '', milestone_id: '', description: '', desired_outcome: '' })
  const [file, setFile] = React.useState<File | null>(null)
  const input = React.useRef<HTMLInputElement>(null)
  const err = (name: string) => error?.field(name)

  const submit = (event: React.FormEvent) => {
    event.preventDefault()
    const data = new FormData()
    Object.entries(form).forEach(([key, value]) => { if (value) data.append(key, value) })
    if (file) data.append('evidence', file)
    run(async () => {
      await api.post(`/contracts/${contract.id}/disputes`, data)
      toast.success('Litige ouvert. L’autre partie et l’équipe sont prévenues.')
      router.refresh()
    })
  }

  return (
    <form onSubmit={submit} className="space-y-4" noValidate>
      <Alert tone="warning">Pendant le litige, livraisons et validations sont suspendues. L’équipe accompagne les échanges et rend une décision écrite ; elle ne déplace pas d’argent et n’empêche pas un recours devant les juridictions.</Alert>
      <div className="grid grid-cols-1 gap-4 sm:grid-cols-2">
        <Field label="Motif" htmlFor="reason" error={err('reason')}>
          <Select id="reason" value={form.reason} onChange={(e) => setForm({ ...form, reason: e.target.value })}>
            <option value="">Choisir…</option>
            {DISPUTE_REASONS.map((reason) => <option key={reason.value} value={reason.value}>{reason.label}</option>)}
          </Select>
        </Field>
        <Field label="Jalon concerné (facultatif)" htmlFor="milestone_id" error={err('milestone_id')}>
          <Select id="milestone_id" value={form.milestone_id} onChange={(e) => setForm({ ...form, milestone_id: e.target.value })}>
            <option value="">Tout le contrat</option>
            {contract.milestones.map((m) => <option key={m.id} value={m.id}>{m.position}. {m.title}</option>)}
          </Select>
        </Field>
      </div>
      <Field label="Ce qui s’est passé" htmlFor="description" error={err('description')} hint="Les faits, avec les dates. 30 caractères au moins.">
        <Textarea id="description" value={form.description} onChange={(e) => setForm({ ...form, description: e.target.value })} rows={5} maxLength={5000} />
      </Field>
      <Field label="Solution souhaitée" htmlFor="desired_outcome" error={err('desired_outcome')} hint="Ex. reprise des travaux sous une semaine, corrections, règlement du jalon validé, annulation…">
        <Textarea id="desired_outcome" value={form.desired_outcome} onChange={(e) => setForm({ ...form, desired_outcome: e.target.value })} rows={3} maxLength={2000} />
      </Field>
      <div>
        <input ref={input} type="file" className="hidden" onChange={(e) => { setFile(e.target.files?.[0] ?? null); e.target.value = '' }} />
        <button type="button" onClick={() => input.current?.click()} className="inline-flex items-center gap-1.5 text-sm font-semibold text-primary"><Paperclip size={15} />Joindre une preuve (photo, document, audio)</button>
        {file && <span className="ml-3 inline-flex items-center gap-1 text-sm">{file.name}<button type="button" onClick={() => setFile(null)} aria-label="Retirer"><X size={13} /></button></span>}
        {err('evidence') && <p role="alert" className="mt-1 text-sm text-destructive">{err('evidence')}</p>}
      </div>
      {error && Object.keys(error.errors).length === 0 && <Alert tone="error">{error.message}</Alert>}
      <Button type="submit" size="xl" variant="destructive" disabled={pending}>{pending && <Spinner />}Ouvrir le litige</Button>
    </form>
  )
}

/** Suivi d'un litige par une partie : exposé, messages et preuves, décision. */
export function DisputeView({ dispute, canWithdraw }: { dispute: Dispute; canWithdraw: boolean }) {
  const router = useRouter()
  const { pending, error, run } = useAction()
  const [confirm, setConfirm] = React.useState(false)
  const open = dispute.status === 'open' || dispute.status === 'mediation'

  const withdraw = () => run(async () => {
    await api.post(`/disputes/${dispute.id}/withdraw`)
    setConfirm(false)
    toast.success('Litige retiré : le contrat reprend.')
    router.refresh()
  })

  return (
    <div className="space-y-5">
      <section className="rounded-xl border border-border bg-card p-5 sm:p-6">
        <div className="flex flex-wrap items-center gap-2">
          <Badge tone={open ? 'danger' : 'neutral'}>{dispute.status_label}</Badge>
          <span className="text-sm font-semibold">{dispute.reason_label}</span>
          {dispute.milestone && <span className="text-sm text-muted-foreground">· jalon « {dispute.milestone.title} »</span>}
        </div>
        <p className="mt-3 text-sm text-muted-foreground">Ouvert par {dispute.opened_by.full_name} ({dispute.opened_by.side === 'client' ? 'client' : 'prestataire'}) le {formatDateTime(dispute.created_at)}{dispute.mediator ? ` · médiation : ${dispute.mediator}` : ' · en attente d’un médiateur'}</p>
        <dl className="mt-4 space-y-3 text-sm">
          <div><dt className="font-bold">Faits</dt><dd className="mt-1 whitespace-pre-line text-muted-foreground">{dispute.description}</dd></div>
          <div><dt className="font-bold">Solution souhaitée</dt><dd className="mt-1 whitespace-pre-line text-muted-foreground">{dispute.desired_outcome}</dd></div>
        </dl>
        {dispute.status === 'resolved' && (
          <div className="mt-5 rounded-lg border border-primary/30 bg-secondary p-4 text-sm">
            <p className="flex items-center gap-2 font-bold"><ShieldCheck size={16} className="text-primary" />Décision de la médiation : {dispute.outcome_label}</p>
            <p className="mt-2 whitespace-pre-line">{dispute.resolution}</p>
            <p className="mt-2 text-xs text-muted-foreground">Rendue le {formatDateTime(dispute.resolved_at)}. Cette décision est une recommandation : elle n’empêche pas un recours devant les juridictions compétentes.</p>
          </div>
        )}
        {canWithdraw && open && <Button variant="outline" size="lg" className="mt-4" onClick={() => setConfirm(true)}>Retirer le litige</Button>}
      </section>
      <section className="rounded-xl border border-border bg-card p-5 sm:p-6">
        <h2 className="text-lg font-bold">Échanges et preuves</h2>
        <p className="mt-1 text-sm text-muted-foreground">Visibles des deux parties et de l’équipe de médiation.</p>
        <div className="mt-4">
          <MessageThread messages={dispute.messages} postUrl={`/disputes/${dispute.id}/messages`} fileUrl={(message) => `/bff/disputes/${dispute.id}/messages/${message.id}/file`}
            disabled={open ? null : 'Ce litige est clos.'} placeholder="Votre message ou votre réponse…" onSent={() => router.refresh()} />
        </div>
      </section>
      <ConfirmDialog open={confirm} title="Retirer le litige ?" confirmLabel="Retirer" pending={pending} error={error} onConfirm={withdraw} onClose={() => setConfirm(false)}>
        Le contrat reprend là où il en était. Vous pourrez rouvrir un litige plus tard si nécessaire.
      </ConfirmDialog>
    </div>
  )
}
