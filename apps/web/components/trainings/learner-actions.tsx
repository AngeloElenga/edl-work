'use client'

import * as React from 'react'
import { useRouter } from 'next/navigation'
import { QrCode, Star } from 'lucide-react'
import { CheckInQr } from '@/components/espace/check-in-qr'
import { ConfirmDialog } from '@/components/espace/confirm-dialog'
import { Alert } from '@/components/ui/alert'
import { Button } from '@/components/ui/button'
import { Dialog } from '@/components/ui/dialog'
import { Field } from '@/components/ui/field'
import { Textarea } from '@/components/ui/input'
import { Spinner } from '@/components/ui/spinner'
import { useAction } from '@/hooks/use-action'
import { api } from '@/lib/api/client'

/** QR de présence d'une séance (renouvelé toutes les 2 minutes). */
export function SessionQrButton({ enrollmentId, sessionId, label }: { enrollmentId: string; sessionId: string; label: string }) {
  const [open, setOpen] = React.useState(false)
  return (
    <>
      <Button variant="outline" size="sm" onClick={() => setOpen(true)}><QrCode className="size-4" aria-hidden />Mon QR de présence</Button>
      <Dialog open={open} onClose={() => setOpen(false)} title="QR de présence">
        <p className="mb-4 text-sm text-muted-foreground">{label}. Montrez ce code au formateur : il le scanne pour enregistrer votre présence.</p>
        {open && <CheckInQr url={`/me/enrollments/${enrollmentId}/sessions/${sessionId}/qr`} />}
      </Dialog>
    </>
  )
}

export function ReviewForm({ enrollmentId, initial }: { enrollmentId: string; initial: { rating: number; comment: string | null } | null }) {
  const router = useRouter()
  const [rating, setRating] = React.useState(initial?.rating ?? 0)
  const [comment, setComment] = React.useState(initial?.comment ?? '')
  const [saved, setSaved] = React.useState(false)
  const { pending, error, run } = useAction()

  const submit = (event: React.FormEvent) => {
    event.preventDefault()
    run(async () => {
      await api.put(`/me/enrollments/${enrollmentId}/review`, { rating, comment: comment.trim() || null })
      setSaved(true)
      router.refresh()
    })
  }

  return (
    <form onSubmit={submit} className="space-y-4">
      <fieldset>
        <legend className="text-sm font-semibold">Votre note</legend>
        <div className="mt-2 flex gap-1">
          {[1, 2, 3, 4, 5].map((value) => (
            <button key={value} type="button" onClick={() => { setRating(value); setSaved(false) }} aria-label={`${value} sur 5`} aria-pressed={rating === value} className="rounded p-1 hover:bg-muted">
              <Star size={26} className={value <= rating ? 'fill-amber-400 text-amber-400' : 'text-muted-foreground'} />
            </button>
          ))}
        </div>
      </fieldset>
      <Field label="Commentaire (facultatif)" htmlFor="review-comment">
        <Textarea id="review-comment" value={comment} onChange={(e) => { setComment(e.target.value); setSaved(false) }} maxLength={2000} rows={3} />
      </Field>
      {error && <Alert tone="error">{error.message}</Alert>}
      {saved && <Alert tone="success">Merci pour votre avis.</Alert>}
      <Button type="submit" size="xl" disabled={pending || rating === 0}>{pending && <Spinner />} {initial ? 'Mettre à jour mon avis' : 'Publier mon avis'}</Button>
    </form>
  )
}

export function CancelEnrollment({ enrollmentId, paid }: { enrollmentId: string; paid: boolean }) {
  const router = useRouter()
  const [open, setOpen] = React.useState(false)
  const { pending, error, run } = useAction()

  const confirm = () => run(async () => {
    await api.post(`/me/enrollments/${enrollmentId}/cancel`)
    setOpen(false)
    router.refresh()
  })

  return (
    <>
      <button type="button" onClick={() => setOpen(true)} className="text-sm font-semibold text-destructive hover:underline">Annuler mon inscription</button>
      <ConfirmDialog open={open} title="Annuler l’inscription ?" confirmLabel="Annuler l’inscription" pending={pending} error={error} onConfirm={confirm} onClose={() => setOpen(false)}>
        <p>Vous perdrez l’accès au contenu et aux séances. Vous pourrez vous réinscrire plus tard, en repartant de zéro.</p>
        {paid && <p className="mt-2">Votre règlement a été reçu : l’organisme est prévenu qu’un remboursement est à effectuer, selon ses conditions.</p>}
      </ConfirmDialog>
    </>
  )
}

/** « J'ai terminé » pour une leçon (hors quiz), puis passage à la suivante. */
export function CompleteLesson({ enrollmentId, lessonId, completed, nextHref }: { enrollmentId: string; lessonId: string; completed: boolean; nextHref: string | null }) {
  const router = useRouter()
  const { pending, error, run } = useAction()

  const complete = () => run(async () => {
    await api.post(`/me/enrollments/${enrollmentId}/lessons/${lessonId}/complete`)
    router.push(nextHref ?? `/espace/formations/${enrollmentId}`)
    router.refresh()
  })

  if (completed) {
    return nextHref
      ? <Button size="xl" onClick={() => router.push(nextHref)}>Leçon suivante</Button>
      : <Button size="xl" variant="outline" onClick={() => router.push(`/espace/formations/${enrollmentId}`)}>Retour au programme</Button>
  }

  return (
    <div className="space-y-2">
      <Button size="xl" onClick={complete} disabled={pending}>{pending && <Spinner />} {nextHref ? 'Terminer et continuer' : 'Terminer la leçon'}</Button>
      {error && <p role="alert" className="text-sm text-destructive">{error.message}</p>}
    </div>
  )
}
