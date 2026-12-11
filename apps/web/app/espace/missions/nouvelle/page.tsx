import type { Metadata } from 'next'
import { redirect } from 'next/navigation'
import { PageHeader } from '@/components/espace/page-header'
import { MissionForm } from '@/components/services/espace/mission-form'
import { Alert } from '@/components/ui/alert'
import { roleAtLeast } from '@/lib/organizations'
import { serverData } from '@/lib/server/api'
import { getServiceCategories } from '@/lib/server/services'
import { getCurrentUser, getFeatures } from '@/lib/server/session'
import type { City } from '@/lib/types/jobs'
import type { MyOrganization } from '@/lib/types/user'

export const metadata: Metadata = { title: 'Publier une mission' }

export default async function NewMissionPage() {
  const [user, features] = await Promise.all([getCurrentUser(), getFeatures()])
  if (!user?.capabilities.hire_services || !features.services) redirect('/espace')

  const [categories, cities, organizations] = await Promise.all([
    getServiceCategories(),
    serverData<City[]>('/geo/cities', { auth: false, revalidate: 3600 }),
    serverData<MyOrganization[]>('/me/organizations'),
  ])
  const managed = (organizations ?? []).filter((organization) => roleAtLeast(organization.my_role, 'recruiter'))
  const verified = user.phone_verified || user.email_verified

  return (
    <div className="max-w-4xl">
      <PageHeader eyebrow="SERVICES" title="Publier une mission" description="Décrivez votre besoin : la mission est enregistrée en brouillon, vous la relisez puis la publiez pour recevoir des devis." />
      {!verified && <Alert tone="warning" className="mb-5">Vérifiez votre téléphone ou votre e-mail dans Paramètres avant de publier : les prestataires se déplacent et engagent du temps.</Alert>}
      <MissionForm categories={categories ?? []} cities={cities ?? []} organizations={managed.map(({ id, name }) => ({ id, name }))} aiEnabled={Boolean(features.ai_mission_writing)} />
    </div>
  )
}
