'use client'

import * as React from 'react'
import { useRouter } from 'next/navigation'
import { Plus, Star, X } from 'lucide-react'
import { ConfirmDialog } from '@/components/espace/confirm-dialog'
import { primaryButton } from '@/components/espace/ui'
import { Alert } from '@/components/ui/alert'
import { Field } from '@/components/ui/field'
import { Input, Select, Textarea } from '@/components/ui/input'
import { Spinner } from '@/components/ui/spinner'
import { useAction } from '@/hooks/use-action'
import { api } from '@/lib/api/client'
import { RECOMMENDATIONS, kinshasaDateTime } from '@/lib/jobs'
import type { ManagedInterview } from '@/lib/types/recruitment'
import { cn } from '@/lib/utils'
import { toast } from '@/lib/toast'

const card = 'rounded-xl border border-border bg-card p-5 sm:p-6'

/** Actions du recruteur : nouveaux créneaux, annulation, absence, compte rendu et évaluation. */
export function InterviewManager({ interview }: { interview: ManagedInterview }) {
  const router = useRouter()
  const { pending, error, setError, run } = useAction()
  const [slots, setSlots] = React.useState<string[]>([''])
  const [report, setReport] = React.useState('')
  const [rating, setRating] = React.useState(0)
  const [recommendation, setRecommendation] = React.useState('')
  const [confirm, setConfirm] = React.useState<'cancel' | 'no_show' | null>(null)
  const [reason, setReason] = React.useState('')

  const open = ['proposed', 'reschedule_requested', 'confirmed'].includes(interview.status)
  const started = interview.scheduled_at !== null && new Date(interview.scheduled_at).getTime() <= Date.now()
  const canReport = interview.status === 'confirmed' && started

  const sendSlots = () => run(async () => {
    await api.put(`/manage/interviews/${interview.id}/slots`, { slots: slots.filter(Boolean).map(kinshasaDateTime) })
    setSlots([''])
    toast.success('Créneaux envoyés au candidat.')
    router.refresh()
  })

  const sendReport = (event: React.FormEvent) => {
    event.preventDefault()
    run(async () => {
      await api.post(`/manage/interviews/${interview.id}/report`, { report, rating, recommendation })
      toast.success('Compte rendu enregistré.')
      router.refresh()
    })
  }

  const doConfirm = () => run(async () => {
    if (confirm === 'cancel') await api.post(`/manage/interviews/${interview.id}/cancel`, { reason })
    if (confirm === 'no_show') await api.post(`/manage/interviews/${interview.id}/no-show`)
    toast.success(confirm === 'cancel' ? 'Entretien annulé. Le candidat est prévenu.' : 'Absence enregistrée.')
    setConfirm(null)
    router.refresh()
  })

  return (
    <div className="flex flex-col gap-5">
      {error && !confirm && <Alert tone="error">{error.message}</Alert>}

      {interview.status === 'reschedule_requested' && (
        <section className={card}>
          <h2 className="text-lg font-bold">Le candidat demande d’autres créneaux</h2>
          {interview.candidate_message && <p className="mt-3 whitespace-pre-line rounded-lg bg-muted p-4 text-sm">{interview.candidate_message}</p>}
        </section>
      )}

      {(interview.status === 'proposed' || interview.status === 'reschedule_requested') && (
        <section className={card}>
          <h2 className="text-lg font-bold">Proposer de nouveaux créneaux</h2>
          <div className="mt-4 space-y-2">
            {slots.map((slot, index) => (
              <div key={index} className="flex gap-2">
                <Input type="datetime-local" value={slot} onChange={(e) => setSlots(slots.map((item, i) => (i === index ? e.target.value : item)))} aria-label={`Créneau ${index + 1}`} />
                {slots.length > 1 && <button type="button" onClick={() => setSlots(slots.filter((_, i) => i !== index))} aria-label="Retirer" className="rounded-lg p-2 text-muted-foreground hover:text-destructive"><X size={16} /></button>}
              </div>
            ))}
            {slots.length < 5 && <button type="button" onClick={() => setSlots([...slots, ''])} className="inline-flex items-center gap-1 text-sm font-semibold text-primary"><Plus size={15} />Ajouter un créneau</button>}
          </div>
          <button type="button" onClick={sendSlots} disabled={pending || !slots.some(Boolean)} className={`${primaryButton} mt-4`}>{pending && <Spinner />} Envoyer les créneaux</button>
        </section>
      )}

      {canReport && (
        <form onSubmit={sendReport} className={card} noValidate>
          <h2 className="text-lg font-bold">Compte rendu et évaluation</h2>
          <div className="mt-4 space-y-4">
            <Field label="Compte rendu" htmlFor="report" error={error?.field('report')} hint="Visible seulement par votre équipe."><Textarea id="report" value={report} onChange={(e) => setReport(e.target.value)} rows={5} maxLength={10000} /></Field>
            <fieldset>
              <legend className="text-sm font-semibold">Note</legend>
              <div className="mt-2 flex gap-1">
                {[1, 2, 3, 4, 5].map((value) => (
                  <button key={value} type="button" onClick={() => setRating(value)} aria-label={`${value} sur 5`} aria-pressed={rating === value} className="rounded p-1">
                    <Star size={24} className={cn(value <= rating ? 'fill-amber-400 text-amber-400' : 'text-muted-foreground')} />
                  </button>
                ))}
              </div>
              {error?.field('rating') && <p className="mt-1 text-sm text-destructive">{error.field('rating')}</p>}
            </fieldset>
            <Field label="Recommandation" htmlFor="recommendation" error={error?.field('recommendation')}>
              <Select id="recommendation" value={recommendation} onChange={(e) => setRecommendation(e.target.value)}>
                <option value="">Choisir</option>
                {RECOMMENDATIONS.map((item) => <option key={item.value} value={item.value}>{item.label}</option>)}
              </Select>
            </Field>
          </div>
          <button type="submit" disabled={pending || !report || !rating || !recommendation} className={`${primaryButton} mt-4`}>{pending && <Spinner />} Enregistrer le compte rendu</button>
        </form>
      )}

      {open && (
        <div className="flex flex-wrap gap-2">
          {interview.status === 'confirmed' && started && !interview.checked_in_at && (
            <button type="button" onClick={() => { setError(null); setConfirm('no_show') }} className="rounded-lg border border-border px-4 py-3 text-sm font-semibold hover:bg-muted">Le candidat ne s’est pas présenté</button>
          )}
          <button type="button" onClick={() => { setError(null); setReason(''); setConfirm('cancel') }} className="rounded-lg px-4 py-3 text-sm font-semibold text-destructive hover:bg-destructive/5">Annuler l’entretien</button>
        </div>
      )}

      <ConfirmDialog open={confirm !== null} title={confirm === 'cancel' ? 'Annuler l’entretien ?' : 'Marquer le candidat absent ?'} confirmLabel={confirm === 'cancel' ? 'Annuler l’entretien' : 'Confirmer l’absence'}
        pending={pending} error={error} onConfirm={doConfirm} onClose={() => setConfirm(null)}>
        {confirm === 'cancel' ? (
          <>
            <p>Le candidat sera prévenu avec ce motif.</p>
            <Textarea value={reason} onChange={(e) => setReason(e.target.value)} rows={3} maxLength={1000} className="mt-3" aria-label="Motif" />
          </>
        ) : 'L’absence sera enregistrée dans l’historique de la candidature.'}
      </ConfirmDialog>
    </div>
  )
}
