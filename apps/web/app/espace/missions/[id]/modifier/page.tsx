import type { Metadata } from 'next'
import { notFound } from 'next/navigation'
import { PageHeader } from '@/components/espace/page-header'
import { BackLink } from '@/components/espace/ui'
import { MissionForm } from '@/components/services/espace/mission-form'
import { Alert } from '@/components/ui/alert'
import { serverData } from '@/lib/server/api'
import { getManagedMission, getServiceCategories } from '@/lib/server/services'
import { getFeatures } from '@/lib/server/session'
import type { City } from '@/lib/types/jobs'

export const metadata: Metadata = { title: 'Modifier la mission' }

export default async function EditMissionPage({ params }: { params: Promise<{ id: string }> }) {
  const { id } = await params
  const [mission, features, categories, cities] = await Promise.all([
    getManagedMission(id),
    getFeatures(),
    getServiceCategories(),
    serverData<City[]>('/geo/cities', { auth: false, revalidate: 3600 }),
  ])
  if (!mission) notFound()

  return (
    <div className="max-w-4xl">
      <div className="mb-5"><BackLink href={`/espace/missions/${mission.id}`}>Retour à la mission</BackLink></div>
      <PageHeader eyebrow={`MISSION · ${mission.reference}`} title="Modifier la mission" />
      {['draft', 'open', 'closed'].includes(mission.status)
        ? <MissionForm mission={mission} categories={categories ?? []} cities={cities ?? []} organizations={[]} aiEnabled={Boolean(features.ai_mission_writing)} />
        : <Alert tone="info">Une mission attribuée, terminée ou annulée ne se modifie plus.</Alert>}
    </div>
  )
}
