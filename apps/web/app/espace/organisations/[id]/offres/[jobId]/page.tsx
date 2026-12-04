import type { Metadata } from 'next'
import { notFound } from 'next/navigation'
import { BackLink } from '@/components/espace/ui'
import { JobActionsPanel } from '@/components/recruitment/job-actions-panel'
import { JobForm } from '@/components/recruitment/job-form'
import { serverData } from '@/lib/server/api'
import { getManagedOrganization } from '@/lib/server/organization'
import { getManagedJob } from '@/lib/server/recruitment'
import type { Commune, JobCategory } from '@/lib/types/jobs'

export const metadata: Metadata = { title: 'Offre' }

export default async function JobPage({ params }: { params: Promise<{ id: string; jobId: string }> }) {
  const { id, jobId } = await params
  const [organization, job, categories, communes] = await Promise.all([
    getManagedOrganization(id),
    getManagedJob(jobId),
    serverData<JobCategory[]>('/job-categories', { auth: false, revalidate: 3600 }),
    serverData<Commune[]>('/geo/communes', { auth: false, revalidate: 86400 }),
  ])
  if (!organization || !job) notFound()

  return (
    <>
      <BackLink href={`/espace/organisations/${organization.id}/offres`}>Retour aux offres</BackLink>
      <h2 className="mt-5 text-xl font-bold">{job.title}</h2>
      <div className="mt-5 grid items-start gap-5 xl:grid-cols-[minmax(0,1fr)_300px]">
        <div className="order-2 xl:order-1"><JobForm organizationId={organization.id} job={job} categories={categories ?? []} communes={communes ?? []} /></div>
        <div className="order-1 xl:sticky xl:top-6 xl:order-2"><JobActionsPanel organizationId={organization.id} job={job} /></div>
      </div>
    </>
  )
}
