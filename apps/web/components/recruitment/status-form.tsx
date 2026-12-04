'use client'

import * as React from 'react'
import { useRouter } from 'next/navigation'
import { primaryButton } from '@/components/espace/ui'
import { Alert } from '@/components/ui/alert'
import { Field } from '@/components/ui/field'
import { Select, Textarea } from '@/components/ui/input'
import { Spinner } from '@/components/ui/spinner'
import { useAction } from '@/hooks/use-action'
import { api } from '@/lib/api/client'
import { PIPELINE } from '@/lib/jobs'
import type { ReviewedApplication } from '@/lib/types/recruitment'

/** Changement d'étape, avec un commentaire interne (jamais visible par le candidat). */
export function StatusForm({ application }: { application: ReviewedApplication }) {
  const router = useRouter()
  const { pending, error, run } = useAction()
  const [status, setStatus] = React.useState<string>(application.status)
  const [comment, setComment] = React.useState('')
  const [done, setDone] = React.useState(false)

  if (application.status === 'withdrawn') return <Alert tone="info">Le candidat a retiré sa candidature.</Alert>

  const submit = (event: React.FormEvent) => {
    event.preventDefault()
    run(async () => {
      await api.put(`/manage/applications/${application.id}/status`, { status, comment: comment || null })
      setComment('')
      setDone(true)
      router.refresh()
    })
  }

  return (
    <form onSubmit={submit} className="space-y-3" noValidate>
      <Field label="Étape" htmlFor="status">
        <Select id="status" value={status} onChange={(e) => { setDone(false); setStatus(e.target.value) }}>
          {PIPELINE.map((step) => <option key={step.value} value={step.value}>{step.label}</option>)}
        </Select>
      </Field>
      <Field label="Commentaire interne (facultatif)" htmlFor="comment" hint="Visible seulement par votre équipe.">
        <Textarea id="comment" value={comment} onChange={(e) => setComment(e.target.value)} rows={3} maxLength={2000} />
      </Field>
      {error && <Alert tone="error">{error.message}</Alert>}
      {done && <Alert tone="success">Étape mise à jour. Le candidat est prévenu.</Alert>}
      <button type="submit" disabled={pending || status === application.status} className={primaryButton}>{pending && <Spinner />} Enregistrer</button>
    </form>
  )
}
