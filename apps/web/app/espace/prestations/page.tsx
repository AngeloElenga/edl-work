import type { Metadata } from 'next'
import Link from 'next/link'
import { redirect } from 'next/navigation'
import { Mailbox, Sparkles, UserRoundPen } from 'lucide-react'
import { EmptyState } from '@/components/common/empty-state'
import { PageHeader } from '@/components/espace/page-header'
import { linkButton, primaryButton, Section } from '@/components/espace/ui'
import { MissionCard } from '@/components/services/mission-card'
import { serverData } from '@/lib/server/api'
import { getCurrentUser, getFeatures } from '@/lib/server/session'
import type { MissionCard as Mission, ProviderProfile } from '@/lib/types/services'

export const metadata: Metadata = { title: 'Missions pour moi' }

export default async function ProviderHomePage() {
  const [user, features] = await Promise.all([getCurrentUser(), getFeatures()])
  if (!user || !features.services || user.staff_roles.length > 0) redirect('/espace')

  const profile = await serverData<ProviderProfile | null>('/me/provider-profile')
  if (!profile) {
    return (
      <div className="max-w-3xl">
        <PageHeader eyebrow="PRESTATIONS" title="Proposer mes services" description="Répondez aux missions de particuliers et d’organisations de toute la RDC." />
        <EmptyState icon={UserRoundPen} title="Créez d’abord votre profil de prestataire">
          Indiquez vos domaines, votre zone d’intervention et vos réalisations. Vous pourrez ensuite envoyer des devis et recevoir des invitations.
          <Link href="/espace/prestations/profil" className={`${primaryButton} mt-4`}>Créer mon profil</Link>
        </EmptyState>
      </div>
    )
  }

  const [suggestions, invitations] = await Promise.all([
    features.service_matching ? serverData<Mission[]>('/me/mission-suggestions') : Promise.resolve([] as Mission[]),
    serverData<Mission[]>('/me/mission-invitations'),
  ])

  return (
    <>
      <PageHeader
        eyebrow="PRESTATIONS"
        title="Missions pour moi"
        description="Les invitations des clients et les missions ouvertes qui correspondent à vos domaines et à vos compétences."
        actions={<div className="flex flex-wrap gap-2"><Link href="/services/missions" className={linkButton}>Toutes les missions</Link><Link href="/espace/prestations/devis" className={primaryButton}>Mes devis</Link></div>}
      />
      {profile.availability === 'unavailable' && (
        <p className="mb-5 rounded-lg bg-amber-50 p-3 text-sm text-amber-900 dark:bg-amber-500/10 dark:text-amber-200">Vous êtes indiqué « Indisponible » : les clients vous voient moins dans les suggestions. <Link href="/espace/prestations/profil" className="font-semibold underline">Changer</Link></p>
      )}
      <div className="space-y-6">
        <Section title="Invitations" description="Ces clients vous ont choisi pour proposer un devis.">
          {invitations?.length ? (
            <div className="mt-5 grid grid-cols-1 gap-4 md:grid-cols-2 xl:grid-cols-3">{invitations.map((mission) => <MissionCard key={mission.id} mission={mission} />)}</div>
          ) : (
            <p className="mt-4 flex items-center gap-2 text-sm text-muted-foreground"><Mailbox size={16} />Aucune invitation en attente.</p>
          )}
        </Section>
        {features.service_matching && (
          <Section title="Missions suggérées" description="Correspondance calculée à partir de vos domaines, compétences, zone, réputation et disponibilité.">
            {suggestions?.length ? (
              <div className="mt-5 grid grid-cols-1 gap-4 md:grid-cols-2 xl:grid-cols-3">{suggestions.map((mission) => <MissionCard key={mission.id} mission={mission} />)}</div>
            ) : (
              <p className="mt-4 flex items-center gap-2 text-sm text-muted-foreground"><Sparkles size={16} />Aucune mission ouverte ne correspond pour le moment. Ajoutez des domaines ou des compétences pour en voir davantage.</p>
            )}
          </Section>
        )}
      </div>
    </>
  )
}
