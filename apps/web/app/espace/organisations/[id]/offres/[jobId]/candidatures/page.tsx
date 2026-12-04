import type { Metadata } from 'next'
import Link from 'next/link'
import { notFound } from 'next/navigation'
import { BackLink } from '@/components/espace/ui'
import { CandidateBoard } from '@/components/recruitment/candidate-board'
import { JobStatusBadge } from '@/components/recruitment/job-status-badge'
import { Alert } from '@/components/ui/alert'
import { serverApi } from '@/lib/server/api'
import { getManagedOrganization } from '@/lib/server/organization'
import { getManagedJob } from '@/lib/server/recruitment'
import type { Paginated } from '@/lib/types/api'
import type { ReviewedApplication } from '@/lib/types/recruitment'

export const metadata: Metadata = { title: 'Candidatures' }

export default async function JobApplicationsPage({ params }: { params: Promise<{ id: string; jobId: string }> }) {
  const { id, jobId } = await params
  const [organization, job, results] = await Promise.all([
    getManagedOrganization(id),
    getManagedJob(jobId),
    serverApi<Paginated<ReviewedApplication>>(`/manage/jobs/${encodeURIComponent(jobId)}/applications`),
  ])
  if (!organization || !job) notFound()

  return (
    <>
      <BackLink href={`/espace/organisations/${organization.id}/offres/${job.id}`}>Retour à l’offre</BackLink>
      <div className="mb-5 mt-5 flex flex-wrap items-center gap-3">
        <h2 className="text-xl font-bold">Candidatures · {job.title}</h2>
        <JobStatusBadge status={job.status} label={job.status_label} />
      </div>
      {!results && <Alert tone="error">Les candidatures ne peuvent pas être chargées pour le moment.</Alert>}
      {results && results.data.length === 0 && (
        <div className="rounded-xl border border-border bg-card p-10 text-center">
          <p className="font-semibold">Aucune candidature pour l’instant.</p>
          {job.status === 'draft' && <Link href={`/espace/organisations/${organization.id}/offres/${job.id}`} className="mt-3 inline-block text-sm font-semibold text-primary">Publier l’offre pour recevoir des candidatures</Link>}
        </div>
      )}
      {results && results.data.length > 0 && <CandidateBoard organizationId={organization.id} applications={results.data} />}
      {results && results.meta.total > results.data.length && <p className="mt-3 text-sm text-muted-foreground">Affichage des {results.data.length} premières candidatures sur {results.meta.total}.</p>}
    </>
  )
}
