import type { Metadata } from 'next'
import { notFound } from 'next/navigation'
import { BackLink } from '@/components/espace/ui'
import { JobForm } from '@/components/recruitment/job-form'
import { roleAtLeast } from '@/lib/organizations'
import { serverData } from '@/lib/server/api'
import { getManagedOrganization } from '@/lib/server/organization'
import type { Commune, JobCategory } from '@/lib/types/jobs'

export const metadata: Metadata = { title: 'Nouvelle offre' }

export default async function NewJobPage({ params }: { params: Promise<{ id: string }> }) {
  const organization = (await getManagedOrganization((await params).id))!
  if (!roleAtLeast(organization.my_role, 'recruiter')) notFound()
  const [categories, communes] = await Promise.all([
    serverData<JobCategory[]>('/job-categories', { auth: false, revalidate: 3600 }),
    serverData<Commune[]>('/geo/communes', { auth: false, revalidate: 86400 }),
  ])

  return (
    <div className="max-w-3xl">
      <BackLink href={`/espace/organisations/${organization.id}/offres`}>Retour aux offres</BackLink>
      <h2 className="mt-5 text-xl font-bold">Nouvelle offre</h2>
      <p className="mb-5 mt-1 text-sm text-muted-foreground">L’offre est d’abord enregistrée en brouillon : vous la publiez quand elle est prête.</p>
      <JobForm organizationId={organization.id} categories={categories ?? []} communes={communes ?? []} />
    </div>
  )
}
