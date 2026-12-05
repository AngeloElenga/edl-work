'use client'

import * as React from 'react'
import { Sparkles } from 'lucide-react'
import { Alert } from '@/components/ui/alert'
import { Textarea } from '@/components/ui/input'
import { Spinner } from '@/components/ui/spinner'
import { useAction } from '@/hooks/use-action'
import { api } from '@/lib/api/client'

export type JobDraft = {
  description: string
  missions: string
  requirements: string
  skills: { name: string; required: boolean }[]
  education_level: string | null
  experience_min_years: number | null
}

/** Assistant de rédaction : propose un texte à partir de l'intitulé et de quelques notes. Le recruteur relit tout. */
export function JobDraftAssistant({ organizationId, title, contractType, workplaceType, onDraft }: {
  organizationId: string
  title: string
  contractType: string
  workplaceType: string
  onDraft: (draft: JobDraft) => void
}) {
  const { pending, error, run } = useAction()
  const [notes, setNotes] = React.useState('')
  const [done, setDone] = React.useState(false)

  const generate = () => run(async () => {
    const body = await api.post<{ data: JobDraft }>(`/organizations/${organizationId}/ai/job-draft`, { title, notes: notes || null, contract_type: contractType, workplace_type: workplaceType })
    onDraft(body.data)
    setDone(true)
  })

  return (
    <section className="rounded-xl border border-primary/30 bg-secondary p-5 sm:p-6">
      <h2 className="flex items-center gap-2 text-lg font-bold"><Sparkles size={18} className="text-primary" />Rédiger avec l’assistant</h2>
      <p className="mt-1 text-sm text-muted-foreground">Indiquez l’intitulé ci-dessous et quelques notes (horaires, équipe, exigences). L’assistant propose une description que vous relisez et modifiez.</p>
      <Textarea value={notes} onChange={(e) => setNotes(e.target.value)} rows={3} maxLength={2000} className="mt-3 bg-card" placeholder="Ex. Poste au siège de la Gombe, travail du lundi au samedi, maîtrise d’Excel exigée…" aria-label="Notes pour l’assistant" />
      {error && <Alert tone="error" className="mt-3">{error.field('title') ? 'Indiquez d’abord l’intitulé du poste.' : error.message}</Alert>}
      {done && <Alert tone="info" className="mt-3">Proposition insérée dans le formulaire. Relisez chaque partie avant d’enregistrer : vous restez l’auteur de l’offre.</Alert>}
      <button type="button" onClick={generate} disabled={pending || title.trim().length < 3} className="mt-3 inline-flex items-center gap-2 rounded-lg bg-primary px-4 py-2.5 text-sm font-semibold text-primary-foreground disabled:opacity-50">
        {pending ? <Spinner /> : <Sparkles size={16} />} {done ? 'Proposer une autre version' : 'Proposer une description'}
      </button>
    </section>
  )
}
