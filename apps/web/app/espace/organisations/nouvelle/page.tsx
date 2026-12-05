import type { Metadata } from 'next'
import { PageHeader } from '@/components/espace/page-header'
import { OrganizationForm } from '@/components/organizations/organization-form'
import { serverData } from '@/lib/server/api'
import { getCurrentUser } from '@/lib/server/session'
import type { City } from '@/lib/types/jobs'

export const metadata: Metadata = { title: 'Créer mon organisation' }

export default async function NewOrganizationPage({ searchParams }: { searchParams: Promise<{ type?: string }> }) {
  const [cities, user, { type }] = await Promise.all([serverData<City[]>('/geo/cities', { auth: false, revalidate: 3600 }), getCurrentUser(), searchParams])
  const training = type === 'training_organization'

  return (
    <div className="max-w-3xl">
      <PageHeader
        eyebrow={training ? 'FORMATION' : 'ORGANISATION'}
        title={training ? 'Créer mon organisme de formation' : 'Créer mon organisation'}
        description={training
          ? 'Vous en devenez le gestionnaire : vous pourrez créer des formations, programmer des séances et inviter d’autres formateurs.'
          : 'Vous en devenez le gestionnaire du compte : vous pourrez publier des offres et inviter votre équipe. Une organisation vérifiée inspire davantage confiance.'}
      />
      <OrganizationForm cities={cities ?? []} defaultType={type} seeksJobs={user?.capabilities.seek_jobs ?? false} />
    </div>
  )
}
