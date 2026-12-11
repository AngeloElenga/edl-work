import type { Metadata } from 'next'
import Link from 'next/link'
import { notFound } from 'next/navigation'
import { ArrowLeft, BadgeCheck, CalendarClock, CalendarDays, Clock, FileText, Hash, MapPin, MessageSquareText, Wifi, Zap } from 'lucide-react'
import { OrganizationLogo } from '@/components/jobs/organization-logo'
import { Avatar } from '@/components/espace/avatar'
import { primaryButton } from '@/components/espace/ui'
import { CategoryIcon } from '@/components/services/category-icon'
import { Rating } from '@/components/services/rating'
import { ReportMission } from '@/components/services/report-mission'
import { Alert } from '@/components/ui/alert'
import { Badge } from '@/components/ui/badge'
import { formatDate } from '@/lib/format'
import { budgetLabel, MISSION_TONES, QUOTE_BLOCKED_MESSAGES } from '@/lib/services'
import { serverData } from '@/lib/server/api'
import { getCurrentUser, getFeatures } from '@/lib/server/session'
import type { MissionDetail } from '@/lib/types/services'

type Props = { params: Promise<{ id: string }> }

const getMission = (id: string) => serverData<MissionDetail>(`/missions/${encodeURIComponent(id)}`)

export async function generateMetadata({ params }: Props): Promise<Metadata> {
  const mission = await getMission((await params).id)
  return mission ? { title: mission.title, description: mission.excerpt } : { title: 'Mission introuvable' }
}

function sizeLabel(bytes: number) {
  return bytes > 1024 * 1024 ? `${(bytes / 1024 / 1024).toLocaleString('fr-FR', { maximumFractionDigits: 1 })} Mo` : `${Math.max(1, Math.round(bytes / 1024))} Ko`
}

export default async function MissionPage({ params }: Props) {
  const { id } = await params
  const [mission, user, features] = await Promise.all([getMission(id), getCurrentUser(), getFeatures()])
  if (!mission || !features.services) notFound()

  const viewer = mission.viewer
  const canDownload = viewer?.owner || user?.capabilities.provide

  return (
    <div className="container-site py-12">
      <Link href="/services/missions" className="inline-flex items-center gap-2 text-sm font-semibold text-primary"><ArrowLeft size={16} /> Retour aux missions</Link>
      <div className="mt-6 grid grid-cols-1 items-start gap-6 lg:grid-cols-[2fr_1fr]">
        <article className="rounded-xl border border-border bg-card p-7">
          <div className="flex flex-wrap items-center gap-2">
            <span className="inline-flex items-center gap-1.5 rounded-md bg-secondary px-3 py-1 text-xs font-semibold text-primary"><CategoryIcon name={mission.category?.icon} size={14} />{mission.category?.name ?? 'Prestation'}</span>
            <span className="rounded-md bg-muted px-3 py-1 text-xs font-semibold text-muted-foreground">{mission.workplace_label}</span>
            {mission.is_urgent && <Badge tone="danger"><Zap size={12} className="mr-0.5 inline" />Urgent</Badge>}
            {mission.status !== 'open' && <Badge tone={MISSION_TONES[mission.status]}>{mission.status_label}</Badge>}
            {mission.visibility === 'invited' && <Badge tone="primary">Sur invitation</Badge>}
          </div>
          <h1 className="mt-5 text-3xl font-bold">{mission.title}</h1>
          <p className="mt-2 flex items-center gap-1.5 text-sm text-muted-foreground"><Hash size={14} />{mission.reference}</p>

          <div className="mt-8 border-t border-border pt-7">
            <h2 className="text-xl font-bold">Le besoin</h2>
            <p className="mt-3 whitespace-pre-line leading-7 text-muted-foreground">{mission.description}</p>
          </div>
          {mission.deliverables && (
            <div className="mt-8 border-t border-border pt-7">
              <h2 className="text-xl font-bold">À livrer ou à réaliser</h2>
              <p className="mt-3 whitespace-pre-line leading-7 text-muted-foreground">{mission.deliverables}</p>
            </div>
          )}
          {mission.skills.length > 0 && (
            <div className="mt-8 border-t border-border pt-7">
              <h2 className="text-xl font-bold">Compétences recherchées</h2>
              <div className="mt-4 flex flex-wrap gap-2">{mission.skills.map((skill) => <span key={skill} className="rounded-md bg-secondary px-2.5 py-1.5 text-xs font-medium text-primary">{skill}</span>)}</div>
            </div>
          )}
          {mission.attachments.length > 0 && (
            <div className="mt-8 border-t border-border pt-7">
              <h2 className="text-xl font-bold">Pièces jointes</h2>
              <ul className="mt-4 space-y-2">
                {mission.attachments.map((file) => (
                  <li key={file.id} className="flex items-center gap-3 rounded-lg border border-border p-3 text-sm">
                    <FileText size={18} className="shrink-0 text-primary" />
                    <span className="min-w-0 flex-1 truncate">{file.name} <span className="text-muted-foreground">· {sizeLabel(file.size)}</span></span>
                    {canDownload
                      ? <a href={`/bff/missions/${mission.id}/attachments/${file.id}`} className="shrink-0 font-semibold text-primary">Télécharger</a>
                      : <span className="shrink-0 text-xs text-muted-foreground">Réservé aux prestataires connectés</span>}
                  </li>
                ))}
              </ul>
            </div>
          )}
          <div className="mt-8 border-t border-border pt-5"><ReportMission id={mission.id} label={mission.title} /></div>
        </article>

        <aside className="space-y-5 lg:sticky lg:top-24">
          <section className="rounded-xl border border-border bg-card p-6">
            <p className="text-sm text-muted-foreground">{mission.budget.type_label}</p>
            <p className="mt-1 text-2xl font-bold">{budgetLabel(mission.budget)}</p>
            <ul className="mt-5 space-y-3 text-sm">
              <li className="flex items-start gap-2.5">{mission.workplace === 'remote' ? <Wifi size={17} className="mt-0.5 text-primary" /> : <MapPin size={17} className="mt-0.5 text-primary" />}
                <span>{mission.workplace === 'remote' ? 'À distance' : [mission.quartier, mission.location].filter(Boolean).join(', ') || 'Lieu à préciser'}{mission.workplace !== 'remote' && <span className="block text-xs text-muted-foreground">Adresse exacte communiquée au prestataire retenu.</span>}</span>
              </li>
              {mission.starts_on && <li className="flex items-center gap-2.5"><CalendarDays size={17} className="text-primary" />Début souhaité : {formatDate(mission.starts_on)}</li>}
              {mission.deadline_on && <li className="flex items-center gap-2.5"><CalendarClock size={17} className="text-primary" />Fin souhaitée : {formatDate(mission.deadline_on)}</li>}
              {mission.duration_days && <li className="flex items-center gap-2.5"><Clock size={17} className="text-primary" />Durée estimée : {mission.duration_days} jour{mission.duration_days > 1 ? 's' : ''}</li>}
              {mission.quotes_until && <li className="flex items-center gap-2.5"><CalendarClock size={17} className="text-primary" />Devis jusqu’au {formatDate(mission.quotes_until)}</li>}
              <li className="flex items-center gap-2.5"><MessageSquareText size={17} className="text-primary" />{mission.quotes_count} devis reçu{mission.quotes_count > 1 ? 's' : ''}</li>
            </ul>

            <div className="mt-6 border-t border-border pt-5">
              {!user ? (
                <Link href={`/connexion?redirect=${encodeURIComponent(`/services/missions/${mission.id}`)}`} className={`${primaryButton} w-full`}>Se connecter pour proposer un devis</Link>
              ) : viewer?.owner ? (
                <Link href={`/espace/missions/${mission.id}`} className={`${primaryButton} w-full`}>Gérer ma mission</Link>
              ) : viewer?.quote ? (
                <div className="space-y-3">
                  <p className="text-sm">Votre devis : <Badge tone="primary">{viewer.quote.status_label}</Badge></p>
                  {viewer.quote.status === 'submitted' && mission.status === 'open' && <Link href={`/services/missions/${mission.id}/devis`} className={`${primaryButton} w-full`}>Modifier mon devis</Link>}
                  <Link href="/espace/prestations/devis" className="block text-center text-sm font-semibold text-primary">Mes devis</Link>
                </div>
              ) : viewer?.quote_blocked ? (
                <Alert tone="info">
                  {QUOTE_BLOCKED_MESSAGES[viewer.quote_blocked]}
                  {(viewer.quote_blocked === 'not_a_provider' || viewer.quote_blocked === 'provider_profile_missing') && (
                    <Link href="/espace/prestations/profil" className="mt-2 block font-semibold text-primary">Créer mon profil de prestataire</Link>
                  )}
                </Alert>
              ) : (
                <Link href={`/services/missions/${mission.id}/devis`} className={`${primaryButton} w-full`}>Proposer un devis</Link>
              )}
            </div>
          </section>

          <section className="rounded-xl border border-border bg-card p-6">
            <h2 className="text-sm font-bold text-muted-foreground">CLIENT</h2>
            <div className="mt-4 flex items-center gap-3">
              {mission.client.type === 'organization'
                ? <OrganizationLogo name={mission.client.name} url={mission.client.logo_url} />
                : <Avatar name={mission.client.name} url={mission.client.avatar_url} className="size-12 rounded-xl border-0 text-base" />}
              <div className="min-w-0">
                <p className="flex items-center gap-1 font-bold">
                  {mission.client.type === 'organization' ? <Link href={`/entreprises/${mission.client.slug}`} className="hover:text-primary">{mission.client.name}</Link> : mission.client.name}
                  {mission.client.type === 'organization' && mission.client.verified && <BadgeCheck size={16} className="text-primary" aria-label="Organisation vérifiée" />}
                </p>
                {mission.client.type === 'person' && mission.client.member_since && <p className="text-xs text-muted-foreground">Membre depuis {formatDate(mission.client.member_since, { month: 'long', year: 'numeric' })}</p>}
              </div>
            </div>
            {mission.client.type === 'person' && mission.client.rating && <div className="mt-3"><Rating average={mission.client.rating.average} count={mission.client.rating.count} /></div>}
          </section>
        </aside>
      </div>
    </div>
  )
}
