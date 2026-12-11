'use client'

import * as React from 'react'
import { useRouter } from 'next/navigation'
import { Star } from 'lucide-react'
import { Button } from '@/components/ui/button'
import { Field } from '@/components/ui/field'
import { Textarea } from '@/components/ui/input'
import { Spinner } from '@/components/ui/spinner'
import { useAction } from '@/hooks/use-action'
import { api } from '@/lib/api/client'
import { toast } from '@/lib/toast'

function StarPicker({ label, value, onChange }: { label: string; value: number; onChange: (value: number) => void }) {
  return (
    <div className="flex flex-wrap items-center justify-between gap-2">
      <span className="text-sm font-semibold">{label}</span>
      <span className="flex" role="radiogroup" aria-label={label}>
        {[1, 2, 3, 4, 5].map((n) => (
          <button key={n} type="button" role="radio" aria-checked={value === n} aria-label={`${n} sur 5`} onClick={() => onChange(n)} className="rounded p-0.5 hover:bg-muted">
            <Star size={22} className={n <= value ? 'fill-amber-400 text-amber-400' : 'text-muted-foreground/40'} />
          </button>
        ))}
      </span>
    </div>
  )
}

/** Évaluation de l'autre partie, publiée quand les deux ont évalué (ou après 14 jours). */
export function ReviewForm({ contractId, subject }: { contractId: string; subject: 'provider' | 'client' }) {
  const router = useRouter()
  const { pending, error, run } = useAction()
  const [rating, setRating] = React.useState(0)
  const [criteria, setCriteria] = React.useState({ quality: 0, timeliness: 0, communication: 0 })
  const [comment, setComment] = React.useState('')

  const submit = (event: React.FormEvent) => {
    event.preventDefault()
    run(async () => {
      const body = await api.post<{ message?: string }>(`/contracts/${contractId}/review`, {
        rating,
        quality: criteria.quality || null,
        timeliness: criteria.timeliness || null,
        communication: criteria.communication || null,
        comment: comment || null,
      })
      toast.success(body.message ?? 'Merci pour votre avis.')
      router.refresh()
    })
  }

  return (
    <form onSubmit={submit} className="space-y-3">
      <StarPicker label="Note globale" value={rating} onChange={setRating} />
      <StarPicker label={subject === 'provider' ? 'Qualité du travail' : 'Clarté du besoin'} value={criteria.quality} onChange={(quality) => setCriteria({ ...criteria, quality })} />
      <StarPicker label={subject === 'provider' ? 'Respect des délais' : 'Respect des engagements'} value={criteria.timeliness} onChange={(timeliness) => setCriteria({ ...criteria, timeliness })} />
      <StarPicker label="Communication" value={criteria.communication} onChange={(communication) => setCriteria({ ...criteria, communication })} />
      <Field label="Commentaire (facultatif, public)" htmlFor="review-comment"><Textarea id="review-comment" value={comment} onChange={(e) => setComment(e.target.value)} rows={3} maxLength={2000} /></Field>
      {error && <p role="alert" className="text-sm text-destructive">{error.field('rating') ?? error.message}</p>}
      <p className="text-xs text-muted-foreground">Votre avis paraît quand l’autre partie a donné le sien, ou dans 14 jours : personne ne note en réaction à l’autre.</p>
      <Button type="submit" size="xl" disabled={pending || rating === 0}>{pending && <Spinner />}Publier mon avis</Button>
    </form>
  )
}
