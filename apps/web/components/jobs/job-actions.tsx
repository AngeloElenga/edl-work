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

  // Les comptes de l'équipe d'administration ne postulent pas (règle appliquée aussi par Laravel).
  if (user.staff_roles.length > 0) {
    return <p className="rounded-lg bg-muted p-3 text-sm text-muted-foreground">Compte d’administration : la candidature se fait avec un compte personnel.</p>
  }

  const toggleSave = () => run(async () => {
    if (saved) await api.delete(`/jobs/${job.id}/save`)
    else await api.post(`/jobs/${job.id}/save`)
    setSaved(!saved)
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
