'use client'

import * as React from 'react'
import { useRouter } from 'next/navigation'
import { BadgeCheck, Download, FileText, Lock, Trash2, Upload } from 'lucide-react'
import { primaryButton } from '@/components/espace/ui'
import { Alert } from '@/components/ui/alert'
import { Select } from '@/components/ui/input'
import { Spinner } from '@/components/ui/spinner'
import { useAction } from '@/hooks/use-action'
import { api } from '@/lib/api/client'
import { formatDate } from '@/lib/format'
import { DOCUMENT_TYPES } from '@/lib/organizations'
import type { OrganizationDetail, OrganizationDocument } from '@/lib/types/user'

const STATUS: Record<string, string> = { pending: 'En attente d’examen', accepted: 'Accepté', approved: 'Accepté', rejected: 'Refusé' }

export function VerificationManager({ organization, documents }: { organization: OrganizationDetail; documents: OrganizationDocument[] }) {
  const router = useRouter()
  const input = React.useRef<HTMLInputElement>(null)
  const upload = useAction()
  const action = useAction()
  const [type, setType] = React.useState(organization.registration_type === 'registered' ? 'rccm' : 'activity_proof')
  const [done, setDone] = React.useState<string | null>(null)

  const base = `/organizations/${organization.id}`
  const registered = organization.registration_type === 'registered'
  const status = organization.verification.status
  const locked = status === 'pending' || status === 'verified'

  const send = (file: File) => upload.run(async () => {
    const form = new FormData()
    form.append('type', type)
    form.append('file', file)
    await api.post(`${base}/documents`, form)
    router.refresh()
  })

  const remove = (document: OrganizationDocument) => action.run(async () => { await api.delete(`${base}/documents/${document.id}`); router.refresh() })

  const request = () => action.run(async () => {
    const body = await api.post<{ message?: string }>(`${base}/verification`)
    setDone(body.message ?? 'Demande envoyée.')
    router.refresh()
  })

  return (
    <div className="grid max-w-5xl items-start gap-5 lg:grid-cols-[minmax(0,1.4fr)_minmax(280px,1fr)]">
      <section className="rounded-xl border border-border bg-card p-5 sm:p-6">
        <h2 className="text-lg font-bold">Justificatifs</h2>
        <p className="mt-1 flex items-center gap-1.5 text-sm text-muted-foreground"><Lock size={14} />Privés : seuls vos administrateurs et nos agents de vérification y ont accès.</p>

        {!locked && (
          <div className="mt-5 flex flex-col gap-2 sm:flex-row">
            <Select value={type} onChange={(e) => setType(e.target.value)} aria-label="Type de document">
              {DOCUMENT_TYPES.map((item) => <option key={item.value} value={item.value}>{item.label}</option>)}
            </Select>
            <input ref={input} type="file" accept=".pdf,.jpg,.jpeg,.png" className="sr-only" onChange={(e) => { const file = e.target.files?.[0]; if (file) send(file); e.target.value = '' }} />
            <button type="button" onClick={() => input.current?.click()} disabled={upload.pending} className={`${primaryButton} shrink-0`}>{upload.pending ? <Spinner /> : <Upload size={16} />} Ajouter</button>
          </div>
        )}
        {upload.error && <Alert tone="error" className="mt-3">{upload.error.field('file') ?? upload.error.field('type') ?? upload.error.message}</Alert>}

        <ul className="mt-5 flex flex-col gap-3">
          {documents.length === 0 && <li className="rounded-lg bg-muted p-6 text-center text-sm text-muted-foreground">Aucun justificatif pour l’instant. PDF, JPG ou PNG.</li>}
          {documents.map((document) => (
            <li key={document.id} className="flex flex-wrap items-center gap-3 rounded-lg border border-border p-4">
              <FileText size={18} className="shrink-0 text-primary" />
              <div className="min-w-0 flex-1 text-sm">
                <p className="font-semibold">{document.type_label}</p>
                <p className="mt-0.5 truncate text-xs text-muted-foreground">{document.original_name} · {formatDate(document.uploaded_at)} · {STATUS[document.status] ?? document.status}</p>
                {document.review_note && <p className="mt-1 text-xs text-destructive">{document.review_note}</p>}
              </div>
              <a href={`/bff${base}/documents/${document.id}`} aria-label="Télécharger" className="rounded-lg p-2 text-muted-foreground hover:bg-muted hover:text-primary"><Download size={16} /></a>
              {!locked && <button type="button" onClick={() => remove(document)} disabled={action.pending} aria-label="Supprimer" className="rounded-lg p-2 text-muted-foreground hover:bg-destructive/5 hover:text-destructive"><Trash2 size={16} /></button>}
            </li>
          ))}
        </ul>
      </section>

      <section className="rounded-xl border border-border bg-card p-5 sm:p-6">
        <BadgeCheck size={22} className="text-primary" />
        <h2 className="mt-4 text-lg font-bold">{organization.verification.status_label}</h2>
        {status === 'verified' && <p className="mt-2 text-sm leading-6 text-muted-foreground">{organization.verification_badge} depuis le {formatDate(organization.verification.verified_at)}.</p>}
        {status === 'pending' && <p className="mt-2 text-sm leading-6 text-muted-foreground">Demande envoyée le {formatDate(organization.verification.requested_at)}. Notre équipe vous répondra par notification.</p>}
        {status === 'rejected' && organization.verification.note && <Alert tone="error" className="mt-3">{organization.verification.note}</Alert>}
        {(status === 'unverified' || status === 'rejected') && (
          <>
            <p className="mt-2 text-sm leading-6 text-muted-foreground">
              {registered
                ? 'Pour le badge « Entreprise immatriculée vérifiée » : extrait RCCM et ID NAT en justificatifs, et les numéros renseignés dans le profil.'
                : 'Pour le badge « Activité vérifiée » : au moins une preuve d’activité (photo du lieu, facture, attestation…).'}
            </p>
            {done && <Alert tone="success" className="mt-3">{done}</Alert>}
            {action.error && <Alert tone="error" className="mt-3">{action.error.message}</Alert>}
            <button type="button" onClick={request} disabled={action.pending || documents.length === 0} className={`${primaryButton} mt-4`}>{action.pending && <Spinner />} Demander la vérification</button>
          </>
        )}
      </section>
    </div>
  )
}
