'use client'

import * as React from 'react'
import { Alert } from '@/components/ui/alert'
import { Button } from '@/components/ui/button'
import { Dialog } from '@/components/ui/dialog'
import { Field } from '@/components/ui/field'
import { Select, Textarea } from '@/components/ui/input'
import { Spinner } from '@/components/ui/spinner'
import { useAction } from '@/hooks/use-action'
import { api } from '@/lib/api/client'

const REASONS = [
  { value: 'scam', label: 'Arnaque' },
  { value: 'payment_requested', label: 'Argent demandé aux candidats' },
  { value: 'fake_job', label: 'Fausse offre d’emploi' },
  { value: 'fake_profile', label: 'Faux profil' },
  { value: 'harassment', label: 'Harcèlement' },
  { value: 'discrimination', label: 'Discrimination' },
  { value: 'inappropriate', label: 'Contenu inapproprié' },
  { value: 'other', label: 'Autre' },
]

type Subject = { type: 'user' | 'organization' | 'job' | 'course' | 'mission'; id: string; label: string }

/** Signalement à l'équipe de modération, commun à toute l'application. La personne signalée ne connaît pas l'auteur. */
export function ReportDialog({ open, onClose, subject }: { open: boolean; onClose: () => void; subject: Subject }) {
  const { pending, error, run } = useAction()
  const [reason, setReason] = React.useState('')
  const [description, setDescription] = React.useState('')
  const [sent, setSent] = React.useState(false)

  const submit = (event: React.FormEvent) => {
    event.preventDefault()
    run(async () => {
      await api.post('/reports', { subject_type: subject.type, subject_id: subject.id, reason, description: description || null })
      setSent(true)
    })
  }

  return (
    <Dialog open={open} onClose={onClose} title="Signaler">
      {sent ? (
        <div className="space-y-5">
          <Alert tone="success">Merci. Notre équipe va examiner « {subject.label} ». Votre identité n’est jamais communiquée.</Alert>
          <div className="flex justify-end"><Button size="xl" onClick={onClose}>Fermer</Button></div>
        </div>
      ) : (
        <form onSubmit={submit} className="space-y-5" noValidate>
          <p className="text-sm text-muted-foreground">Vous signalez : <strong className="text-foreground">{subject.label}</strong></p>
          {error && !error.field('reason') && <Alert tone={error.code === 'already_reported' ? 'info' : 'error'}>{error.message}</Alert>}
          <Field label="Motif" htmlFor="reason" error={error?.field('reason')}>
            <Select id="reason" value={reason} onChange={(e) => setReason(e.target.value)} required>
              <option value="" disabled>Choisissez un motif</option>
              {REASONS.map((item) => <option key={item.value} value={item.value}>{item.label}</option>)}
            </Select>
          </Field>
          <Field label="Détails (facultatif)" htmlFor="description" error={error?.field('description')} hint="Ce qui s’est passé, quand, comment.">
            <Textarea id="description" value={description} onChange={(e) => setDescription(e.target.value)} maxLength={2000} rows={4} />
          </Field>
          <div className="flex justify-end gap-2">
            <Button type="button" variant="outline" size="xl" onClick={onClose}>Annuler</Button>
            <Button type="submit" size="xl" disabled={pending || !reason}>{pending && <Spinner />} Envoyer le signalement</Button>
          </div>
        </form>
      )}
    </Dialog>
  )
}
