import type { Metadata } from 'next'
import { PageHeader } from '@/components/espace/page-header'
import { OrganizationForm } from '@/components/organizations/organization-form'
import { serverData } from '@/lib/server/api'
import type { Commune } from '@/lib/types/jobs'

export const metadata: Metadata = { title: 'Créer mon entreprise' }

export default async function NewOrganizationPage() {
  const communes = await serverData<Commune[]>('/geo/communes', { auth: false, revalidate: 86400 })

  return (
    <div className="max-w-3xl">
      <PageHeader eyebrow="RECRUTEMENT" title="Créer mon entreprise" description="Vous en devenez le propriétaire : vous pourrez publier des offres et inviter votre équipe. Une entreprise vérifiée inspire davantage confiance aux candidats." />
      <OrganizationForm communes={communes ?? []} />
    </div>
  )
}
