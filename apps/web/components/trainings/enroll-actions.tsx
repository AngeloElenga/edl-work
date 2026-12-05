'use client'

import * as React from 'react'
import Link from 'next/link'
import { useRouter } from 'next/navigation'
import { Bookmark, BookmarkCheck, Flag, GraduationCap, PlayCircle } from 'lucide-react'
import { ReportDialog } from '@/components/common/report-dialog'
import { useSession } from '@/components/providers/session-provider'
import { Alert } from '@/components/ui/alert'
import { Button, buttonVariants } from '@/components/ui/button'
import { Dialog } from '@/components/ui/dialog'
import { Spinner } from '@/components/ui/spinner'
import { useAction } from '@/hooks/use-action'
import { api } from '@/lib/api/client'
import { coursePrice } from '@/lib/trainings'
import type { Course } from '@/lib/types/trainings'
import { toast } from '@/lib/toast'

/** Inscription, favoris et signalement depuis la fiche d'une formation. */
export function EnrollActions({ course }: { course: Course }) {
  const { user } = useSession()
  const router = useRouter()
  const [saved, setSaved] = React.useState(Boolean(course.saved))
  const [confirming, setConfirming] = React.useState(false)
  const [reporting, setReporting] = React.useState(false)
  const save = useAction()
  const enroll = useAction()

  if (!user) {
    const login = `/connexion?redirect=${encodeURIComponent(`/formations/${course.slug}`)}`
    return (
      <div className="space-y-2">
        <Link href={login} className={buttonVariants({ size: 'xl', className: 'w-full' })}><GraduationCap className="size-4" aria-hidden />Se connecter pour s’inscrire</Link>
        <p className="text-center text-sm text-muted-foreground">Pas de compte ? <Link href="/inscription" className="font-semibold text-primary hover:underline">Inscription gratuite</Link></p>
      </div>
    )
  }

  if (user.staff_roles.length > 0) {
    return <p className="rounded-lg bg-muted p-3 text-sm text-muted-foreground">Compte d’administration : l’inscription se fait avec un compte personnel.</p>
  }

  const mine = course.my_enrollment && course.my_enrollment.status !== 'cancelled' ? course.my_enrollment : null
  const full = course.seats_left === 0
  const closed = course.enrollment_deadline !== null && new Date(`${course.enrollment_deadline}T23:59:59+01:00`) < new Date()

  const toggleSave = () => save.run(async () => {
    if (saved) await api.delete(`/courses/${course.id}/save`)
    else await api.post(`/courses/${course.id}/save`)
    setSaved(!saved)
  })

  const submit = () => enroll.run(async () => {
    const body = await api.post<{ data: { id: string } }>(`/courses/${course.id}/enroll`)
    setConfirming(false)
    toast.success('Inscription enregistrée.')
    router.push(`/espace/formations/${body.data.id}`)
    router.refresh()
  })

  return (
    <div className="space-y-2">
      {mine ? (
        <Link href={`/espace/formations/${mine.id}`} className={buttonVariants({ size: 'xl', className: 'w-full' })}>
          <PlayCircle className="size-4" aria-hidden />{mine.status === 'pending_payment' ? 'Inscription en attente de paiement' : mine.status === 'completed' ? 'Formation terminée — revoir' : `Continuer (${mine.progress_percent} %)`}
        </Link>
      ) : (
        <Button size="xl" className="w-full" onClick={() => setConfirming(true)} disabled={full || closed}>
          <GraduationCap className="size-4" aria-hidden />{full ? 'Complet' : closed ? 'Inscriptions closes' : 'S’inscrire'}
        </Button>
      )}
      <Button variant="outline" size="xl" className="w-full" onClick={toggleSave} disabled={save.pending} aria-pressed={saved}>
        {saved ? <BookmarkCheck className="size-4 text-primary" aria-hidden /> : <Bookmark className="size-4" aria-hidden />}
        {saved ? 'Dans mes favoris' : 'Ajouter aux favoris'}
      </Button>
      {save.error && <p role="alert" className="text-sm text-destructive">{save.error.message}</p>}
      <button type="button" onClick={() => setReporting(true)} className="mx-auto flex items-center gap-1.5 pt-2 text-xs text-muted-foreground hover:text-destructive">
        <Flag className="size-3.5" aria-hidden /> Signaler cette formation
      </button>

      <Dialog open={confirming} onClose={() => setConfirming(false)} title="Confirmer l’inscription">
        <p className="text-sm leading-6"><span className="font-semibold">{course.title}</span> · {course.organization.name}</p>
        {course.price.free ? (
          <p className="mt-3 text-sm leading-6 text-muted-foreground">Formation gratuite : vous y avez accès dès l’inscription.</p>
        ) : (
          <Alert tone="info" className="mt-3">
            Prix : <strong>{coursePrice(course.price)}</strong>. Le règlement se fait directement auprès de l’organisme. Votre accès s’ouvre dès qu’il confirme l’avoir reçu.
            Ne payez qu’à l’organisme, et demandez toujours un reçu.
          </Alert>
        )}
        {enroll.error && <Alert tone="error" className="mt-4">{enroll.error.message}</Alert>}
        <div className="mt-6 flex justify-end gap-2">
          <Button variant="outline" size="xl" onClick={() => setConfirming(false)}>Annuler</Button>
          <Button size="xl" onClick={submit} disabled={enroll.pending}>{enroll.pending && <Spinner />} Confirmer</Button>
        </div>
      </Dialog>
      <ReportDialog open={reporting} onClose={() => setReporting(false)} subject={{ type: 'course', id: course.id, label: course.title }} />
    </div>
  )
}
