'use client'

import * as React from 'react'
import Link from 'next/link'
import { useRouter } from 'next/navigation'
import { FileText, Paperclip, Pencil, Send, Trash2, UserPlus } from 'lucide-react'
import { ConfirmDialog } from '@/components/espace/confirm-dialog'
import { primaryButton } from '@/components/espace/ui'
import { Alert } from '@/components/ui/alert'
import { Button } from '@/components/ui/button'
import { Dialog } from '@/components/ui/dialog'
import { Field } from '@/components/ui/field'
import { Input, Textarea } from '@/components/ui/input'
import { Spinner } from '@/components/ui/spinner'
import { useAction } from '@/hooks/use-action'
import { api } from '@/lib/api/client'
import { toast } from '@/lib/toast'
import type { ManagedMission } from '@/lib/types/services'

/** Cycle de la mission par le client : publier, clore les devis, annuler, supprimer un brouillon. */
export function MissionStatusActions({ mission }: { mission: ManagedMission }) {
  const router = useRouter()
  const { pending, error, run } = useAction()
  const [dialog, setDialog] = React.useState<'close' | 'cancel' | 'delete' | null>(null)
  const [reason, setReason] = React.useState('')

  const act = (path: 'publish' | 'close' | 'cancel', message: string, body?: Record<string, unknown>) => run(async () => {
    await api.post(`/manage/missions/${mission.id}/${path}`, body)
    setDialog(null)
    toast.success(message)
    router.refresh()
  })

  const destroy = () => run(async () => {
    await api.delete(`/manage/missions/${mission.id}`)
    toast.success('Brouillon supprimé.')
    router.push('/espace/missions')
    router.refresh()
  })

  const editable = ['draft', 'open', 'closed'].includes(mission.status)

  return (
    <div className="flex flex-wrap gap-2">
      {editable && <Link href={`/espace/missions/${mission.id}/modifier`} className="inline-flex items-center gap-2 rounded-lg border border-border bg-card px-4 py-3 text-sm font-semibold hover:bg-muted"><Pencil size={15} />Modifier</Link>}
      {(mission.status === 'draft' || mission.status === 'closed') && (
        <button type="button" onClick={() => act('publish', mission.status === 'draft' ? 'Mission publiée : les prestataires peuvent envoyer leurs devis.' : 'La mission reçoit de nouveau des devis.')} disabled={pending} className={primaryButton}>
          {pending && dialog === null ? <Spinner /> : <Send size={15} />}{mission.status === 'draft' ? 'Publier' : 'Rouvrir aux devis'}
        </button>
      )}
      {mission.status === 'open' && <Button variant="outline" size="xl" onClick={() => setDialog('close')}>Ne plus recevoir de devis</Button>}
      {editable && mission.status !== 'draft' && <Button variant="destructive" size="xl" onClick={() => setDialog('cancel')}>Annuler la mission</Button>}
      {mission.status === 'draft' && <Button variant="destructive" size="xl" onClick={() => setDialog('delete')}><Trash2 size={15} />Supprimer</Button>}
      {error && dialog === null && <Alert tone="error" className="basis-full">{error.message}</Alert>}

      <ConfirmDialog open={dialog === 'close'} title="Ne plus recevoir de devis ?" confirmLabel="Clore les devis" pending={pending} error={error} onConfirm={() => act('close', 'La mission ne reçoit plus de nouveaux devis.')} onClose={() => setDialog(null)}>
        Vous gardez les devis reçus et pouvez toujours en accepter un. Vous pourrez rouvrir la mission plus tard.
      </ConfirmDialog>
      <ConfirmDialog open={dialog === 'delete'} title="Supprimer ce brouillon ?" pending={pending} error={error} onConfirm={destroy} onClose={() => setDialog(null)}>
        Le brouillon et ses pièces jointes seront supprimés.
      </ConfirmDialog>
      <Dialog open={dialog === 'cancel'} onClose={() => setDialog(null)} title="Annuler la mission">
        <p className="text-sm text-muted-foreground">Les prestataires qui ont envoyé un devis sont prévenus. Cette action est définitive.</p>
        <Field label="Motif (facultatif, communiqué aux prestataires)" htmlFor="cancel-reason" className="mt-4">
          <Textarea id="cancel-reason" value={reason} onChange={(e) => setReason(e.target.value)} rows={3} maxLength={1000} />
        </Field>
        {error && <Alert tone="error" className="mt-3">{error.message}</Alert>}
        <div className="mt-5 flex justify-end gap-2">
          <Button variant="outline" size="xl" onClick={() => setDialog(null)}>Retour</Button>
          <Button variant="destructive" size="xl" onClick={() => act('cancel', 'Mission annulée. Les prestataires sont prévenus.', { reason: reason || null })} disabled={pending}>{pending && <Spinner />}Annuler la mission</Button>
        </div>
      </Dialog>
    </div>
  )
}

/** Pièces jointes (privées : visibles des prestataires connectés seulement). */
export function MissionAttachments({ mission }: { mission: ManagedMission }) {
  const router = useRouter()
  const { pending, error, run } = useAction()
  const input = React.useRef<HTMLInputElement>(null)
  const editable = ['draft', 'open', 'closed'].includes(mission.status)

  const upload = (file: File) => run(async () => {
    const data = new FormData()
    data.append('file', file)
    await api.post(`/manage/missions/${mission.id}/attachments`, data)
    toast.success('Pièce jointe ajoutée.')
    router.refresh()
  })

  const remove = (id: number) => run(async () => {
    await api.delete(`/manage/missions/${mission.id}/attachments/${id}`)
    toast.success('Pièce jointe retirée.')
    router.refresh()
  })

  return (
    <div>
      {mission.attachments.length === 0 ? <p className="text-sm text-muted-foreground">Aucune pièce jointe (plans, photos, cahier des charges).</p> : (
        <ul className="space-y-2">
          {mission.attachments.map((file) => (
            <li key={file.id} className="flex items-center gap-3 rounded-lg border border-border p-3 text-sm">
              <FileText size={17} className="shrink-0 text-primary" />
              <a href={`/bff/missions/${mission.id}/attachments/${file.id}`} className="min-w-0 flex-1 truncate font-medium hover:text-primary">{file.name}</a>
              {editable && <button type="button" onClick={() => remove(file.id)} disabled={pending} aria-label={`Retirer ${file.name}`} className="rounded-lg p-1.5 text-muted-foreground hover:text-destructive"><Trash2 size={15} /></button>}
            </li>
          ))}
        </ul>
      )}
      {editable && mission.attachments.length < 5 && (
        <>
          <input ref={input} type="file" className="hidden" accept=".pdf,.doc,.docx,.xls,.xlsx,.ppt,.pptx,.odt,.ods,.txt,.jpg,.jpeg,.png,.webp,.dwg,.dxf,.zip" onChange={(e) => { const file = e.target.files?.[0]; if (file) upload(file); e.target.value = '' }} />
          <button type="button" onClick={() => input.current?.click()} disabled={pending} className="mt-3 inline-flex items-center gap-2 text-sm font-semibold text-primary">{pending ? <Spinner /> : <Paperclip size={15} />}Ajouter une pièce jointe (10 Mo au plus)</button>
        </>
      )}
      {error && <p role="alert" className="mt-2 text-sm text-destructive">{error.field('file') ?? error.message}</p>}
    </div>
  )
}

/** Invitation d'un prestataire par son identifiant EDL. */
export function InviteByEdlId({ missionId }: { missionId: string }) {
  const router = useRouter()
  const { pending, error, run } = useAction()
  const [edlId, setEdlId] = React.useState('')

  const submit = (event: React.FormEvent) => {
    event.preventDefault()
    run(async () => {
      const body = await api.post<{ message?: string }>(`/manage/missions/${missionId}/invitations`, { edl_id: edlId.trim().toUpperCase() })
      toast.success(body.message ?? 'Invitation envoyée.')
      setEdlId('')
      router.refresh()
    })
  }

  return (
    <form onSubmit={submit} className="flex flex-wrap items-end gap-2">
      <Field label="Identifiant EDL du prestataire" htmlFor="invite-edl" error={error?.field('edl_id') ?? (error && !Object.keys(error.errors).length ? error.message : undefined)} className="min-w-56 flex-1">
        <Input id="invite-edl" value={edlId} onChange={(e) => setEdlId(e.target.value)} placeholder="EDL-XXXX-XXXX" maxLength={20} />
      </Field>
      <Button type="submit" size="xl" disabled={pending || edlId.trim().length < 8}>{pending ? <Spinner /> : <UserPlus size={16} />}Inviter</Button>
    </form>
  )
}

/** Bouton d'invitation sur une carte de prestataire suggéré. */
export function InviteSuggested({ missionId, edlId }: { missionId: string; edlId: string }) {
  const router = useRouter()
  const { pending, run } = useAction()

  return (
    <button type="button" disabled={pending} onClick={() => run(async () => {
      const body = await api.post<{ message?: string }>(`/manage/missions/${missionId}/invitations`, { edl_id: edlId })
      toast.success(body.message ?? 'Invitation envoyée.')
      router.refresh()
    })} className="inline-flex items-center gap-1.5 text-sm font-semibold text-primary disabled:opacity-50">{pending ? <Spinner /> : <UserPlus size={15} />}Inviter</button>
  )
}
