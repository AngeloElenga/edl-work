'use client'

import { useSession } from '@/components/providers/session-provider'
import { ReasonAction } from './reason-action'

/** Sur la page d'une offre : outil de modération réservé à l'équipe. */
export function JobModeration({ jobId }: { jobId: string }) {
  const { can } = useSession()
  if (!can('jobs.moderate')) return null

  return (
    <div className="mt-4 rounded-lg border border-dashed border-destructive/40 p-3">
      <p className="mb-2 text-xs font-semibold text-muted-foreground">Modération</p>
      <ReasonAction label="Suspendre l’offre" title="Suspendre l’offre" description="Elle n’est plus visible ; l’organisation voit le motif." endpoint={`/admin/jobs/${jobId}/suspend`} tone="danger" className="w-full" />
    </div>
  )
}
