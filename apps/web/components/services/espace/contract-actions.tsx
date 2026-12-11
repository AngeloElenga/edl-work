'use client'

import * as React from 'react'
import { useRouter } from 'next/navigation'
import { FileSignature } from 'lucide-react'
import { Alert } from '@/components/ui/alert'
import { Button } from '@/components/ui/button'
import { Dialog } from '@/components/ui/dialog'
import { Field } from '@/components/ui/field'
import { Textarea } from '@/components/ui/input'
import { Spinner } from '@/components/ui/spinner'
import { useAction } from '@/hooks/use-action'
import { api } from '@/lib/api/client'
import { formatDateTime } from '@/lib/format'
import { toast } from '@/lib/toast'
import type { Contract } from '@/lib/types/services'

/** Signature du prestataire (avec l'empreinte du texte lu), refus, ou retrait de l'acceptation par le client. */
export function SignaturePanel({ contract }: { contract: Contract }) {
  const router = useRouter()
  const { pending, error, run } = useAction()
  const [agree, setAgree] = React.useState(false)
  const [dialog, setDialog] = React.useState(false)
  const [reason, setReason] = React.useState('')

  const sign = () => run(async () => {
    await api.post(`/contracts/${contract.id}/sign`, { accept_terms: agree, terms_hash: contract.terms.hash })
    toast.success('Contrat signé : la mission démarre.')
    router.refresh()
  })

  const release = () => run(async () => {
    await api.post(`/contracts/${contract.id}/release`, { reason: reason || null })
    setDialog(false)
    toast.success(contract.can.sign ? 'Contrat refusé. Le client est prévenu.' : 'Acceptation retirée. La mission est de nouveau ouverte aux devis.')
    router.refresh()
  })

  return (
    <section className="rounded-xl border border-amber-500/40 bg-amber-50 p-5 dark:bg-amber-500/10">
      <h2 className="flex items-center gap-2 text-lg font-bold"><FileSignature size={19} />En attente de la signature du prestataire</h2>
      <p className="mt-1 text-sm">Le client a signé le {formatDateTime(contract.signatures.client_at)}.</p>
      {contract.can.sign ? (
        <div className="mt-4 space-y-3">
          <p className="text-sm">Relisez l’objet, les jalons et les conditions ci-dessous. Une fois signé, le contrat démarre : l’adresse et les coordonnées du client vous sont communiquées.</p>
          <label className="flex items-start gap-3 rounded-lg border border-border bg-card p-3 text-sm">
            <input type="checkbox" checked={agree} onChange={(e) => setAgree(e.target.checked)} className="mt-1 size-4 accent-primary" />
            <span>J’ai lu le contrat et je m’engage à le respecter. Ma signature est horodatée et liée à la version du texte que je viens de lire.</span>
          </label>
          {error && !dialog && <Alert tone="error">{error.message}</Alert>}
          <div className="flex flex-wrap gap-2">
            <Button size="xl" onClick={sign} disabled={pending || !agree}>{pending && !dialog && <Spinner />}Signer le contrat</Button>
            <Button variant="ghost" size="xl" onClick={() => setDialog(true)}>Refuser</Button>
          </div>
        </div>
      ) : contract.can.withdraw ? (
        <div className="mt-4 flex flex-wrap items-center gap-3">
          <p className="text-sm">Le prestataire est prévenu. S’il tarde, vous pouvez retirer votre acceptation et choisir un autre devis.</p>
          <Button variant="outline" size="xl" onClick={() => setDialog(true)}>Retirer mon acceptation</Button>
        </div>
      ) : null}
      <Dialog open={dialog} onClose={() => setDialog(false)} title={contract.can.sign ? 'Refuser le contrat' : 'Retirer mon acceptation'}>
        <p className="text-sm text-muted-foreground">{contract.can.sign ? 'Le client est prévenu et la mission redevient ouverte aux devis.' : 'Le prestataire est prévenu. Son devis reste en lice et la mission redevient ouverte aux devis.'}</p>
        <Field label="Motif (facultatif)" htmlFor="release-reason" className="mt-4"><Textarea id="release-reason" value={reason} onChange={(e) => setReason(e.target.value)} rows={3} maxLength={1000} /></Field>
        {error && <Alert tone="error" className="mt-3">{error.message}</Alert>}
        <div className="mt-5 flex justify-end gap-2">
          <Button variant="outline" size="xl" onClick={() => setDialog(false)}>Retour</Button>
          <Button variant="destructive" size="xl" onClick={release} disabled={pending}>{pending && <Spinner />}Confirmer</Button>
        </div>
      </Dialog>
    </section>
  )
}

/** Annulation d'un contrat en cours, motif obligatoire. */
export function CancelContract({ contractId }: { contractId: string }) {
  const router = useRouter()
  const { pending, error, run } = useAction()
  const [open, setOpen] = React.useState(false)
  const [reason, setReason] = React.useState('')

  const cancel = () => run(async () => {
    await api.post(`/contracts/${contractId}/cancel`, { reason })
    setOpen(false)
    toast.success('Contrat annulé. L’autre partie est prévenue.')
    router.refresh()
  })

  return (
    <>
      <button type="button" onClick={() => setOpen(true)} className="text-sm font-semibold text-destructive">Annuler le contrat</button>
      <Dialog open={open} onClose={() => setOpen(false)} title="Annuler le contrat">
        <p className="text-sm leading-6 text-muted-foreground">Les jalons déjà validés restent dus. En cas de désaccord sur les sommes, l’une ou l’autre partie peut ouvrir un litige dans les 30 jours. Pensez d’abord à en parler dans la messagerie.</p>
        <Field label="Motif (communiqué à l’autre partie)" htmlFor="contract-cancel" error={error?.field('reason')} className="mt-4">
          <Textarea id="contract-cancel" value={reason} onChange={(e) => setReason(e.target.value)} rows={3} maxLength={1000} />
        </Field>
        {error && !error.field('reason') && <Alert tone="error" className="mt-3">{error.message}</Alert>}
        <div className="mt-5 flex justify-end gap-2">
          <Button variant="outline" size="xl" onClick={() => setOpen(false)}>Retour</Button>
          <Button variant="destructive" size="xl" onClick={cancel} disabled={pending || reason.trim().length < 10}>{pending && <Spinner />}Annuler le contrat</Button>
        </div>
      </Dialog>
    </>
  )
}
