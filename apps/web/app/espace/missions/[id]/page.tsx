import type { Metadata } from 'next'
import Link from 'next/link'
import { notFound } from 'next/navigation'
import { AlertTriangle, ExternalLink, Eye, FileSignature, MapPin, Wifi } from 'lucide-react'
import { PageHeader } from '@/components/espace/page-header'
import { BackLink, linkButton, primaryButton, Section } from '@/components/espace/ui'
import { InviteByEdlId, InviteSuggested, MissionAttachments, MissionStatusActions } from '@/components/services/espace/mission-actions'
import { QuotesCompare } from '@/components/services/espace/quotes-compare'
import { ProviderCard } from '@/components/services/provider-card'
import { Alert } from '@/components/ui/alert'
import { Badge } from '@/components/ui/badge'
import { formatDate } from '@/lib/format'
import { budgetLabel, MISSION_TONES } from '@/lib/services'
import { serverData } from '@/lib/server/api'
import { getManagedMission } from '@/lib/server/services'
import { getFeatures } from '@/lib/server/session'
import type { ProviderCard as Provider, Quote } from '@/lib/types/services'

type Props = { params: Promise<{ id: string }> }

export async function generateMetadata({ params }: Props): Promise<Metadata> {
  const mission = await getManagedMission((await params).id)
  return { title: mission?.title ?? 'Mission' }
}

export default async function ManageMissionPage({ params }: Props) {
  const { id } = await params
  const [mission, features] = await Promise.all([getManagedMission(id), getFeatures()])
  if (!mission) notFound()

  const searching = ['draft', 'open', 'closed'].includes(mission.status)
  const [quotes, suggested] = await Promise.all([
    serverData<Quote[]>(`/manage/missions/${mission.id}/quotes`),
    searching && features.service_matching ? serverData<Provider[]>(`/manage/missions/${mission.id}/suggested-providers`) : Promise.resolve(null),
  ])

  return (
    <>
      <div className="mb-5"><BackLink href="/espace/missions">Mes missions</BackLink></div>
      <PageHeader
        eyebrow={`MISSION · ${mission.reference}`}
        title={mission.title}
        description={<span className="flex flex-wrap items-center gap-2"><Badge tone={MISSION_TONES[mission.status]}>{mission.status_label}</Badge>{mission.organization && <span>Pour {mission.organization.name}</span>}{mission.visibility === 'invited' && <Badge tone="primary">Sur invitation</Badge>}</span>}
        actions={mission.status !== 'draft' && mission.status !== 'suspended' ? <Link href={`/services/missions/${mission.id}`} className={linkButton}><ExternalLink size={16} />Page publique</Link> : undefined}
      />

      {mission.status === 'suspended' && <Alert tone="error" className="mb-5">Mission suspendue par la modération{mission.moderation_reason ? ` : ${mission.moderation_reason}` : '.'} Elle n’apparaît plus dans la recherche.</Alert>}
      {mission.status === 'cancelled' && <Alert tone="info" className="mb-5">Mission annulée{mission.cancel_reason ? ` : ${mission.cancel_reason}` : '.'}</Alert>}
      {mission.contract && (
        <section className="mb-5 flex flex-wrap items-center gap-4 rounded-xl border border-primary/30 bg-secondary p-5">
          <FileSignature className="text-primary" />
          <div className="min-w-0 flex-1">
            <p className="font-bold">Contrat {mission.contract.reference}</p>
            <p className="text-sm text-muted-foreground">{mission.contract.status_label}</p>
          </div>
          <Link href={`/espace/contrats/${mission.contract.id}`} className={primaryButton}>Ouvrir le contrat</Link>
        </section>
      )}

      <div className="grid grid-cols-1 items-start gap-5 xl:grid-cols-[2fr_1fr]">
        <div className="space-y-5">
          {searching && <MissionStatusActions mission={mission} />}
          <Section title="Devis reçus" description={mission.status === 'open' ? 'Comparez prix, délais, jalons, garanties et réputation. Acceptez un devis pour signer le contrat.' : undefined}>
            <QuotesCompare mission={mission} quotes={quotes ?? []} />
          </Section>
          {searching && suggested && (
            <Section title="Prestataires suggérés" description="Correspondance expliquée : domaine, compétences, zone, réputation, disponibilité. Invitez-les à proposer un devis.">
              {suggested.length ? (
                <div className="mt-5 grid grid-cols-1 gap-4 lg:grid-cols-2">
                  {suggested.map((provider) => <ProviderCard key={provider.edl_id} provider={provider} action={<InviteSuggested missionId={mission.id} edlId={provider.edl_id} />} />)}
                </div>
              ) : <p className="mt-4 text-sm text-muted-foreground">Aucun prestataire ne correspond encore à ce domaine. Invitez-en un par son identifiant ci-dessous.</p>}
            </Section>
          )}
        </div>

        <div className="space-y-5">
          <Section title="Résumé">
            <ul className="mt-4 space-y-2.5 text-sm">
              <li className="font-bold">{budgetLabel(mission.budget)}</li>
              <li className="flex items-start gap-2">{mission.workplace === 'remote' ? <Wifi size={16} className="mt-0.5 text-primary" /> : <MapPin size={16} className="mt-0.5 text-primary" />}<span>{mission.workplace === 'remote' ? 'À distance' : [mission.address, mission.quartier, mission.location].filter(Boolean).join(', ') || 'Lieu à préciser'}</span></li>
              {mission.starts_on && <li>Début souhaité : {formatDate(mission.starts_on)}</li>}
              {mission.deadline_on && <li>Fin souhaitée : {formatDate(mission.deadline_on)}</li>}
              {mission.quotes_until && <li>Devis jusqu’au {formatDate(mission.quotes_until)}</li>}
              <li className="flex items-center gap-2 text-muted-foreground"><Eye size={15} />{mission.views_count} vue{mission.views_count > 1 ? 's' : ''}</li>
            </ul>
            {mission.status === 'draft' && <p className="mt-4 flex items-start gap-2 rounded-lg bg-amber-50 p-3 text-xs text-amber-900 dark:bg-amber-500/10 dark:text-amber-200"><AlertTriangle size={14} className="mt-0.5 shrink-0" />Brouillon : publiez-le pour recevoir des devis.</p>}
          </Section>
          <Section title="Pièces jointes"><div className="mt-4"><MissionAttachments mission={mission} /></div></Section>
          {searching && (
            <Section title="Prestataires invités" description="Ils sont prévenus et peuvent répondre même si la mission est « sur invitation ».">
              <div className="mt-4 space-y-4">
                {mission.invitations.length > 0 && (
                  <ul className="space-y-2 text-sm">
                    {mission.invitations.map((invitation) => (
                      <li key={invitation.provider.edl_id} className="flex items-center justify-between gap-2">
                        <Link href={`/services/prestataires/${invitation.provider.edl_id}`} className="truncate font-semibold hover:text-primary">{invitation.provider.full_name}</Link>
                        <Badge tone={invitation.quoted ? 'success' : 'neutral'}>{invitation.quoted ? 'A répondu' : 'Invité'}</Badge>
                      </li>
                    ))}
                  </ul>
                )}
                <InviteByEdlId missionId={mission.id} />
              </div>
            </Section>
          )}
        </div>
      </div>
    </>
  )
}
