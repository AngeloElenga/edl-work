import type { Metadata } from 'next'
import Link from 'next/link'
import { notFound } from 'next/navigation'
import { Avatar } from '@/components/espace/avatar'
import { BackLink } from '@/components/espace/ui'
import { MatchCard } from '@/components/jobs/match-card'
import { Alert } from '@/components/ui/alert'
import { serverData } from '@/lib/server/api'
import { getManagedOrganization } from '@/lib/server/organization'
import { getManagedJob } from '@/lib/server/recruitment'
import { getFeatures } from '@/lib/server/session'
import type { Match } from '@/lib/types/jobs'
import { placeLabel } from '@/lib/geo'

export const metadata: Metadata = { title: 'Candidats suggérés' }

type Suggestion = {
  candidate: { edl_id: string; full_name: string; headline: string | null; avatar_url: string | null; commune: string | null; availability: string | null; skills: string[] }
  match: Match
}

export default async function SuggestedCandidatesPage({ params }: { params: Promise<{ id: string; jobId: string }> }) {
  const { id, jobId } = await params
  const [organization, job, features] = await Promise.all([getManagedOrganization(id), getManagedJob(jobId), getFeatures()])
  if (!organization || !job) notFound()
  const suggestions = features.ai_matching ? await serverData<Suggestion[]>(`/manage/jobs/${encodeURIComponent(jobId)}/suggested-candidates`) : null

  return (
    <>
      <BackLink href={`/espace/organisations/${organization.id}/offres/${job.id}`}>Retour à l’offre</BackLink>
      <h2 className="mt-5 text-xl font-bold">Candidats suggérés · {job.title}</h2>
      <p className="mb-5 mt-1 max-w-2xl text-sm text-muted-foreground">Personnes qui ont accepté d’être proposées aux recruteurs et dont le profil correspond à l’offre. Contactez-les depuis leur profil : elles restent libres de postuler.</p>
      {!features.ai_matching && <Alert tone="info">Les suggestions de candidats ne sont pas encore ouvertes sur la plateforme.</Alert>}
      {features.ai_matching && !suggestions && <Alert tone="error">Les suggestions ne peuvent pas être chargées pour le moment.</Alert>}
      {suggestions?.length === 0 && <p className="rounded-xl border border-border bg-card p-8 text-center text-sm text-muted-foreground">Aucun profil à suggérer pour l’instant.</p>}
      <div className="grid grid-cols-1 gap-5 xl:grid-cols-2">
        {suggestions?.map(({ candidate, match }) => (
          <div key={candidate.edl_id} className="flex flex-col gap-3">
            <Link href={`/profils/${candidate.edl_id}`} target="_blank" className="flex items-center gap-3 rounded-xl border border-border bg-card p-4 hover:bg-muted/60">
              <Avatar name={candidate.full_name} url={candidate.avatar_url} className="size-12 rounded-full border-0 text-sm" />
              <span className="min-w-0 flex-1">
                <span className="block font-bold">{candidate.full_name}</span>
                <span className="block truncate text-sm text-muted-foreground">{[candidate.headline, placeLabel(candidate), candidate.availability].filter(Boolean).join(' · ')}</span>
              </span>
            </Link>
            <MatchCard match={match} title="Correspondance" />
          </div>
        ))}
      </div>
    </>
  )
}
