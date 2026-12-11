import type { Metadata } from 'next'
import Link from 'next/link'
import { redirect } from 'next/navigation'
import { ExternalLink } from 'lucide-react'
import { PageHeader } from '@/components/espace/page-header'
import { linkButton } from '@/components/espace/ui'
import { PortfolioManager } from '@/components/services/espace/portfolio-manager'
import { ProviderProfileForm } from '@/components/services/espace/provider-profile-form'
import { serverData } from '@/lib/server/api'
import { getServiceCategories } from '@/lib/server/services'
import { getCurrentUser, getFeatures } from '@/lib/server/session'
import type { City } from '@/lib/types/jobs'
import type { ProviderProfile } from '@/lib/types/services'

export const metadata: Metadata = { title: 'Mon profil de prestataire' }

export default async function ProviderProfilePage() {
  const [user, features] = await Promise.all([getCurrentUser(), getFeatures()])
  if (!user || !features.services || user.staff_roles.length > 0) redirect('/espace')

  const [profile, categories, cities] = await Promise.all([
    serverData<ProviderProfile | null>('/me/provider-profile'),
    getServiceCategories(),
    serverData<City[]>('/geo/cities', { auth: false, revalidate: 3600 }),
  ])

  return (
    <div className="max-w-4xl">
      <PageHeader
        eyebrow="PRESTATIONS"
        title={profile ? 'Mon profil de prestataire' : 'Proposer mes services'}
        description={profile
          ? 'Ce que les clients voient avant de vous inviter ou de choisir votre devis.'
          : 'Créez votre profil pour répondre aux missions publiées par des particuliers et des organisations de toute la RDC.'}
        actions={profile ? <Link href={`/services/prestataires/${user.edl_id}`} className={linkButton}><ExternalLink size={16} />Voir ma page publique</Link> : undefined}
      />
      <div className="space-y-5">
        <ProviderProfileForm profile={profile} categories={categories ?? []} cities={cities ?? []} />
        {profile && <PortfolioManager items={profile.portfolio} />}
      </div>
    </div>
  )
}
