'use client'

import * as React from 'react'
import { useRouter } from 'next/navigation'
import { AlertTriangle, CheckCircle2, ExternalLink, FileText, Link2, Paperclip, Plus, Wallet, X } from 'lucide-react'
import { Alert } from '@/components/ui/alert'
import { Badge } from '@/components/ui/badge'
import { Button } from '@/components/ui/button'
import { Dialog } from '@/components/ui/dialog'
import { Field } from '@/components/ui/field'
import { Input, Select, Textarea } from '@/components/ui/input'
import { Spinner } from '@/components/ui/spinner'
import { useAction } from '@/hooks/use-action'
import { api } from '@/lib/api/client'
import { formatDate, formatDateTime, formatMoney } from '@/lib/format'
import { MILESTONE_TONES, PAYMENT_METHODS } from '@/lib/services'
import { toast } from '@/lib/toast'
import type { Contract, Milestone } from '@/lib/types/services'

type Role = 'client' | 'provider'

/** Jalons du contrat : livraisons, validations motivées, règlements déclarés puis confirmés. */
export function Milestones({ contract }: { contract: Contract }) {
  return (
    <ol className="space-y-4">
      {contract.milestones.map((milestone) => <MilestoneItem key={milestone.id} milestone={milestone} contract={contract} role={contract.role} />)}
    </ol>
  )
}

function MilestoneItem({ milestone, contract, role }: { milestone: Milestone; contract: Contract; role: Role }) {
  const router = useRouter()
  const { pending, error, run } = useAction()
  const [dialog, setDialog] = React.useState<'deliver' | 'revision' | 'approve' | 'pay' | null>(null)
  const working = contract.status === 'active'
  const provider = role === 'provider'
  const latest = milestone.deliverables[0]

  const post = (path: string, body: Record<string, unknown> | FormData | undefined, message: string) => run(async () => {
    await api.post(`/milestones/${milestone.id}/${path}`, body)
    setDialog(null)
    toast.success(message)
    router.refresh()
  })

  return (
    <li className="rounded-xl border border-border bg-card p-5">
      <div className="flex flex-wrap items-start justify-between gap-3">
        <div className="min-w-0">
          <p className="text-xs font-bold text-muted-foreground">JALON {milestone.position}</p>
          <h3 className="mt-0.5 font-bold">{milestone.title}</h3>
          {milestone.description && <p className="mt-1 text-sm text-muted-foreground">{milestone.description}</p>}
          <p className="mt-1.5 text-sm text-muted-foreground">
            {milestone.due_on ? `Échéance : ${formatDate(milestone.due_on)}` : 'Sans échéance'}
            {milestone.overdue && <span className="ml-2 inline-flex items-center gap-1 font-semibold text-destructive"><AlertTriangle size={13} />En retard</span>}
            {milestone.revision_count > 0 && ` · ${milestone.revision_count} correction(s) demandée(s)`}
          </p>
        </div>
        <div className="text-right">
          <p className="text-lg font-bold">{formatMoney(milestone.amount, contract.currency)}</p>
          <div className="mt-1 flex flex-wrap justify-end gap-1.5">
            <Badge tone={MILESTONE_TONES[milestone.status]}>{milestone.status_label}</Badge>
            <Badge tone={milestone.payment.status === 'confirmed' ? 'success' : milestone.payment.status === 'declared' ? 'warning' : 'neutral'}>{milestone.payment.status_label}</Badge>
          </div>
        </div>
      </div>

      {milestone.deliverables.length > 0 && (
        <div className="mt-4 space-y-3">
          {milestone.deliverables.map((deliverable, index) => (
            <div key={deliverable.id} className={`rounded-lg border p-4 text-sm ${index === 0 ? 'border-border' : 'border-dashed border-border opacity-80'}`}>
              <div className="flex flex-wrap items-center justify-between gap-2">
                <p className="font-semibold">Livraison du {formatDateTime(deliverable.submitted_at)}</p>
                <Badge tone={deliverable.status === 'approved' ? 'success' : deliverable.status === 'revision_requested' ? 'danger' : 'warning'}>
                  {deliverable.status === 'approved' ? 'Validée' : deliverable.status === 'revision_requested' ? 'Corrections demandées' : 'À vérifier'}
                </Badge>
              </div>
              <p className="mt-2 whitespace-pre-line text-muted-foreground">{deliverable.message}</p>
              {(deliverable.files.length > 0 || deliverable.links.length > 0) && (
                <ul className="mt-3 space-y-1.5">
                  {deliverable.files.map((file) => <li key={file.id}><a href={`/bff/deliverable-files/${file.id}`} className="inline-flex items-center gap-1.5 font-semibold text-primary"><FileText size={14} />{file.name}</a></li>)}
                  {deliverable.links.map((link) => <li key={link}><a href={link} target="_blank" rel="noopener noreferrer nofollow" className="inline-flex items-center gap-1.5 break-all font-semibold text-primary"><Link2 size={14} />{link}<ExternalLink size={12} /></a></li>)}
                </ul>
              )}
              {deliverable.review_note && <p className="mt-3 rounded-md bg-muted p-2.5"><span className="font-semibold">{deliverable.status === 'revision_requested' ? 'Corrections demandées : ' : 'Note du client : '}</span>{deliverable.review_note}</p>}
            </div>
          ))}
        </div>
      )}

      {milestone.payment.declared_at && (
        <p className="mt-3 flex items-center gap-2 text-sm text-muted-foreground"><Wallet size={15} />
          Règlement déclaré le {formatDateTime(milestone.payment.declared_at)} ({PAYMENT_METHODS.find((m) => m.value === milestone.payment.method)?.label ?? milestone.payment.method}{milestone.payment.reference ? `, réf. ${milestone.payment.reference}` : ''})
          {milestone.payment.confirmed_at && ` · reçu, confirmé le ${formatDateTime(milestone.payment.confirmed_at)}`}
        </p>
      )}

      {error && !dialog && <Alert tone="error" className="mt-3">{error.message}</Alert>}
      <div className="mt-4 flex flex-wrap gap-2">
        {working && provider && milestone.status === 'pending' && <Button variant="outline" size="lg" disabled={pending} onClick={() => post('start', undefined, 'Jalon commencé.')}>Commencer</Button>}
        {working && provider && ['pending', 'in_progress', 'revision_requested'].includes(milestone.status) && <Button size="lg" onClick={() => setDialog('deliver')}>{milestone.status === 'revision_requested' ? 'Livrer les corrections' : 'Livrer ce jalon'}</Button>}
        {working && !provider && milestone.status === 'submitted' && (
          <>
            <Button size="lg" onClick={() => setDialog('approve')}><CheckCircle2 size={15} />Valider</Button>
            <Button variant="outline" size="lg" onClick={() => setDialog('revision')}>Demander des corrections</Button>
          </>
        )}
        {!provider && contract.status !== 'pending_signature' && milestone.payment.status === 'unpaid' && milestone.status === 'approved' && <Button variant="outline" size="lg" onClick={() => setDialog('pay')}><Wallet size={15} />Déclarer le règlement</Button>}
        {!provider && contract.status !== 'pending_signature' && milestone.payment.status === 'unpaid' && milestone.status !== 'approved' && contract.status === 'active' && <button type="button" onClick={() => setDialog('pay')} className="text-sm font-semibold text-muted-foreground hover:text-primary">Déclarer une avance</button>}
        {provider && milestone.payment.status === 'declared' && <Button size="lg" disabled={pending} onClick={() => post('payment-confirmed', undefined, 'Réception du règlement confirmée.')}>{pending && <Spinner />}Confirmer la réception du règlement</Button>}
      </div>

      <Dialog open={dialog === 'deliver'} onClose={() => setDialog(null)} title={`Livrer : ${milestone.title}`}>
        <DeliverForm onSubmit={(data) => post('deliver', data, 'Livraison envoyée au client.')} pending={pending} error={error} latestNote={latest?.status === 'revision_requested' ? latest.review_note : null} />
      </Dialog>
      <Dialog open={dialog === 'approve'} onClose={() => setDialog(null)} title="Valider ce jalon">
        <ReasonForm label="Message au prestataire (facultatif)" name="note" min={0} submitLabel="Valider le jalon" pending={pending} error={error} onCancel={() => setDialog(null)}
          help="Valider vaut réception de ce jalon. Le montant prévu est alors dû." onSubmit={(note) => post('approve', { note: note || null }, 'Jalon validé.')} />
      </Dialog>
      <Dialog open={dialog === 'revision'} onClose={() => setDialog(null)} title="Demander des corrections">
        <ReasonForm label="Ce qui doit être corrigé (motif obligatoire, visible du prestataire)" name="reason" min={15} submitLabel="Envoyer la demande" pending={pending} error={error} onCancel={() => setDialog(null)}
          help="Soyez précis : ce qui manque, ce qui n’est pas conforme, par rapport au devis." onSubmit={(reason) => post('revision', { reason }, 'Corrections demandées. Le prestataire est prévenu.')} />
      </Dialog>
      <Dialog open={dialog === 'pay'} onClose={() => setDialog(null)} title="Déclarer un règlement">
        <PaymentForm amount={formatMoney(milestone.amount, contract.currency)} pending={pending} error={error} onCancel={() => setDialog(null)} onSubmit={(body) => post('payment-declared', body, 'Règlement déclaré. Le prestataire confirmera sa réception.')} />
      </Dialog>
    </li>
  )
}

function DeliverForm({ onSubmit, pending, error, latestNote }: { onSubmit: (data: FormData) => void; pending: boolean; error: ReturnType<typeof useAction>['error']; latestNote: string | null }) {
  const [message, setMessage] = React.useState('')
  const [links, setLinks] = React.useState<string[]>([])
  const [link, setLink] = React.useState('')
  const [files, setFiles] = React.useState<File[]>([])
  const input = React.useRef<HTMLInputElement>(null)

  const submit = (event: React.FormEvent) => {
    event.preventDefault()
    const data = new FormData()
    data.append('message', message)
    links.forEach((value, i) => data.append(`links[${i}]`, value))
    files.forEach((file, i) => data.append(`files[${i}]`, file))
    onSubmit(data)
  }

  return (
    <form onSubmit={submit} className="space-y-4" noValidate>
      {latestNote && <Alert tone="warning">Corrections demandées : {latestNote}</Alert>}
      <Field label="Ce que vous livrez" htmlFor="deliver-message" error={error?.field('message')} hint="Décrivez le travail réalisé ; joignez photos, documents ou liens.">
        <Textarea id="deliver-message" value={message} onChange={(e) => setMessage(e.target.value)} rows={5} maxLength={5000} />
      </Field>
      <div>
        <p className="text-sm font-semibold">Fichiers (10 au plus, 20 Mo chacun)</p>
        <input ref={input} type="file" multiple className="hidden" onChange={(e) => { setFiles([...files, ...Array.from(e.target.files ?? [])].slice(0, 10)); e.target.value = '' }} />
        <button type="button" onClick={() => input.current?.click()} className="mt-1.5 inline-flex items-center gap-1.5 text-sm font-semibold text-primary"><Paperclip size={15} />Ajouter des fichiers</button>
        {files.length > 0 && <ul className="mt-2 space-y-1 text-sm">{files.map((file, i) => <li key={i} className="flex items-center gap-2"><FileText size={14} className="text-muted-foreground" /><span className="min-w-0 flex-1 truncate">{file.name}</span><button type="button" onClick={() => setFiles(files.filter((_, j) => j !== i))} aria-label={`Retirer ${file.name}`}><X size={14} /></button></li>)}</ul>}
        {Object.entries(error?.errors ?? {}).filter(([key]) => key.startsWith('files')).slice(0, 1).map(([key, messages]) => <p key={key} role="alert" className="mt-1 text-sm text-destructive">{messages[0]}</p>)}
      </div>
      <div>
        <p className="text-sm font-semibold">Liens (dossier partagé, site, vidéo…)</p>
        <div className="mt-1.5 flex gap-2">
          <Input value={link} onChange={(e) => setLink(e.target.value)} type="url" placeholder="https://" aria-label="Lien" />
          <button type="button" onClick={() => { if (/^https?:\/\//.test(link.trim()) && links.length < 10) { setLinks([...links, link.trim()]); setLink('') } }} className="rounded-lg border border-border px-3 text-sm font-semibold hover:bg-muted"><Plus size={15} /></button>
        </div>
        {links.length > 0 && <ul className="mt-2 space-y-1 text-sm">{links.map((value) => <li key={value} className="flex items-center gap-2"><Link2 size={14} className="text-muted-foreground" /><span className="min-w-0 flex-1 truncate">{value}</span><button type="button" onClick={() => setLinks(links.filter((item) => item !== value))} aria-label="Retirer le lien"><X size={14} /></button></li>)}</ul>}
      </div>
      {error && !error.field('message') && <Alert tone="error">{error.message}</Alert>}
      <div className="flex justify-end"><Button type="submit" size="xl" disabled={pending}>{pending && <Spinner />}Envoyer la livraison</Button></div>
    </form>
  )
}

function ReasonForm({ label, name, min, submitLabel, help, pending, error, onSubmit, onCancel }: {
  label: string; name: string; min: number; submitLabel: string; help: string; pending: boolean; error: ReturnType<typeof useAction>['error']; onSubmit: (value: string) => void; onCancel: () => void
}) {
  const [value, setValue] = React.useState('')

  return (
    <div className="space-y-4">
      <p className="text-sm text-muted-foreground">{help}</p>
      <Field label={label} htmlFor={`milestone-${name}`} error={error?.field(name)}><Textarea id={`milestone-${name}`} value={value} onChange={(e) => setValue(e.target.value)} rows={4} maxLength={3000} /></Field>
      {error && !error.field(name) && <Alert tone="error">{error.message}</Alert>}
      <div className="flex justify-end gap-2">
        <Button variant="outline" size="xl" onClick={onCancel}>Retour</Button>
        <Button size="xl" onClick={() => onSubmit(value.trim())} disabled={pending || value.trim().length < min}>{pending && <Spinner />}{submitLabel}</Button>
      </div>
    </div>
  )
}

function PaymentForm({ amount, pending, error, onSubmit, onCancel }: { amount: string; pending: boolean; error: ReturnType<typeof useAction>['error']; onSubmit: (body: Record<string, unknown>) => void; onCancel: () => void }) {
  const [method, setMethod] = React.useState('mobile_money')
  const [reference, setReference] = React.useState('')

  return (
    <div className="space-y-4">
      <p className="text-sm leading-6 text-muted-foreground">Vous déclarez avoir réglé <strong className="text-foreground">{amount}</strong> directement au prestataire. Il confirmera la réception. La plateforme n’encaisse aucune somme : gardez votre reçu ou la référence de la transaction.</p>
      <Field label="Moyen" htmlFor="pay-method" error={error?.field('method')}>
        <Select id="pay-method" value={method} onChange={(e) => setMethod(e.target.value)}>{PAYMENT_METHODS.map((m) => <option key={m.value} value={m.value}>{m.label}</option>)}</Select>
      </Field>
      <Field label="Référence de la transaction (facultatif)" htmlFor="pay-reference" error={error?.field('reference')}><Input id="pay-reference" value={reference} onChange={(e) => setReference(e.target.value)} maxLength={100} /></Field>
      {error && !error.field('method') && !error.field('reference') && <Alert tone="error">{error.message}</Alert>}
      <div className="flex justify-end gap-2">
        <Button variant="outline" size="xl" onClick={onCancel}>Retour</Button>
        <Button size="xl" onClick={() => onSubmit({ method, reference: reference || null })} disabled={pending}>{pending && <Spinner />}Déclarer le règlement</Button>
      </div>
    </div>
  )
}
