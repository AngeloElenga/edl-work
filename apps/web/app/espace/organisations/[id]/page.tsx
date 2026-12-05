import type { Metadata } from 'next'
import Link from 'next/link'
import { ArrowRight, BadgeCheck, Clock3, ExternalLink, ShieldAlert, UsersRound } from 'lucide-react'
import { Section } from '@/components/espace/ui'
import { roleAtLeast } from '@/lib/organizations'
import { getManagedOrganization } from '@/lib/server/organization'

export const metadata: Metadata = { title: 'Mon organisation' }

const VERIFICATION_ICON = { unverified: ShieldAlert, pending: Clock3, verified: BadgeCheck, rejected: ShieldAlert }

export default async function OrganizationOverviewPage({ params }: { params: Promise<{ id: string }> }) {
  const organization = (await getManagedOrganization((await params).id))!
  const base = `/espace/organisations/${organization.id}`
  const admin = roleAtLeast(organization.my_role, 'admin')
  const VerificationIcon = VERIFICATION_ICON[organization.verification.status]

  return (
    <div className="grid grid-cols-1 items-start gap-5 xl:grid-cols-[minmax(0,1.65fr)_minmax(280px,1fr)]">
      <div className="flex flex-col gap-5">
        <Section title="Vérification" href={admin ? `${base}/verification` : undefined} link="Gérer">
          <div className="mt-4 flex items-start gap-3">
            <span className="flex size-10 shrink-0 items-center justify-center rounded-lg bg-secondary text-primary"><VerificationIcon size={19} /></span>
            <div className="text-sm">
              <p className="font-semibold">{organization.verification.status_label}</p>
              <p className="mt-1 leading-6 text-muted-foreground">
                {organization.verification.status === 'verified' && (organization.verification_badge ?? 'Badge de vérification affiché sur vos offres.')}
                {organization.verification.status === 'pending' && 'Notre équipe examine vos justificatifs. Vous serez prévenu.'}
                {organization.verification.status === 'unverified' && 'Ajoutez vos justificatifs pour obtenir le badge : les candidats font davantage confiance aux organisations vérifiées.'}
                {organization.verification.status === 'rejected' && (organization.verification.note ?? 'Consultez le motif et envoyez de nouveaux justificatifs.')}
              </p>
            </div>
          </div>
        </Section>
        <Section title="Présentation" href={admin ? `${base}/profil` : undefined} link="Modifier">
          <p className="mt-3 whitespace-pre-line text-sm leading-7 text-muted-foreground">{organization.description ?? 'Aucune présentation pour l’instant.'}</p>
        </Section>
      </div>
      <div className="flex flex-col gap-5">
        <Section title="Équipe" href={`${base}/equipe`}>
          <p className="mt-4 flex items-center gap-3 text-sm text-muted-foreground"><UsersRound size={17} />{organization.members_count} membre{organization.members_count > 1 ? 's' : ''}</p>
        </Section>
        <Section title="Fiche publique">
          <p className="mt-3 text-sm leading-6 text-muted-foreground">Ce que voient les candidats : présentation, coordonnées et offres ouvertes. Les identifiants légaux ne sont jamais publiés.</p>
          <Link href={`/entreprises/${organization.slug}`} className="mt-4 inline-flex items-center gap-2 text-sm font-semibold text-primary">Voir la fiche <ExternalLink size={14} /></Link>
        </Section>
        {roleAtLeast(organization.my_role, 'recruiter') && (
          <Link href={`${base}/offres/nouvelle`} className="inline-flex items-center gap-2 text-sm font-semibold text-primary">Publier une nouvelle offre <ArrowRight size={14} /></Link>
        )}
      </div>
    </div>
  )
}
