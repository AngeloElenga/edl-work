import type { Metadata } from 'next'
import Link from 'next/link'
import { notFound } from 'next/navigation'
import { AlertTriangle, CalendarDays, Hash, Mail, MapPin, Phone, QrCode, ShieldAlert, Wifi } from 'lucide-react'
import { Avatar } from '@/components/espace/avatar'
import { CheckInQr } from '@/components/espace/check-in-qr'
import { PageHeader } from '@/components/espace/page-header'
import { BackLink, linkButton, Section } from '@/components/espace/ui'
import { Stars } from '@/components/services/rating'
import { CancelContract, SignaturePanel } from '@/components/services/espace/contract-actions'
import { MessageThread } from '@/components/services/espace/message-thread'
import { Milestones } from '@/components/services/espace/milestones'
import { ReviewForm } from '@/components/services/espace/review-form'
import { Alert } from '@/components/ui/alert'
import { Badge } from '@/components/ui/badge'
import { formatDate, formatDateTime, formatMoney } from '@/lib/format'
import { CONTRACT_TONES } from '@/lib/services'
import { getContract } from '@/lib/server/services'
import { getFeatures } from '@/lib/server/session'
import type { PartyUser } from '@/lib/types/services'

type Props = { params: Promise<{ id: string }> }

export async function generateMetadata({ params }: Props): Promise<Metadata> {
  const contract = await getContract((await params).id)
  return { title: contract ? `Contrat ${contract.reference}` : 'Contrat' }
}

function PartyCard({ label, party, organization }: { label: string; party: PartyUser | null; organization?: string | null }) {
  if (!party) return null
  return (
    <div className="flex items-start gap-3">
      <Avatar name={party.full_name} url={party.avatar_url ?? null} className="size-11 rounded-full border-0 text-sm" />
      <div className="min-w-0 text-sm">
        <p className="text-xs font-bold text-muted-foreground">{label}</p>
        <p className="font-semibold">{party.full_name}{organization ? ` · ${organization}` : ''}</p>
        <p className="text-xs text-muted-foreground">{party.edl_id}</p>
        {party.phone && <a href={`tel:${party.phone}`} className="mt-1 flex items-center gap-1.5 text-primary"><Phone size={13} />{party.phone}</a>}
        {party.email && <a href={`mailto:${party.email}`} className="flex items-center gap-1.5 break-all text-primary"><Mail size={13} />{party.email}</a>}
      </div>
    </div>
  )
}

function Term({ title, text }: { title: string; text: string | null }) {
  if (!text) return null
  return <div><dt className="font-bold">{title}</dt><dd className="mt-1 whitespace-pre-line leading-6 text-muted-foreground">{text}</dd></div>
}

export default async function ContractPage({ params }: Props) {
  const { id } = await params
  const [contract, features] = await Promise.all([getContract(id), getFeatures()])
  if (!contract) notFound()

  const client = contract.role === 'client'
  const onSite = contract.mission.workplace !== 'remote'
  const total = contract.amount
  const subject = client ? 'provider' : 'client'

  return (
    <>
      <div className="mb-5"><BackLink href="/espace/contrats">Mes contrats</BackLink></div>
      <PageHeader
        eyebrow={`CONTRAT · ${contract.reference}`}
        title={contract.title}
        description={<span className="flex flex-wrap items-center gap-2"><Badge tone={CONTRACT_TONES[contract.status]}>{contract.status_label}</Badge><span>{client ? 'Vous êtes client' : 'Vous êtes prestataire'}</span></span>}
        actions={client ? <Link href={`/espace/missions/${contract.mission.id}`} className={linkButton}>Voir la mission</Link> : undefined}
      />

      {contract.status === 'pending_signature' && <div className="mb-5"><SignaturePanel contract={contract} /></div>}
      {contract.status === 'disputed' && contract.dispute && (
        <Alert tone="error" className="mb-5">Un litige est en cours ({contract.dispute.status_label}) : livraisons et validations sont suspendues. <Link href={`/espace/contrats/${contract.id}/litige`} className="font-semibold underline">Suivre le litige</Link></Alert>
      )}
      {contract.status === 'cancelled' && <Alert tone="info" className="mb-5">Contrat annulé le {formatDate(contract.cancelled_at)}{contract.cancel_reason ? ` : ${contract.cancel_reason}` : '.'}</Alert>}
      {contract.status === 'completed' && <Alert tone="success" className="mb-5">Contrat terminé le {formatDate(contract.completed_at)} : tous les jalons sont validés.</Alert>}

      <div className="grid grid-cols-1 items-start gap-5 xl:grid-cols-[2fr_1fr]">
        <div className="space-y-5">
          <Section title="Jalons" description={client ? 'Vérifiez chaque livraison, validez-la ou demandez des corrections motivées. Déclarez ensuite le règlement.' : 'Livrez chaque jalon avec un message, des fichiers ou des liens. Confirmez la réception de chaque règlement.'}>
            <div className="mt-4 grid grid-cols-1 gap-3 sm:grid-cols-3">
              <div className="rounded-lg bg-muted/60 p-3"><p className="text-xs text-muted-foreground">Prix total</p><p className="font-bold">{formatMoney(total, contract.currency)}</p></div>
              <div className="rounded-lg bg-muted/60 p-3"><p className="text-xs text-muted-foreground">Règlements déclarés</p><p className="font-bold">{formatMoney(contract.paid.declared, contract.currency)}</p></div>
              <div className="rounded-lg bg-muted/60 p-3"><p className="text-xs text-muted-foreground">Reçus (confirmés)</p><p className="font-bold">{formatMoney(contract.paid.confirmed, contract.currency)}</p></div>
            </div>
            <div className="mt-5"><Milestones contract={contract} /></div>
          </Section>

          <Section title="Messages" description="Échangez ici plutôt qu’ailleurs : les messages et les événements du contrat servent de preuve en cas de désaccord.">
            <div className="mt-4">
              <MessageThread loadUrl={`/contracts/${contract.id}/messages`} postUrl={`/contracts/${contract.id}/messages`} fileUrl={(message) => `/bff/contracts/${contract.id}/messages/${message.id}/file`}
                disabled={contract.status === 'cancelled' && contract.cancelled_at && Date.now() - new Date(contract.cancelled_at).getTime() > 30 * 86_400_000 ? 'Messagerie fermée : contrat annulé depuis plus de 30 jours.' : null} />
            </div>
          </Section>

          <Section title="Conditions du contrat" description={`Texte signé par les deux parties. Empreinte : ${contract.terms.hash.slice(0, 16)}…`}>
            <dl className="mt-4 space-y-4 text-sm">
              <Term title="Objet" text={contract.scope} />
              <Term title="Règlement" text={contract.terms.payment} />
              <Term title="Réception" text={contract.terms.acceptance} />
              <Term title="Garantie" text={contract.terms.warranty} />
              <Term title="Annulation" text={contract.terms.cancellation} />
              <Term title="Litige" text={contract.terms.dispute} />
            </dl>
          </Section>
        </div>

        <div className="space-y-5">
          <Section title="Parties">
            <div className="mt-4 space-y-4">
              <PartyCard label="CLIENT" party={contract.client} organization={contract.organization?.name} />
              <PartyCard label="PRESTATAIRE" party={contract.provider} />
            </div>
            <ul className="mt-5 space-y-2 border-t border-border pt-4 text-sm">
              <li className="flex items-center gap-2"><Hash size={15} className="text-primary" />Mission {contract.mission.reference}</li>
              <li className="flex items-start gap-2">{onSite ? <MapPin size={15} className="mt-0.5 text-primary" /> : <Wifi size={15} className="mt-0.5 text-primary" />}<span>{onSite ? [contract.mission.address, contract.mission.location].filter(Boolean).join(', ') || 'Lieu à préciser' : 'À distance'}</span></li>
              {contract.starts_on && <li className="flex items-center gap-2"><CalendarDays size={15} className="text-primary" />Du {formatDate(contract.starts_on)}{contract.due_on ? ` au ${formatDate(contract.due_on)}` : ''}</li>}
              {contract.mission.latitude !== null && contract.mission.longitude !== null && (
                <li><a href={`https://www.openstreetmap.org/?mlat=${contract.mission.latitude}&mlon=${contract.mission.longitude}#map=17/${contract.mission.latitude}/${contract.mission.longitude}`} target="_blank" rel="noopener noreferrer" className="font-semibold text-primary">Voir le lieu sur la carte</a></li>
              )}
            </ul>
            <p className="mt-4 text-xs text-muted-foreground">Signé par le client le {formatDateTime(contract.signatures.client_at)}{contract.signatures.provider_at ? `, par le prestataire le ${formatDateTime(contract.signatures.provider_at)}` : ''}.</p>
          </Section>

          {onSite && contract.status === 'active' && features.mission_qr_checkin && (
            <Section title="Pointage sur place" description={client ? 'Affichez ce QR quand le prestataire arrive : il le scanne pour enregistrer son arrivée.' : 'En arrivant, scannez le QR que le client affiche depuis ce contrat.'}>
              <div className="mt-4">
                {client ? <CheckInQr url={`/contracts/${contract.id}/qr`} /> : <Link href="/espace/prestations/pointage" className={linkButton}><QrCode size={16} />Scanner le QR du client</Link>}
              </div>
              {contract.check_ins.length > 0 && (
                <ul className="mt-4 space-y-1 border-t border-border pt-3 text-sm text-muted-foreground">
                  {contract.check_ins.map((checkIn) => <li key={checkIn.checked_in_at}>Arrivée le {formatDateTime(checkIn.checked_in_at)}{checkIn.distance_m !== null ? ` · à ~${checkIn.distance_m} m` : ''}</li>)}
                </ul>
              )}
            </Section>
          )}

          {(contract.review.mine || contract.review.theirs || contract.can.review) && (
            <Section title="Évaluations">
              <div className="mt-4 space-y-4 text-sm">
                {contract.can.review && <ReviewForm contractId={contract.id} subject={subject} />}
                {contract.review.mine && <div><p className="font-semibold">Votre avis</p><Stars value={contract.review.mine.rating} />{contract.review.mine.comment && <p className="mt-1 text-muted-foreground">{contract.review.mine.comment}</p>}{!contract.review.mine.published && <p className="mt-1 text-xs text-muted-foreground">En attente de publication.</p>}</div>}
                {contract.review.theirs && <div><p className="font-semibold">Avis de {client ? 'votre prestataire' : 'votre client'}</p><Stars value={contract.review.theirs.rating} />{contract.review.theirs.comment && <p className="mt-1 text-muted-foreground">{contract.review.theirs.comment}</p>}</div>}
              </div>
            </Section>
          )}

          <Section title="Un problème ?">
            <div className="mt-3 space-y-3 text-sm">
              {contract.dispute ? (
                <Link href={`/espace/contrats/${contract.id}/litige`} className="inline-flex items-center gap-2 font-semibold text-primary"><ShieldAlert size={16} />Litige {contract.dispute.reference} : {contract.dispute.status_label}</Link>
              ) : contract.disputes_count > 0 ? (
                <Link href={`/espace/contrats/${contract.id}/litige`} className="inline-flex items-center gap-2 font-semibold text-primary"><ShieldAlert size={16} />Voir le dernier litige</Link>
              ) : null}
              {contract.can.open_dispute && (
                <p>Parlez-en d’abord dans la messagerie. Si le désaccord persiste, <Link href={`/espace/contrats/${contract.id}/litige`} className="font-semibold text-primary">ouvrez un litige</Link> : l’équipe accompagne les échanges et rend une décision écrite.</p>
              )}
              {contract.can.cancel && <div className="border-t border-border pt-3"><CancelContract contractId={contract.id} /></div>}
              {!contract.can.open_dispute && !contract.dispute && !contract.can.cancel && <p className="flex items-start gap-2 text-muted-foreground"><AlertTriangle size={15} className="mt-0.5 shrink-0" />Aucune action possible sur ce contrat pour le moment.</p>}
            </div>
          </Section>
        </div>
      </div>
    </>
  )
}
