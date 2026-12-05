'use client'

import * as React from 'react'
import Link from 'next/link'
import { useRouter } from 'next/navigation'
import { Bookmark, BookmarkCheck, CheckCircle2, Flag, Send } from 'lucide-react'
import { ReportDialog } from '@/components/common/report-dialog'
import { useSession } from '@/components/providers/session-provider'
import { Button, buttonVariants } from '@/components/ui/button'
import { useAction } from '@/hooks/use-action'
import { api } from '@/lib/api/client'
import type { Job } from '@/lib/types/jobs'
import { ApplyDialog } from './apply-dialog'
import { toast } from '@/lib/toast'

export function JobActions({ job }: { job: Job }) {
  const { user } = useSession()
  const router = useRouter()
  const [saved, setSaved] = React.useState(Boolean(job.saved))
  const [applying, setApplying] = React.useState(false)
  const [reporting, setReporting] = React.useState(false)
  const { pending, error, run } = useAction()

  if (!user) {
    const login = `/connexion?redirect=${encodeURIComponent(`/emplois/${job.slug}`)}`
    return (
      <div className="space-y-2">
        <Link href={login} className={buttonVariants({ size: 'xl', className: 'w-full' })}><Send className="size-4" aria-hidden />Se connecter pour postuler</Link>
        <p className="text-center text-sm text-muted-foreground">Pas de compte ? <Link href="/inscription" className="font-semibold text-primary hover:underline">Inscription gratuite</Link></p>
      </div>
    )
  }

  // Comptes qui ne postulent pas ici (règles appliquées aussi par Laravel) : l'offre reste lisible.
  const blocked = user.staff_roles.length > 0 ? 'staff_account' : job.apply_blocked ?? (user.capabilities.recruit ? 'recruiter_account' : null)
  if (blocked) {
    return (
      <p className="rounded-lg bg-muted p-3 text-sm leading-6 text-muted-foreground">
        {blocked === 'staff_account' && 'Compte d’administration : la candidature se fait avec un compte personnel.'}
        {blocked === 'own_organization' && 'Cette offre est publiée par votre organisation : ses membres ne peuvent pas y postuler.'}
        {blocked === 'recruiter_account' && 'Votre compte recrute pour une organisation : il ne postule pas aux offres. Pour chercher un emploi, transférez ou quittez d’abord ce rôle.'}
      </p>
    )
  }

  const toggleSave = () => run(async () => {
    if (saved) await api.delete(`/jobs/${job.id}/save`)
    else await api.post(`/jobs/${job.id}/save`)
    setSaved(!saved)
    toast.success(saved ? 'Offre retirée de vos emplois enregistrés.' : 'Offre enregistrée dans « Emplois enregistrés ».')
    router.refresh()
  })

  return (
    <div className="space-y-2">
      {job.applied ? (
        <Link href="/espace/emploi/candidatures" className={buttonVariants({ variant: 'secondary', size: 'xl', className: 'w-full' })}>
          <CheckCircle2 className="size-4" aria-hidden /> Vous avez postulé — suivre
        </Link>
      ) : (
        <Button size="xl" className="w-full" onClick={() => setApplying(true)}><Send className="size-4" aria-hidden />Postuler</Button>
      )}
      <Button variant="outline" size="xl" className="w-full" onClick={toggleSave} disabled={pending} aria-pressed={saved}>
        {saved ? <BookmarkCheck className="size-4 text-primary" aria-hidden /> : <Bookmark className="size-4" aria-hidden />}
        {saved ? 'Offre sauvegardée' : 'Sauvegarder'}
      </Button>
      {error && <p role="alert" className="text-sm text-destructive">{error.message}</p>}
      <button type="button" onClick={() => setReporting(true)} className="mx-auto flex items-center gap-1.5 pt-2 text-xs text-muted-foreground hover:text-destructive">
        <Flag className="size-3.5" aria-hidden /> Signaler cette offre
      </button>
      <ApplyDialog job={job} open={applying} onClose={() => setApplying(false)} />
      <ReportDialog open={reporting} onClose={() => setReporting(false)} subject={{ type: 'job', id: job.id, label: job.title }} />
    </div>
  )
}
