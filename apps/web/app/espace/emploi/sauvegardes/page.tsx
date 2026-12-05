import type { Metadata } from 'next'
import Link from 'next/link'
import { Bookmark } from 'lucide-react'
import { EmptyState } from '@/components/common/empty-state'
import { PageHeader } from '@/components/espace/page-header'
import { JobCard } from '@/components/jobs/job-card'
import { Alert } from '@/components/ui/alert'
import { serverData } from '@/lib/server/api'
import type { Job } from '@/lib/types/jobs'

export const metadata: Metadata = { title: 'Offres sauvegardées' }

export default async function SavedJobsPage() {
  const jobs = await serverData<Job[]>('/me/saved-jobs')

  return (
    <>
      <PageHeader eyebrow="EMPLOI" title="Emplois enregistrés" description="Les offres que vous gardez sous la main pour postuler plus tard." />
      {!jobs && <Alert tone="error">Vos offres sauvegardées ne peuvent pas être chargées pour le moment.</Alert>}
      {jobs && jobs.length === 0 && (
        <EmptyState icon={Bookmark} title="Aucune offre sauvegardée">
          Sur une offre, utilisez « Sauvegarder » pour la retrouver ici. <Link href="/emplois" className="font-semibold text-primary hover:underline">Voir les offres</Link>
        </EmptyState>
      )}
      <div className="grid grid-cols-1 gap-4 md:grid-cols-2 xl:grid-cols-3">{jobs?.map((job) => <JobCard key={job.id} job={job} />)}</div>
    </>
  )
}
